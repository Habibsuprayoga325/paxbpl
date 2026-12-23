<?php

namespace App\Http\Controllers;

use App\Models\Agenda;
use App\Models\PengajuanLk1;
use App\Models\RiwayatPengelolaan;
use App\Models\SuratMandat;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

/**
 * Arsip Dokumen per hak lihat sesuai Flowchart:
 * - Admin PA: Dokumen LK I (ZIP & Berita Acara) · Berita acara Rapat Harian PA · Notulensi agenda PA
 * - Admin BPL: Berita acara Rapat Harian BPL · Notulensi agenda BPL & instruktur
 * - Super Admin: Seluruh dokumen (Dokumen LK I · Berita acara Rapat Harian · Surat mandat · Riwayat pengelolaan · Lampiran & notulensi agenda)
 */
class ArsipController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $peran = (string) $request->attributes->get('peran_aktif', $user->role);

        $tabs = match ($peran) {
            User::ROLE_ADMIN_PA => [
                'lk1' => 'Dokumen LK I',
                'rahar' => 'Berita Acara Rapat Harian',
                'notulensi' => 'Notulensi Agenda PA',
            ],
            User::ROLE_ADMIN_BPL => [
                'rahar' => 'Berita Acara Rapat Harian',
                'notulensi' => 'Notulensi BPL & Instruktur',
            ],
            default => [ // super_admin
                'lk1' => 'Dokumen LK I',
                'rahar' => 'Berita Acara Rapat Harian',
                'mandat' => 'Surat Mandat Training',
                'riwayat' => 'SK Riwayat Pengelolaan',
                'notulensi' => 'Lampiran & Notulensi Agenda',
            ],
        };

        $tab = (string) $request->query('tab', array_key_first($tabs));
        if (! array_key_exists($tab, $tabs)) {
            $tab = array_key_first($tabs);
        }

        $q = trim((string) $request->query('q', ''));
        $tahun = $request->filled('tahun') ? $request->integer('tahun') : 0;

        $items = collect();

        if ($tab === 'lk1') {
            $pengajuanList = PengajuanLk1::with(['komisariat', 'dokumenTahap.berkas', 'sk.pdfBerkas', 'sk.docxBerkas', 'skKelulusanBerkas', 'beritaAcaraBerkas'])
                ->where('status', '!=', PengajuanLk1::STATUS_DRAF)
                ->orderByDesc('created_at')
                ->get();

            foreach ($pengajuanList as $p) {
                $th = (int) ($p->tanggal_mulai?->year ?? $p->created_at?->year);
                if ($tahun > 0 && $th !== $tahun) {
                    continue;
                }
                $komNama = $p->komisariat?->nama ?? 'Komisariat';
                if ($q !== '' && ! str_contains(mb_strtolower($komNama.' '.$p->labelStatus()), mb_strtolower($q))) {
                    continue;
                }
                $items->push([
                    'tipe' => 'lk1',
                    'judul' => "LK I — {$komNama}",
                    'sub' => $p->labelStatus().($p->tanggal_mulai ? ' · '.$p->tanggal_mulai->format('d/m/Y') : ''),
                    'tanggal' => $p->updated_at,
                    'pengajuan' => $p,
                ]);
            }
        } elseif ($tab === 'rahar') {
            $query = Agenda::with(['pembuat', 'beritaAcara'])
                ->where('jenis', Agenda::JENIS_RAPAT_HARIAN)
                ->whereNotNull('berita_acara_berkas_id')
                ->orderByDesc('tanggal');

            if ($peran === User::ROLE_ADMIN_PA) {
                $query->where('pembuat_role', User::ROLE_ADMIN_PA);
            } elseif ($peran === User::ROLE_ADMIN_BPL) {
                $query->where('pembuat_role', User::ROLE_ADMIN_BPL);
            }
            if ($tahun > 0) {
                $query->whereYear('tanggal', $tahun);
            }
            if ($q !== '') {
                $like = '%'.mb_strtolower($q).'%';
                $query->whereRaw('LOWER(judul) LIKE ?', [$like]);
            }

            foreach ($query->get() as $a) {
                $items->push([
                    'tipe' => 'berkas',
                    'judul' => $a->judul,
                    'sub' => 'Rapat Harian · '.$a->pembuat?->nama.' ('.$a->tanggal?->format('d/m/Y').')',
                    'tanggal' => $a->selesai_at ?? $a->updated_at,
                    'berkas' => $a->beritaAcara,
                    'workspace_url' => route('workspace.editor', ['jenis' => 'berita_acara', 'sumber' => 'agenda', 'id' => $a->id, 'kembali' => route('arsip.index', ['tab' => 'rahar'], false)]),
                ]);
            }
        } elseif ($tab === 'notulensi') {
            $query = Agenda::with(['pembuat', 'beritaAcara', 'lampiran'])
                ->where('jenis', '!=', Agenda::JENIS_RAPAT_HARIAN)
                ->where(function ($sub) {
                    $sub->whereNotNull('berita_acara_berkas_id')->orWhereNotNull('lampiran_berkas_id');
                })
                ->orderByDesc('tanggal');

            if ($peran === User::ROLE_ADMIN_PA) {
                $query->where('pembuat_role', User::ROLE_ADMIN_PA);
            } elseif ($peran === User::ROLE_ADMIN_BPL) {
                $query->whereIn('pembuat_role', [User::ROLE_ADMIN_BPL, User::ROLE_INSTRUKTUR]);
            }
            if ($tahun > 0) {
                $query->whereYear('tanggal', $tahun);
            }
            if ($q !== '') {
                $like = '%'.mb_strtolower($q).'%';
                $query->whereRaw('LOWER(judul) LIKE ?', [$like]);
            }

            foreach ($query->get() as $a) {
                if ($a->beritaAcara) {
                    $items->push([
                        'tipe' => 'berkas',
                        'judul' => 'Berita Acara: '.$a->judul,
                        'sub' => $a->labelJenis().' · '.$a->pembuat?->nama.' ('.$a->tanggal?->format('d/m/Y').')',
                        'tanggal' => $a->selesai_at ?? $a->updated_at,
                        'berkas' => $a->beritaAcara,
                        'workspace_url' => route('workspace.editor', ['jenis' => 'berita_acara', 'sumber' => 'agenda', 'id' => $a->id, 'kembali' => route('arsip.index', ['tab' => 'notulensi'], false)]),
                    ]);
                }
                if ($a->lampiran) {
                    $items->push([
                        'tipe' => 'berkas',
                        'judul' => 'Lampiran: '.$a->judul,
                        'sub' => $a->labelJenis().' · '.$a->pembuat?->nama.' ('.$a->tanggal?->format('d/m/Y').')',
                        'tanggal' => $a->created_at,
                        'berkas' => $a->lampiran,
                    ]);
                }
            }
        } elseif ($tab === 'mandat') {
            $query = SuratMandat::with(['kader.komisariat', 'berkas'])
                ->where('status', 'disetujui')
                ->whereNotNull('berkas_id')
                ->orderByDesc('diputus_at');
            if ($tahun > 0) {
                $query->whereYear('tanggal_mulai', $tahun);
            }
            if ($q !== '') {
                $like = '%'.mb_strtolower($q).'%';
                $query->where(function ($sub) use ($like) {
                    $sub->whereRaw('LOWER(penyelenggara) LIKE ?', [$like])
                        ->orWhereHas('kader', fn ($k) => $k->whereRaw('LOWER(nama) LIKE ?', [$like]));
                });
            }
            foreach ($query->get() as $m) {
                $items->push([
                    'tipe' => 'berkas',
                    'judul' => "Surat Mandat {$m->jenjang} — {$m->kader?->nama}",
                    'sub' => "{$m->penyelenggara} ({$m->tanggal_mulai?->format('d/m/Y')})",
                    'tanggal' => $m->diputus_at ?? $m->updated_at,
                    'berkas' => $m->berkas,
                    'workspace_url' => route('workspace.editor', ['jenis' => 'surat_mandat', 'sumber' => 'surat_mandat', 'id' => $m->id, 'kembali' => route('arsip.index', ['tab' => 'mandat'], false)]),
                ]);
            }
        } elseif ($tab === 'riwayat') {
            $query = RiwayatPengelolaan::with(['kader', 'skBerkas'])
                ->whereNotNull('sk_berkas_id')
                ->orderByDesc('tanggal_mulai');
            if ($tahun > 0) {
                $query->whereYear('tanggal_mulai', $tahun);
            }
            if ($q !== '') {
                $like = '%'.mb_strtolower($q).'%';
                $query->where(function ($sub) use ($like) {
                    $sub->whereRaw('LOWER(pelaksana) LIKE ?', [$like])
                        ->orWhereHas('kader', fn ($k) => $k->whereRaw('LOWER(nama) LIKE ?', [$like]));
                });
            }
            foreach ($query->get() as $r) {
                $items->push([
                    'tipe' => 'berkas',
                    'judul' => "SK {$r->jenjang} ({$r->peran}) — {$r->kader?->nama}",
                    'sub' => "{$r->pelaksana} ({$r->tanggal_mulai?->format('d/m/Y')})",
                    'tanggal' => $r->created_at,
                    'berkas' => $r->skBerkas,
                ]);
            }
        }

        // Paginasi 20 per halaman sesuai Flowchart
        $page = max(1, $request->integer('page', 1));
        $perPage = 20;
        $paginated = new LengthAwarePaginator(
            $items->forPage($page, $perPage)->values(),
            $items->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $daftarTahun = range(2025, max(2025, (int) now()->year));

        return view('arsip.index', compact('peran', 'tabs', 'tab', 'q', 'tahun', 'daftarTahun', 'paginated'));
    }
}
