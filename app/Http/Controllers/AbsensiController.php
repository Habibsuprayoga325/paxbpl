<?php

namespace App\Http\Controllers;

use App\Models\Agenda;
use App\Models\AgendaPenerima;
use App\Models\PengajuanLk1;
use App\Models\User;
use App\Services\AuditService;
use App\Services\NotifikasiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Alur E1 (E10–E12): Verifikasi Absensi Follow Up / Upgrading + Penilaian Kualitatif Kader Hadir,
 * serta Jadwal Memandu bagi Instruktur BPL (SK MoT/Screener LK I + agenda sebagai pemateri).
 */
class AbsensiController extends Controller
{
    public function __construct(
        private NotifikasiService $notifikasi,
        private AuditService $audit,
    ) {}

    /**
     * Halaman Absensi & Nilai untuk Instruktur (dan dapat dibuka Admin PA/BPL dari Tugas untuk pemateri non-instruktur).
     */
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $peran = (string) $request->attributes->get('peran_aktif', $user->role);

        $query = Agenda::with(['penerima.kader.komisariat', 'pembuat', 'beritaAcara'])
            ->whereIn('jenis', [Agenda::JENIS_FOLLOW_UP, Agenda::JENIS_UPGRADING])
            ->whereIn('status', [Agenda::STATUS_TERBIT, Agenda::STATUS_SELESAI])
            ->orderByDesc('tanggal');

        if ($peran === User::ROLE_INSTRUKTUR) {
            $query->where(function ($sub) use ($user) {
                $sub->where('pemateri_kader_id', $user->kader_id)
                    ->orWhere('pembuat_id', $user->id);
            });
        } elseif ($peran === User::ROLE_KOMISARIAT) {
            $query->where('pembuat_id', $user->id)->where('pembuat_role', User::ROLE_KOMISARIAT);
        } elseif (in_array($peran, [User::ROLE_ADMIN_PA, User::ROLE_ADMIN_BPL], true)) {
            $query->where('pembuat_role', $peran)->whereNull('pemateri_kader_id');
        }

        $agendaList = $query->get();

        $agendaAktifList = $agendaList->filter(
            fn (Agenda $a) => $a->absensi_disahkan_at === null && $a->status !== Agenda::STATUS_SELESAI
        )->values();

        $agendaDisahkanList = $agendaList->filter(
            fn (Agenda $a) => $a->absensi_disahkan_at !== null || $a->status === Agenda::STATUS_SELESAI
        )->values();

        $terpilihId = (int) $request->query('agenda_id', $agendaAktifList->first()?->id ?? 0);
        $agendaAktif = $agendaAktifList->firstWhere('id', $terpilihId) ?? $agendaAktifList->first();

