<?php

namespace App\Services;

use App\Models\Pengaturan;

/**
 * Pengelola Galeri Foto & Video Kegiatan Halaman Publik berbasis tautan (URL).
 * Tidak menyimpan berkas gambar/video biner di database maupun disk VPS —
 * hanya menyimpan daftar tautan ringan (referensi CMS LED TV erpPS).
 */
class GaleriPublikService
{
    public const KUNCI = 'GALERI_PUBLIK';

    /**
     * Daftar media default (dummy awal) saat belum ada pengaturan tersimpan.
     *
     * @return array<int, array{id: string, urutan: int, publish: bool, tipe: string, judul: string, url: string}>
     */
    public function mediaDefault(): array
    {
        return [
            [
                'id' => 'dummy-1',
                'urutan' => 1,
                'publish' => true,
                'tipe' => 'image',
                'judul' => 'Forum Latihan Kader I (Basic Training) HMI Kabupaten Bekasi',
                'url' => 'https://images.unsplash.com/photo-1523580494863-6f3031224c94?auto=format&fit=crop&w=1200&q=80',
            ],
            [
                'id' => 'dummy-2',
                'urutan' => 2,
                'publish' => true,
                'tipe' => 'image',
                'judul' => 'Diskusi dan Kajian Perkaderan Bidang Pembinaan Anggota × BPL',
                'url' => 'https://images.unsplash.com/photo-1515187029135-18ee286d815b?auto=format&fit=crop&w=1200&q=80',
            ],
            [
                'id' => 'dummy-3',
                'urutan' => 3,
                'publish' => true,
                'tipe' => 'image',
                'judul' => 'Upgrading Instruktur dan Penguatan Kurikulum Perkaderan',
                'url' => 'https://images.unsplash.com/photo-1540575467063-178a50c2df87?auto=format&fit=crop&w=1200&q=80',
            ],
            [
                'id' => 'dummy-4',
                'urutan' => 4,
                'publish' => true,
                'tipe' => 'video',
                'judul' => 'Dokumentasi Video Kegiatan Perkaderan HMI',
                'url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
            ],
        ];
    }

    /**
     * Ambil seluruh item media (untuk halaman pengelolaan CMS).
     *
     * @return array<int, array{id: string, urutan: int, publish: bool, tipe: string, judul: string, url: string}>
     */
    public function semua(): array
    {
        $row = Pengaturan::where('kunci', self::KUNCI)->first();
        if (! $row || ! is_array($row->nilai)) {
            return $this->mediaDefault();
        }

        $items = $row->nilai['media_list'] ?? $row->nilai;
        if (! is_array($items)) {
            return [];
        }

        return $this->normalisasiDaftar($items);
    }

    /**
     * Ambil khusus media berstatus publish dengan URL valid untuk halaman publik.
     *
     * @return array<int, array{id: string, urutan: int, publish: bool, tipe: string, judul: string, url: string, embed_url: string|null, video_langsung: bool}>
     */
    public function untukPublik(): array
    {
        $aktif = array_values(array_filter(
            $this->semua(),
            fn (array $m) => $m['publish'] && $m['url'] !== '' && self::urlAman($m['url'])
        ));

        return array_map(function (array $m) {
            $embed = $m['tipe'] === 'video' ? self::embedYoutubeUrl($m['url']) : null;
            $langsung = $m['tipe'] === 'video' && $embed === null && self::isVideoLangsung($m['url']);

            return [
                ...$m,
                'embed_url' => $embed,
                'video_langsung' => $langsung,
            ];
        }, $aktif);
    }

    /**
     * Simpan daftar media ke Pengaturan (hanya tautan JSON ringan).
     *
     * @param  array<int, array<string, mixed>>  $rawItems
     * @return array<int, array{id: string, urutan: int, publish: bool, tipe: string, judul: string, url: string}>
     */
    public function simpan(array $rawItems): array
    {
        $bersih = $this->normalisasiDaftar($rawItems);

        Pengaturan::updateOrCreate(
            ['kunci' => self::KUNCI],
            ['nilai' => ['media_list' => $bersih]]
        );

        return $bersih;
    }

    /**
     * @param  array<int, mixed>  $items
     * @return array<int, array{id: string, urutan: int, publish: bool, tipe: string, judul: string, url: string}>
     */
    private function normalisasiDaftar(array $items): array
    {
        $hasil = [];
        $no = 1;
        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }
            $url = trim((string) ($item['url'] ?? ''));
            $judul = trim((string) ($item['judul'] ?? ($item['name'] ?? '')));
            if ($url === '' && $judul === '') {
                continue;
            }
            if ($url !== '' && ! self::urlAman($url)) {
                continue;
            }
            $tipe = strtolower(trim((string) ($item['tipe'] ?? ($item['type'] ?? 'image'))));
            if (! in_array($tipe, ['image', 'video'], true)) {
                $tipe = 'image';
            }
            $urutan = max(1, (int) ($item['urutan'] ?? ($item['priority'] ?? $no)));
            $publish = filter_var($item['publish'] ?? ($item['is_published'] ?? false), FILTER_VALIDATE_BOOLEAN);
            $id = trim((string) ($item['id'] ?? '')) ?: ('media-'.$no.'-'.substr(md5($url.$judul.$no), 0, 6));

            $hasil[] = [
                'id' => $id,
                'urutan' => $urutan,
                'publish' => $publish,
                'tipe' => $tipe,
                'judul' => $judul !== '' ? mb_substr($judul, 0, 140) : 'Dokumentasi Kegiatan',
                'url' => mb_substr($url, 0, 600),
            ];
            $no++;
        }

        usort($hasil, fn ($a, $b) => [$a['urutan'], $a['id']] <=> [$b['urutan'], $b['id']]);

        return array_values($hasil);
    }

    public static function urlAman(string $url): bool
    {
        $u = trim($url);
        if ($u === '') {
            return false;
        }
        if (str_starts_with($u, '/images/') || str_starts_with($u, '/storage/')) {
            return ! str_contains($u, '..');
        }
        if (preg_match('#^/publik/galeri/\d+$#', $u) === 1) {
            return true;
        }
        $scheme = strtolower((string) parse_url($u, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https'], true) && filter_var($u, FILTER_VALIDATE_URL) !== false;
    }

    public static function embedYoutubeUrl(string $url): ?string
    {
        if (preg_match('/(?:youtube\.com\/(?:watch\?.*v=|embed\/|shorts\/|v\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/', $url, $m)) {
            return 'https://www.youtube-nocookie.com/embed/'.$m[1].'?rel=0';
        }

        return null;
    }

    public static function isVideoLangsung(string $url): bool
    {
        $path = (string) parse_url($url, PHP_URL_PATH);

        return (bool) preg_match('/\.(mp4|webm|ogg)$/i', $path);
    }
}
