<?php

namespace App\Http\Controllers;

use App\Models\Agenda;
use App\Models\AgendaPenerima;
use App\Models\Kader;
use App\Models\Komisariat;
use App\Models\Materi;
use App\Models\User;
use App\Services\AuditService;
use App\Services\BerkasService;
use App\Services\DokumenGeneratorService;
use App\Services\ExcelService;
use App\Services\NotifikasiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Alur E1 (Agenda Umum / Follow Up / Upgrading / Diskusi / Kajian / LK II / Lainnya)
 * dan Alur E2 (Rapat Harian Admin Pembinaan Anggota & Admin BPL → Berita Acara Rapat Harian PDF ber-kop).
 */
class AgendaController extends Controller
{
    public function __construct(
        private BerkasService $berkasService,
        private DokumenGeneratorService $generator,
        private ExcelService $excelService,
        private NotifikasiService $notifikasi,
        private AuditService $audit,
    ) {}

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user()->loadMissing(['kader', 'komisariat']);
        $peran = (string) $request->attributes->get('peran_aktif', $user->role);

        $tampilan = in_array($request->query('tampilan'), ['daftar', 'kalender', 'riwayat'], true)
            ? (string) $request->query('tampilan')
            : 'daftar';

        $query = Agenda::queryTerlihatUntuk($user, $peran)
            ->with(['pembuat.komisariat', 'pengajuanLk1.komisariat', 'pemateriKader', 'lampiran', 'beritaAcara', 'penerima.kader'])
            ->orderBy('tanggal')
            ->orderBy('jam_mulai');

        if ($tampilan === 'riwayat') {
            $query->whereIn('status', [Agenda::STATUS_SELESAI, Agenda::STATUS_DIBATALKAN, Agenda::STATUS_DITOLAK]);
        } elseif ($tampilan === 'daftar') {
            $query->whereNotIn('status', [Agenda::STATUS_SELESAI, Agenda::STATUS_DIBATALKAN, Agenda::STATUS_DITOLAK]);
        }
        // Tampilan kalender mencatat seluruh agenda (Terlaksana/Hijau, Proses/Kuning, Batal/Merah, Terjadwal/Abu-abu)

        if ($peran === User::ROLE_KADER) {
            if ($tampilan === 'daftar') {
                $query->where('status', Agenda::STATUS_TERBIT);
            } elseif ($tampilan === 'riwayat') {
                $query->whereIn('status', [Agenda::STATUS_SELESAI, Agenda::STATUS_DIBATALKAN]);
            }
        }

        $agendaList = $query->get();

        // Data kalender bulan berjalan / dipilih
        $bulanParam = (string) $request->query('bulan', now()->format('Y-m'));
        $bulanCarbon = preg_match('/^\d{4}-\d{2}$/', $bulanParam)
            ? \Carbon\Carbon::createFromFormat('Y-m-d', $bulanParam.'-01')
            : now()->startOfMonth();

        $agendaKalender = $agendaList->groupBy(fn (Agenda $a) => $a->tanggal?->format('Y-m-d') ?? '');

        $bolehBuat = in_array($peran, [User::ROLE_ADMIN_PA, User::ROLE_ADMIN_BPL, User::ROLE_INSTRUKTUR, User::ROLE_KOMISARIAT], true);
        $materiFollowUp = Materi::where('aktif', true)->where('kategori', Materi::KATEGORI_FOLLOW_UP)->orderBy('urutan')->get();
        $materiUpgrading = Materi::where('aktif', true)->where('kategori', Materi::KATEGORI_UPGRADING)->orderBy('urutan')->get();
        $instrukturAktif = Kader::with('komisariat')->where('is_instruktur', true)->where('instruktur_aktif', true)->orderBy('nama')->get();
        $komisariatList = Komisariat::where('aktif', true)->orderBy('nomor')->get();