        return view('absensi.index', compact('peran', 'agendaList', 'agendaAktifList', 'agendaDisahkanList', 'agendaAktif'));
    }

    /**
     * Simpan verifikasi absensi & catatan kualitatif peserta yang sudah konfirmasi kehadiran.
     */
    public function simpanVerifikasi(Request $request, Agenda $agenda): RedirectResponse
    {
        $this->pastikanBerhakVerifikasi($request, $agenda);

        if ($agenda->absensi_disahkan_at !== null) {
            return back()->with('galat', 'Absensi agenda ini sudah disahkan dan tidak dapat diubah.');
        }

        $val = $request->validate([
            'verifikasi' => ['nullable', 'array'],
            'verifikasi.*' => ['nullable', Rule::in(['hadir', 'tidak_hadir', 'tanpa_kabar'])],
            'kualitatif' => ['nullable', 'array'],
            'kualitatif.*' => ['nullable', 'string', 'max:500'],
        ]);

        $verifMap = $val['verifikasi'] ?? [];
        $kualMap = $val['kualitatif'] ?? [];

        DB::transaction(function () use ($agenda, $verifMap, $kualMap) {
            $penerimaList = $agenda->penerima()
                ->whereNotNull('kader_id')
                ->when($agenda->pemateri_kader_id, fn ($q) => $q->where('kader_id', '!=', $agenda->pemateri_kader_id))
                ->get();
            foreach ($penerimaList as $p) {
                // Aturan Flowchart: kader wajib konfirmasi dulu sebelum diverifikasi pemateri
                if ($p->konfirmasi === null) {
                    continue;
                }

                $statusBaru = $verifMap[$p->id] ?? $p->status_verifikasi;
                // Jika konfirmasi hadir tapi ditandai tidak hadir di lapangan -> "tanpa_kabar"
                if ($p->konfirmasi === 'hadir' && $statusBaru === 'tidak_hadir') {
                    $statusBaru = 'tanpa_kabar';
                }

                $p->update([
                    'status_verifikasi' => $statusBaru ?: null,
                    'penilaian_kualitatif' => array_key_exists($p->id, $kualMap)
                        ? (trim((string) $kualMap[$p->id]) ?: null)
                        : $p->penilaian_kualitatif,
                ]);
            }
        });

        $this->audit->catat($request, 'Menyimpan verifikasi absensi', $agenda->judul);

        return back()->with('sukses', 'Progres verifikasi absensi dan catatan kualitatif tersimpan.');
    }

    /**
     * Tombol "Ingatkan kader" bagi kader yang belum konfirmasi kehadiran.
     */
    public function ingatkanKader(Request $request, Agenda $agenda, AgendaPenerima $penerima): RedirectResponse
    {
        $this->pastikanBerhakVerifikasi($request, $agenda);

        if ((int) $penerima->agenda_id !== (int) $agenda->id || ! $penerima->kader_id) {
            abort(404);
        }

        $userTarget = User::where('kader_id', $penerima->kader_id)->first();
        if ($userTarget) {
            $this->notifikasi->kirimKeUser(
                $userTarget->id,
                "Pengingat: segera konfirmasi kehadiran Anda pada agenda \"{$agenda->judul}\" agar dapat diverifikasi pemateri.",
                '/agenda'
            );
        }

        return back()->with('sukses', 'Pengingat konfirmasi telah dikirim ke '.($penerima->kader?->nama ?? 'kader').'.');
    }

    /**
     * E1 (E11–E12): Sahkan absensi (yang belum konfirmasi otomatis = Tidak hadir; yang Hadir masuk grafik Kader).
     */
    public function sahkan(Request $request, Agenda $agenda): RedirectResponse
    {
        $this->pastikanBerhakVerifikasi($request, $agenda);

        if ($agenda->absensi_disahkan_at !== null) {
            return back()->with('galat', 'Absensi agenda ini sudah disahkan sebelumnya.');
        }

        DB::transaction(function () use ($agenda) {
            $penerimaList = $agenda->penerima()
                ->whereNotNull('kader_id')
                ->when($agenda->pemateri_kader_id, fn ($q) => $q->where('kader_id', '!=', $agenda->pemateri_kader_id))
                ->get();
            foreach ($penerimaList as $p) {
                if ($p->konfirmasi === null) {
                    $p->update(['status_verifikasi' => 'tidak_hadir']);
                } elseif ($p->status_verifikasi === null) {
                    $p->update(['status_verifikasi' => $p->konfirmasi]);
                }
            }
            $agenda->update(['absensi_disahkan_at' => now()]);
        });

        // Kirim hasil absensi ke seluruh kader peserta (kecuali pemateri sendiri)
        $penerimaList = $agenda->penerima()
            ->with('kader.akun')
            ->whereNotNull('kader_id')
            ->when($agenda->pemateri_kader_id, fn ($q) => $q->where('kader_id', '!=', $agenda->pemateri_kader_id))
            ->get();
        foreach ($penerimaList as $p) {
            if ($p->kader?->akun) {
                $lbl = match ($p->status_verifikasi) {
                    'hadir' => 'Hadir (tercatat di grafik Follow Up & Upgrading)',
                    'tanpa_kabar' => 'Tanpa kabar',
                    default => 'Tidak hadir',
                };
                $this->notifikasi->kirimKeUser(
                    $p->kader->akun->id,
                    "Hasil absensi \"{$agenda->judul}\" telah disahkan: {$lbl}.",
                    '/follow-up'
                );
            }
        }

        // Jika melewati H+3, beritahu Admin PA sesuai Flowchart
        if ($agenda->tanggal && now()->gt($agenda->tanggal->copy()->addDays(3)->endOfDay())) {
            $this->notifikasi->kirimKePeran(User::ROLE_ADMIN_PA, "Catatan: Pengesahan absensi \"{$agenda->judul}\" dilakukan melewati batas H+3.", '/agenda');
        }

        $this->audit->catat($request, 'Mengesahkan absensi Follow Up / Upgrading', $agenda->judul);

        return back()->with('sukses', 'Absensi berhasil disahkan dan hasil kehadiran telah dikirim ke seluruh kader.');
    }

    /**
     * Halaman Jadwal Memandu bagi Instruktur:
     * hanya LK I yang SK MoT / SK Screener-nya mencantumkan dia + agenda di mana ia pemateri.
     */
    public function jadwalMemandu(Request $request): View
    {
        $kaderId = (int) $request->user()->kader_id;

        $lk1Memandu = PengajuanLk1::with(['komisariat', 'sk.pdfBerkas'])
            ->whereNotIn('status', [PengajuanLk1::STATUS_DITOLAK])
            ->whereHas('sk')
            ->orderByDesc('tanggal_mulai')
            ->get()
            ->map(function (PengajuanLk1 $p) use ($kaderId) {
                $peran = [];
                $mot = $p->skMot();
                if ($mot) {
                    $ang = $mot->anggota ?? [];
                    if ((int) ($ang['koordinator_id'] ?? 0) === $kaderId) {
                        $peran[] = 'Koordinator MoT';
                    } elseif (in_array($kaderId, array_map('intval', (array) ($ang['anggota_ids'] ?? [])), true)) {
                        $peran[] = 'Anggota MoT';
                    }
                }
                $scr = $p->skScreener();
                if ($scr && in_array($kaderId, array_map('intval', (array) ($scr->anggota['screener_ids'] ?? [])), true)) {
                    $peran[] = 'Screener';
                }

                return $peran !== [] ? ['pengajuan' => $p, 'peran' => $peran] : null;
            })
            ->filter()
            ->values();

        $agendaPemateri = Agenda::with(['pembuat', 'beritaAcara'])
            ->where('pemateri_kader_id', $kaderId)
            ->whereNotIn('status', [Agenda::STATUS_DIBATALKAN, Agenda::STATUS_DITOLAK])
            ->orderByDesc('tanggal')
            ->get();

        return view('jadwal_memandu.index', compact('lk1Memandu', 'agendaPemateri'));
    }

    private function pastikanBerhakVerifikasi(Request $request, Agenda $agenda): void
    {
        $user = $request->user();
        $peran = (string) $request->attributes->get('peran_aktif', $user->role);

        $boleh = ($peran === User::ROLE_INSTRUKTUR && ((int) $agenda->pemateri_kader_id === (int) $user->kader_id || (int) $agenda->pembuat_id === (int) $user->id))
            || ($peran === User::ROLE_KOMISARIAT && (int) $agenda->pembuat_id === (int) $user->id && $agenda->pembuat_role === User::ROLE_KOMISARIAT)
            || (in_array($peran, [User::ROLE_ADMIN_PA, User::ROLE_ADMIN_BPL], true) && $agenda->pembuat_role === $peran && $agenda->pemateri_kader_id === null);

        if (! $boleh) {
            abort(403, 'Anda tidak berwenang memverifikasi absensi agenda ini.');
        }
    }
}
