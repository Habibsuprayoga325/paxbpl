<?php

namespace App\Http\Controllers;

use App\Models\Kader;
use App\Models\Komisariat;
use App\Models\Materi;
use App\Services\AuditService;
use App\Services\NotifikasiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InstrukturController extends Controller
{
    public function __construct(
        private AuditService $audit,
        private NotifikasiService $notifikasi,
    ) {}

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $komisariatId = (int) $request->query('komisariat_id', 0);
        $status = (string) $request->query('status', '');
        $tahun = $request->filled('tahun') ? $request->integer('tahun') : 0;

        $query = Kader::with(['komisariat', 'spesialisasi', 'sertifikat', 'foto', 'riwayatPengelolaan.skBerkas'])
            ->where('is_instruktur', true)
            ->orderByDesc('instruktur_aktif')
            ->orderBy('nama');

        if ($komisariatId > 0) {
            $query->where('komisariat_id', $komisariatId);
        }

        if ($status === 'aktif') {
            $query->where('instruktur_aktif', true);
        } elseif ($status === 'nonaktif') {
            $query->where('instruktur_aktif', false);
        }

        if ($q !== '') {
            $like = '%'.mb_strtolower($q).'%';
            $query->where(function ($sub) use ($like) {
                $sub->whereRaw('LOWER(nama) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(COALESCE(kampus, \'\')) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(COALESCE(jurusan, \'\')) LIKE ?', [$like])
                    ->orWhereHas('spesialisasi', fn ($m) => $m->whereRaw('LOWER(nama) LIKE ?', [$like]));
            });
        }

        $instrukturList = $query->paginate(15)->withQueryString();
        $komisariatList = Komisariat::where('aktif', true)->orderBy('nomor')->get();
        $materiFollowUp = Materi::where('aktif', true)->where('kategori', Materi::KATEGORI_FOLLOW_UP)->orderBy('urutan')->get();
        $materiUpgrading = Materi::where('aktif', true)->where('kategori', Materi::KATEGORI_UPGRADING)->orderBy('urutan')->get();

        $ringkasan = [
            'aktif' => Kader::where('is_instruktur', true)->where('instruktur_aktif', true)->count(),
            'nonaktif' => Kader::where('is_instruktur', true)->where('instruktur_aktif', false)->count(),
        ];

        $jenjangList = config('pabpl.urutan_jenjang');
        $daftarTahun = range((int) date('Y') + 1, 2020);

        return view('instruktur.index', compact(
            'instrukturList',
            'komisariatList',
            'materiFollowUp',
            'materiUpgrading',
            'ringkasan',
            'jenjangList',
            'daftarTahun',
            'tahun',
            'q',
            'komisariatId',
            'status'
        ));
    }

    public function updateSpesialisasi(Request $request, Kader $kader): RedirectResponse
    {
        if (! $kader->is_instruktur) {
            abort(404, 'Kader ini belum berstatus instruktur.');
        }

        $data = $request->validate([
            'materi_ids' => ['nullable', 'array'],
            'materi_ids.*' => ['integer', 'exists:materi,id'],
        ]);

        $ids = array_values(array_unique(array_map('intval', $data['materi_ids'] ?? [])));
        $kader->spesialisasi()->sync($ids);

        $namaMateri = Materi::whereIn('id', $ids)->orderBy('kategori')->orderBy('urutan')->pluck('nama')->implode(', ');

        if ($kader->akun) {
            $this->notifikasi->kirimKeUser(
                $kader->akun->id,
                'Spesialisasi materi instruktur Anda telah diperbarui oleh Admin BPL: '.($namaMateri ?: 'belum ada materi dipilih').'.',
                '/beranda'
            );
        }

        $this->audit->catat(
            $request,
            'Mengatur spesialisasi instruktur',
            "{$kader->nama} — ".($namaMateri ?: 'kosong')
        );

        return redirect()->route('instruktur.index')
            ->with('sukses', "Spesialisasi materi {$kader->nama} berhasil diperbarui.");
    }

    public function toggleStatus(Request $request, Kader $kader): RedirectResponse
    {
        if (! $kader->is_instruktur) {
            abort(404, 'Kader ini belum berstatus instruktur.');
        }

        $targetAktif = ! $kader->instruktur_aktif;

        $data = $request->validate([
            'keterangan' => $targetAktif ? ['nullable', 'string', 'max:300'] : ['required', 'string', 'min:5', 'max:300'],
        ], [
            'keterangan.required' => 'Alasan penonaktifan peran instruktur wajib diisi.',
            'keterangan.min' => 'Tuliskan alasan penonaktifan minimal 5 karakter.',
        ]);

        $kader->instruktur_aktif = $targetAktif;
        $kader->instruktur_keterangan = $targetAktif ? null : trim((string) $data['keterangan']);
        $kader->save();

        if ($kader->akun) {
            $pesan = $targetAktif
                ? 'Peran Instruktur Anda telah diaktifkan kembali oleh Admin BPL.'
                : "Peran Instruktur Anda dinonaktifkan sementara oleh Admin BPL. Alasan: {$kader->instruktur_keterangan}. Anda tetap dapat menggunakan akun sebagai Kader.";
            $this->notifikasi->kirimKeUser($kader->akun->id, $pesan, '/beranda');
        }

        $this->audit->catat(
            $request,
            $targetAktif ? 'Mengaktifkan peran instruktur' : 'Menonaktifkan peran instruktur',
            $kader->nama.($kader->instruktur_keterangan ? " — Alasan: {$kader->instruktur_keterangan}" : '')
        );

        return redirect()->route('instruktur.index')
            ->with('sukses', "Status instruktur {$kader->nama} berhasil ".($targetAktif ? 'diaktifkan kembali.' : 'dinonaktifkan.'));
    }
}