        return view('agenda.index', compact(
            'peran',
            'tampilan',
            'agendaList',
            'bulanCarbon',
            'agendaKalender',
            'bolehBuat',
            'materiFollowUp',
            'materiUpgrading',
            'instrukturAktif',
            'komisariatList'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user()->loadMissing('kader');
        $peran = (string) $request->attributes->get('peran_aktif', $user->role);

        if (! in_array($peran, [User::ROLE_ADMIN_PA, User::ROLE_ADMIN_BPL, User::ROLE_INSTRUKTUR, User::ROLE_KOMISARIAT], true)) {
            abort(403);
        }

        $jenisDiizinkan = [
            Agenda::JENIS_FOLLOW_UP,
            Agenda::JENIS_UPGRADING,
            Agenda::JENIS_DISKUSI,
            Agenda::JENIS_KAJIAN,
            Agenda::JENIS_LAINNYA,
        ];
        if ($peran === User::ROLE_ADMIN_PA) {
            $jenisDiizinkan[] = Agenda::JENIS_RAPAT_KOORDINASI;
        } elseif ($peran === User::ROLE_ADMIN_BPL) {
            $jenisDiizinkan[] = Agenda::JENIS_RAPAT_HARIAN;
        }

        $maxKb = (int) config('pabpl.pdf_max_kb', 5120);
        $val = $request->validate([
            'jenis' => ['required', Rule::in($jenisDiizinkan)],
            'sub' => ['nullable', 'string', 'max:150'],
            'judul' => ['nullable', 'string', 'max:180'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'tanggal' => ['required', 'date'],
            'jam_mulai' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'jam_selesai' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'tempat' => ['required', 'string', 'max:200'],
            'minta_konfirmasi' => ['nullable', 'boolean'],
            'pemateri_tipe' => ['nullable', Rule::in(['tanpa', 'instruktur', 'lain'])],
            'pemateri_kader_id' => ['nullable', 'integer', 'exists:kader,id'],
            'pemateri_lain_nama' => ['nullable', 'string', 'max:120'],
            'pemateri_lain_asal' => ['nullable', 'string', 'max:120'],
            'sasaran_tipe' => ['nullable', Rule::in(['semua_kader', 'semua_instruktur', 'komisariat', 'pengurus_komisariat'])],
            'sasaran_komisariat_ids' => ['nullable', 'array'],
            'sasaran_komisariat_ids.*' => ['integer', 'exists:komisariat,id'],
            'lampiran' => ['nullable', 'file', "max:{$maxKb}"],
        ]);

        $jenis = $val['jenis'];
        $sub = trim((string) ($val['sub'] ?? ''));
        $judul = trim((string) ($val['judul'] ?? ''));

        if (in_array($jenis, [Agenda::JENIS_FOLLOW_UP, Agenda::JENIS_UPGRADING], true)) {
            if ($sub === '') {
                return back()->withInput()->withErrors(['sub' => 'Pilih materi Follow Up / Upgrading terlebih dahulu.']);
            }
            $judul = ($jenis === Agenda::JENIS_FOLLOW_UP ? 'Follow Up: ' : 'Upgrading: ').$sub;
        } elseif ($jenis === Agenda::JENIS_RAPAT_HARIAN) {
            $sub = 'Rapat Harian';
            $judul = $judul !== '' ? $judul : 'Rapat Harian BPL';
        } elseif ($jenis === Agenda::JENIS_RAPAT_KOORDINASI) {
            $sub = 'Rapat Koordinasi';
            $judul = $judul !== '' ? $judul : 'Rapat Koordinasi Bidang Pembinaan Anggota';
        } elseif ($judul === '') {
            return back()->withInput()->withErrors(['judul' => 'Judul atau tema kegiatan wajib diisi.']);
        }

        // Pemateri sesuai aturan Flowchart
        $pemateriKaderId = null;
        $pemateriLain = null;
        if ($peran === User::ROLE_INSTRUKTUR) {
            $pemateriKaderId = $user->kader_id;
        } elseif ($peran === User::ROLE_ADMIN_PA || ($peran === User::ROLE_ADMIN_BPL && $jenis !== Agenda::JENIS_RAPAT_HARIAN)) {
            $tipe = $val['pemateri_tipe'] ?? 'tanpa';
            if ($tipe === 'instruktur' && ! empty($val['pemateri_kader_id'])) {
                $pemateriKaderId = (int) $val['pemateri_kader_id'];
            } elseif ($tipe === 'lain' && ! empty($val['pemateri_lain_nama'])) {
                $pemateriLain = [
                    'nama' => trim((string) $val['pemateri_lain_nama']),
                    'asal' => trim((string) ($val['pemateri_lain_asal'] ?? '')),
                ];
            }
        }

        // Sasaran sesuai aturan Flowchart
        $sasaran = ['tipe' => 'semua_kader', 'komisariat_ids' => []];
        if ($peran === User::ROLE_KOMISARIAT) {
            $sasaran = ['tipe' => 'komisariat', 'komisariat_ids' => [(int) $user->komisariat_id]];
        } elseif ($peran === User::ROLE_ADMIN_BPL && $jenis === Agenda::JENIS_RAPAT_HARIAN) {
            $sasaran = ['tipe' => 'semua_instruktur', 'komisariat_ids' => []];
        } else {
            $sasaran = [
                'tipe' => $val['sasaran_tipe'] ?? 'semua_kader',
                'komisariat_ids' => array_values(array_map('intval', $val['sasaran_komisariat_ids'] ?? [])),
            ];
        }

        $lampiranBerkasId = null;
        if ($request->hasFile('lampiran')) {
            $lampiranBerkasId = $this->berkasService->simpanPdf($request->file('lampiran'), $user, 'lampiran')->id;
        }

        // Instruktur membuat agenda → menunggu persetujuan Admin BPL di menu Tugas
        $statusAwal = $peran === User::ROLE_INSTRUKTUR ? Agenda::STATUS_MENUNGGU_BPL : Agenda::STATUS_TERBIT;
        $mintaKonfirmasi = in_array($jenis, [Agenda::JENIS_FOLLOW_UP, Agenda::JENIS_UPGRADING], true)
            ? true
            : (bool) ($val['minta_konfirmasi'] ?? true);

        $agenda = DB::transaction(function () use ($val, $jenis, $sub, $judul, $mintaKonfirmasi, $statusAwal, $user, $peran, $pemateriKaderId, $pemateriLain, $sasaran, $lampiranBerkasId) {
            $a = Agenda::create([
                'jenis' => $jenis,
                'sub' => $sub ?: $judul,
                'judul' => $judul,
                'deskripsi' => ! empty($val['deskripsi']) ? trim((string) $val['deskripsi']) : null,
                'tanggal' => $val['tanggal'],
                'jam_mulai' => $val['jam_mulai'],
                'jam_selesai' => $val['jam_selesai'],
                'tempat' => trim($val['tempat']),
                'minta_konfirmasi' => $mintaKonfirmasi,
                'status' => $statusAwal,
                'pembuat_id' => $user->id,
                'pembuat_role' => $peran,
                'pemateri_kader_id' => $pemateriKaderId,
                'pemateri_lain' => $pemateriLain,
                'sasaran' => $sasaran,
                'lampiran_berkas_id' => $lampiranBerkasId,
            ]);

            $this->isiPenerimaAgenda($a);

            return $a;
        });

        if ($statusAwal === Agenda::STATUS_MENUNGGU_BPL) {
            $this->notifikasi->kirimKePeran(
                User::ROLE_ADMIN_BPL,
                "Agenda instruktur \"{$agenda->judul}\" oleh {$user->nama} menunggu persetujuan di menu Tugas.",
                '/tugas'
            );
            $pesan = 'Agenda berhasil dikirim ke Admin BPL untuk ditinjau sebelum diterbitkan.';
        } else {
            $this->kirimNotifikasiPenerima($agenda);
            if ($peran === User::ROLE_KOMISARIAT) {
                $penyelenggara = $agenda->namaPenyelenggara();
                $this->notifikasi->kirimKePeran(
                    User::ROLE_ADMIN_PA,
                    "Agenda baru dari {$penyelenggara}: \"{$agenda->judul}\" ({$agenda->tanggal?->format('d/m/Y')} {$agenda->jam_mulai} WIB di {$agenda->tempat}).",
                    '/agenda'
                );
            }
            $pesan = "Agenda \"{$agenda->judul}\" berhasil diterbitkan dan notifikasi telah dikirim ke penerima.";
        }

        $this->audit->catat($request, 'Membuat agenda', "{$agenda->labelJenis()}: {$agenda->judul}");

        return redirect()->route('agenda.index')->with('sukses', $pesan);
    }

    /**
     * E1 (E3): Admin BPL meninjau agenda yang dibuat oleh Instruktur (dari menu Tugas).
     */
    public function tinjauBpl(Request $request, Agenda $agenda): RedirectResponse
    {
        if ($agenda->status !== Agenda::STATUS_MENUNGGU_BPL) {
            return back()->with('galat', 'Agenda ini tidak sedang menunggu persetujuan BPL.');
        }

        $val = $request->validate([
            'keputusan' => ['required', Rule::in(['setuju', 'revisi', 'tolak'])],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $catatan = trim((string) ($val['catatan'] ?? ''));
        if ($val['keputusan'] !== 'setuju' && $catatan === '') {
            return back()->with('galat', 'Tuliskan keterangan perbaikan atau alasan penolakan.');
        }

        if ($val['keputusan'] === 'setuju') {
            $agenda->update([
                'status' => Agenda::STATUS_TERBIT,
                'catatan_tinjau' => $catatan ?: null,
            ]);
            $this->notifikasi->kirimKeUser($agenda->pembuat_id, "Agenda \"{$agenda->judul}\" disetujui Admin BPL dan kini tampil di Jadwal Kegiatan.", '/agenda');
            $this->kirimNotifikasiPenerima($agenda);
            $pesan = "Agenda \"{$agenda->judul}\" disetujui dan diterbitkan ke penerima serta Jadwal Kegiatan publik.";
        } elseif ($val['keputusan'] === 'revisi') {
            $agenda->update([
                'status' => Agenda::STATUS_REVISI,
                'catatan_tinjau' => $catatan,
            ]);
            $this->notifikasi->kirimKeUser($agenda->pembuat_id, "Agenda \"{$agenda->judul}\" memerlukan perbaikan dari Admin BPL: {$catatan}", '/agenda');
            $pesan = 'Agenda dikembalikan ke instruktur untuk perbaikan.';
        } else {
            $agenda->update([
                'status' => Agenda::STATUS_DITOLAK,
                'catatan_tinjau' => $catatan,
            ]);
            $this->notifikasi->kirimKeUser($agenda->pembuat_id, "Agenda \"{$agenda->judul}\" ditolak Admin BPL: {$catatan}", '/agenda');
            $pesan = 'Agenda ditolak.';
        }

        $this->audit->catat($request, "Meninjau agenda instruktur ({$val['keputusan']})", $agenda->judul);

        return redirect()->route('tugas.index')->with('sukses', $pesan);
    }

    /**
     * Instruktur mengirim ulang agenda berstatus revisi ke Admin BPL.
     */
    public function kirimUlang(Request $request, Agenda $agenda): RedirectResponse
    {
        if ((int) $agenda->pembuat_id !== (int) $request->user()->id || $agenda->status !== Agenda::STATUS_REVISI) {
            abort(403);
        }

        $val = $request->validate([
            'tanggal' => ['required', 'date'],
            'jam_mulai' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'jam_selesai' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'tempat' => ['required', 'string', 'max:200'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
        ]);

        $update = [
            'tanggal' => $val['tanggal'],
            'jam_mulai' => $val['jam_mulai'],
            'jam_selesai' => $val['jam_selesai'],
            'tempat' => trim($val['tempat']),
            'status' => Agenda::STATUS_MENUNGGU_BPL,
        ];
        if ($request->has('deskripsi')) {
            $update['deskripsi'] = ! empty($val['deskripsi']) ? trim((string) $val['deskripsi']) : null;
        }
        $agenda->update($update);

        $this->notifikasi->kirimKePeran(User::ROLE_ADMIN_BPL, "Perbaikan agenda \"{$agenda->judul}\" dikirim ulang oleh {$request->user()->nama}.", '/tugas');

        return back()->with('sukses', 'Perbaikan agenda berhasil dikirim ulang ke Admin BPL.');
    }

    /**
     * E1 (E6): Kader / Instruktur / Komisariat mengonfirmasi kehadiran (Hadir / Tidak hadir + alasan).
     */
    public function konfirmasi(Request $request, Agenda $agenda): RedirectResponse
    {
        if ($agenda->status !== Agenda::STATUS_TERBIT) {
            return back()->with('galat', 'Konfirmasi kehadiran hanya dibuka untuk agenda aktif.');
        }

        $val = $request->validate([
            'konfirmasi' => ['required', Rule::in(['hadir', 'tidak_hadir'])],
            'alasan' => ['nullable', 'required_if:konfirmasi,tidak_hadir', 'string', 'max:400'],
        ], [
            'alasan.required_if' => 'Tuliskan alasan apabila Anda tidak dapat hadir.',
        ]);

        /** @var User $user */
        $user = $request->user();
        $peran = (string) $request->attributes->get('peran_aktif', $user->role);

        if ((int) $agenda->pembuat_id === (int) $user->id) {
            abort(403, 'Pembuat agenda tidak perlu mengonfirmasi kehadiran sebagai peserta.');
        }

        if ($agenda->pemateri_kader_id && $user->kader_id && (int) $agenda->pemateri_kader_id === (int) $user->kader_id) {
            abort(403, 'Pemateri yang ditunjuk mengisi agenda tidak perlu mengonfirmasi kehadiran peserta.');
        }

        if ($peran === User::ROLE_INSTRUKTUR) {
            abort(403, 'Untuk mengonfirmasi kehadiran sebagai peserta kader, silakan klik "Beralih ke Kader" terlebih dahulu.');
        }

        if ($peran === User::ROLE_KOMISARIAT) {
            if (! $user->komisariat_id) {
                abort(403, 'Akun Anda tidak terhubung ke komisariat.');
            }
            $key = 'kom:'.$user->komisariat_id;
        } elseif ($peran === User::ROLE_KADER && $user->kader_id) {
            $key = 'kader:'.$user->kader_id;
        } else {
            abort(403, 'Hanya penerima undangan (kader/komisariat) yang dapat mengonfirmasi kehadiran.');
        }

        $penerima = AgendaPenerima::where('agenda_id', $agenda->id)
            ->where('penerima_key', $key)
            ->first();

        if (! $penerima) {
            abort(403, 'Anda tidak termasuk dalam daftar sasaran undangan agenda ini.');
        }

        if ($agenda->absensi_disahkan_at !== null) {
            return back()->with('galat', 'Absensi agenda ini sudah disahkan dan konfirmasi telah ditutup.');
        }

        // Aturan anti human-error: sekali mengonfirmasi Hadir atau Tidak Hadir, terkunci permanen bagi kader/peserta;
        // perubahan status kehadiran hanya dapat dilakukan oleh instruktur atau pengurus pelaksana melalui menu Absensi.
        if (in_array($penerima->konfirmasi, ['hadir', 'tidak_hadir'], true)) {
            $labelKonf = $penerima->konfirmasi === 'hadir' ? 'Hadir' : 'Tidak Hadir';

            return back()->with('galat', "Anda sudah mengonfirmasi {$labelKonf} pada agenda ini dan konfirmasi bersifat terkunci. Perubahan kehadiran hanya dapat dilakukan oleh instruktur atau pengurus pelaksana.");
        }

        $penerima->update([
            'konfirmasi' => $val['konfirmasi'],
            'alasan' => $val['konfirmasi'] === 'tidak_hadir' ? trim((string) $val['alasan']) : null,
            'dikonfirmasi_at' => now(),
        ]);

        $this->audit->catat($request, "Konfirmasi kehadiran agenda ({$val['konfirmasi']})", $agenda->judul);

        return back()->with('sukses', 'Konfirmasi kehadiran Anda telah disimpan.');
    }

    /**
     * E1 (E7): Pembuat mengubah jadwal/detail agenda yang masih aktif (terbit atau menunggu BPL).
     */
    public function update(Request $request, Agenda $agenda): RedirectResponse
    {
        if ((int) $agenda->pembuat_id !== (int) $request->user()->id) {
            abort(403, 'Hanya pembuat agenda yang dapat mengubah rincian agenda.');
        }

        if (! in_array($agenda->status, [Agenda::STATUS_TERBIT, Agenda::STATUS_MENUNGGU_BPL, Agenda::STATUS_REVISI], true)) {
            return back()->with('galat', 'Agenda yang sudah selesai, dibatalkan, atau ditolak tidak dapat diubah.');
        }

        $val = $request->validate([
            'judul' => ['required', 'string', 'max:180'],
            'tanggal' => ['required', 'date'],
            'jam_mulai' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'jam_selesai' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'tempat' => ['required', 'string', 'max:200'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
        ]);

        $agenda->update([
            'judul' => trim($val['judul']),
            'tanggal' => $val['tanggal'],
            'jam_mulai' => $val['jam_mulai'],
            'jam_selesai' => $val['jam_selesai'],
            'tempat' => trim($val['tempat']),
            'deskripsi' => ! empty($val['deskripsi']) ? trim((string) $val['deskripsi']) : null,
        ]);

        if ($agenda->status === Agenda::STATUS_TERBIT) {
            $this->kirimNotifikasiPembaruan($agenda, "Pembaruan agenda \"{$agenda->judul}\": {$agenda->tanggal?->format('d/m/Y')} {$agenda->jam_mulai} WIB di {$agenda->tempat}.");
        }

        $this->audit->catat($request, 'Mengubah agenda', $agenda->judul);

        return back()->with('sukses', "Agenda \"{$agenda->judul}\" berhasil diperbarui.");
    }

    /**
     * E1 (E13) & E2 (R2–R3): Simpan sementara notulensi atau Selesaikan / Terbitkan Berita Acara PDF ke Arsip Dokumen.
     */
    public function simpanNotulensi(Request $request, Agenda $agenda): RedirectResponse
    {
        $user = $request->user();
        $peran = (string) $request->attributes->get('peran_aktif', $user->role);

        $boleh = (int) $agenda->pembuat_id === (int) $user->id
            || ($agenda->pemateri_kader_id && (int) $agenda->pemateri_kader_id === (int) $user->kader_id)
            || ($peran === User::ROLE_ADMIN_PA && $agenda->pembuat_role === User::ROLE_ADMIN_PA)
            || ($peran === User::ROLE_ADMIN_BPL && $agenda->pembuat_role === User::ROLE_ADMIN_BPL);

        if (! $boleh) {
            abort(403, 'Anda tidak berwenang mengisi notulensi agenda ini.');
        }

        if ($agenda->status === Agenda::STATUS_SELESAI) {
            return back()->with('galat', 'Notulensi agenda yang sudah selesai bersifat terkunci.');
        }

        $terbitkan = $request->input('mode') === 'terbitkan';
        $wajibLengkap = $terbitkan || $peran === User::ROLE_INSTRUKTUR;

        $val = $request->validate([
            'ringkasan' => [$wajibLengkap ? 'required' : 'nullable', 'string', 'max:3000'],
            'poin_penting' => [$wajibLengkap ? 'required' : 'nullable', 'string', 'max:3000'],
            'tindak_lanjut' => [$wajibLengkap ? 'required' : 'nullable', 'string', 'max:2000'],
            'pimpinan' => ['nullable', 'string', 'max:120'],
            'notulis' => ['nullable', 'string', 'max:120'],
            'hadir_lainnya' => ['nullable', 'string', 'max:1000'],
        ], [
            'ringkasan.required' => 'Ringkasan / pembahasan wajib diisi.',
            'poin_penting.required' => 'Kolom Poin Penting wajib diisi.',
            'tindak_lanjut.required' => 'Kolom Tindak Lanjut wajib diisi.',
        ]);

        $notulensi = [
            'ringkasan' => trim((string) ($val['ringkasan'] ?? '')),
            'poin_penting' => trim((string) ($val['poin_penting'] ?? '')),
            'tindak_lanjut' => trim((string) ($val['tindak_lanjut'] ?? '')),
            'pimpinan' => trim((string) ($val['pimpinan'] ?? '')),
            'notulis' => trim((string) ($val['notulis'] ?? '')),
            'hadir_lainnya' => trim((string) ($val['hadir_lainnya'] ?? '')),
        ];

        $agenda->notulensi = $notulensi;

        if ($terbitkan) {
            $agenda->save();
            $baBerkas = $this->generator->buatBeritaAcaraAgenda($agenda, $user);
            $agenda->update([
                'status' => Agenda::STATUS_SELESAI,
                'berita_acara_berkas_id' => $baBerkas->id,
                'selesai_at' => now(),
            ]);

            $this->audit->catat($request, 'Menerbitkan Berita Acara Agenda', $agenda->judul);

            return redirect()->route('agenda.index', ['tampilan' => 'riwayat'])
                ->with('sukses', "Agenda \"{$agenda->judul}\" diselesaikan dan Berita Acara PDF ber-kop otomatis tersimpan di Arsip Dokumen.");
        }

        $agenda->save();

        return back()->with('sukses', 'Draf notulensi berhasil disimpan sementara.');
    }

    public function batalkan(Request $request, Agenda $agenda): RedirectResponse
    {
        if ((int) $agenda->pembuat_id !== (int) $request->user()->id) {
            abort(403);
        }

        if (in_array($agenda->status, [Agenda::STATUS_SELESAI, Agenda::STATUS_DIBATALKAN], true)) {
            return back()->with('galat', 'Agenda yang sudah selesai atau dibatalkan tidak dapat dibatalkan lagi.');
        }

        $agenda->update(['status' => Agenda::STATUS_DIBATALKAN]);
        $this->kirimNotifikasiPembaruan($agenda, "Agenda \"{$agenda->judul}\" ({$agenda->tanggal?->format('d/m/Y')}) telah dibatalkan oleh pembuat.");
        $this->audit->catat($request, 'Membatalkan agenda', $agenda->judul);

        return back()->with('sukses', "Agenda \"{$agenda->judul}\" dibatalkan.");
    }

    public function eksporKehadiran(Request $request, Agenda $agenda): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();
        $peran = (string) $request->attributes->get('peran_aktif', $user->role);

        $boleh = (int) $agenda->pembuat_id === (int) $user->id
            || ($peran === User::ROLE_INSTRUKTUR && $agenda->pemateri_kader_id && (int) $agenda->pemateri_kader_id === (int) $user->kader_id)
            || ($peran === User::ROLE_ADMIN_PA && ($agenda->jenis !== Agenda::JENIS_RAPAT_HARIAN || $agenda->pembuat_role === User::ROLE_ADMIN_PA))
            || ($peran === User::ROLE_ADMIN_BPL && ($agenda->jenis !== Agenda::JENIS_RAPAT_HARIAN || $agenda->pembuat_role === User::ROLE_ADMIN_BPL));

        if (! $boleh) {
            abort(403, 'Anda tidak berwenang mengunduh rekap kehadiran agenda ini.');
        }

        $this->audit->catat($request, 'Mengunduh rekap kehadiran agenda', $agenda->judul);

        return $this->excelService->eksporRekapKehadiranAgenda($agenda);
    }

    private function kirimNotifikasiPembaruan(Agenda $agenda, string $pesan): void
    {
        $kaderIds = $agenda->penerima()->whereNotNull('kader_id')->pluck('kader_id');
        if ($kaderIds->isNotEmpty()) {
            $userIds = User::whereIn('kader_id', $kaderIds)->where('aktif', true)->pluck('id')->all();
            $this->notifikasi->kirimKeBanyakUser($userIds, $pesan, '/agenda');
        }
        $komKeys = $agenda->penerima()->where('penerima_key', 'like', 'kom:%')->pluck('penerima_key');
        $komIds = $komKeys->map(fn ($k) => (int) str_replace('kom:', '', (string) $k))->filter(fn ($id) => $id > 0)->values();
        if ($komIds->isNotEmpty()) {
            $komUserIds = User::where('role', User::ROLE_KOMISARIAT)
                ->whereIn('komisariat_id', $komIds)
                ->where('aktif', true)
                ->pluck('id')
                ->all();
            $this->notifikasi->kirimKeBanyakUser($komUserIds, $pesan, '/agenda');
        }
    }

    private function isiPenerimaAgenda(Agenda $agenda): void
    {
        $sasaran = $agenda->sasaran ?? [];
        $tipe = $sasaran['tipe'] ?? 'semua_kader';
        $komIds = array_map('intval', (array) ($sasaran['komisariat_ids'] ?? []));
        $rows = [];

        // Kecualikan pemateri yang ditunjuk (dan pembuat jika berasal dari kader/instruktur)
        // agar tidak menerima undangan / notifikasi konfirmasi sebagai peserta.
        $kecualiKaderIds = array_values(array_filter([
            $agenda->pemateri_kader_id ? (int) $agenda->pemateri_kader_id : null,
            $agenda->pembuat?->kader_id ? (int) $agenda->pembuat->kader_id : null,
        ]));

        if ($tipe === 'semua_instruktur') {
            $ids = Kader::where('is_instruktur', true)
                ->where('instruktur_aktif', true)
                ->when($kecualiKaderIds !== [], fn ($q) => $q->whereNotIn('id', $kecualiKaderIds))
                ->pluck('id');
            foreach ($ids as $id) {
                $rows[] = ['agenda_id' => $agenda->id, 'penerima_key' => 'kader:'.$id, 'kader_id' => $id];
            }
        } elseif ($tipe === 'pengurus_komisariat') {
            $ids = $komIds !== [] ? $komIds : Komisariat::where('aktif', true)->pluck('id')->all();
            foreach ($ids as $id) {
                $rows[] = ['agenda_id' => $agenda->id, 'penerima_key' => 'kom:'.$id, 'kader_id' => null];
            }
        } elseif ($tipe === 'komisariat' && $komIds !== []) {
            $ids = Kader::where('status', 'aktif')
                ->whereIn('komisariat_id', $komIds)
                ->when($kecualiKaderIds !== [], fn ($q) => $q->whereNotIn('id', $kecualiKaderIds))
                ->pluck('id');
            foreach ($ids as $id) {
                $rows[] = ['agenda_id' => $agenda->id, 'penerima_key' => 'kader:'.$id, 'kader_id' => $id];
            }
        } else {
            $ids = Kader::where('status', 'aktif')
                ->when($kecualiKaderIds !== [], fn ($q) => $q->whereNotIn('id', $kecualiKaderIds))
                ->pluck('id');
            foreach ($ids as $id) {
                $rows[] = ['agenda_id' => $agenda->id, 'penerima_key' => 'kader:'.$id, 'kader_id' => $id];
            }
        }

        if ($rows !== []) {
            AgendaPenerima::insertOrIgnore($rows);
        }
    }

    private function kirimNotifikasiPenerima(Agenda $agenda): void
    {
        $agenda->loadMissing(['pembuat.komisariat', 'pengajuanLk1.komisariat']);
        $penyelenggara = $agenda->namaPenyelenggara();
        $asalTeks = $penyelenggara !== '-' ? " dari {$penyelenggara}" : '';
        $pesan = "Agenda baru{$asalTeks}: {$agenda->judul} ({$agenda->tanggal?->format('d/m/Y')} {$agenda->jam_mulai} WIB di {$agenda->tempat}).";
        $kaderIds = $agenda->penerima()
            ->whereNotNull('kader_id')
            ->when($agenda->pemateri_kader_id, fn ($q) => $q->where('kader_id', '!=', $agenda->pemateri_kader_id))
            ->pluck('kader_id');

        if ($kaderIds->isNotEmpty()) {
            $userIds = User::whereIn('kader_id', $kaderIds)
                ->where('aktif', true)
                ->where('id', '!=', (int) $agenda->pembuat_id)
                ->pluck('id')
                ->all();
            $this->notifikasi->kirimKeBanyakUser($userIds, $pesan, '/agenda');
        }

        $komKeys = $agenda->penerima()->where('penerima_key', 'like', 'kom:%')->pluck('penerima_key');
        $komIds = $komKeys->map(fn ($k) => (int) str_replace('kom:', '', (string) $k))->filter(fn ($id) => $id > 0)->values();
        if ($komIds->isNotEmpty()) {
            $komUserIds = User::where('role', User::ROLE_KOMISARIAT)
                ->whereIn('komisariat_id', $komIds)
                ->where('aktif', true)
                ->where('id', '!=', (int) $agenda->pembuat_id)
                ->pluck('id')
                ->all();
            $this->notifikasi->kirimKeBanyakUser($komUserIds, $pesan, '/agenda');
        }

        if ($agenda->pemateri_kader_id) {
            $pemateriUser = User::where('kader_id', $agenda->pemateri_kader_id)->first();
            if ($pemateriUser && (int) $pemateriUser->id !== (int) $agenda->pembuat_id) {
                $olehTeks = $penyelenggara !== '-' ? " oleh {$penyelenggara}" : '';
                $this->notifikasi->kirimKeUser($pemateriUser->id, "Anda ditunjuk sebagai pemateri{$olehTeks} pada agenda \"{$agenda->judul}\" ({$agenda->tanggal?->format('d/m/Y')}).", '/jadwal-memandu');
            }
        }
    }
}
