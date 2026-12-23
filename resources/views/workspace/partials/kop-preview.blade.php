{{-- Pratinjau Kop Surat Langsung (tersinkron dengan Kop Surat unit aktif via RTFormatter) --}}
@php
    $kopDataPrv = [
        'rows' => array_map(static fn (array $b): array => [
            'text' => (string) ($b['teks'] ?? ''),
            'font' => (string) ($b['font'] ?? 'Bookman Old Style'),
            'size' => (float) ($b['ukuran'] ?? 13),
            'color' => (string) ($b['warna'] ?? '#000000'),
            'bold' => ! array_key_exists('bold', $b) || ! empty($b['bold']),
            'italic' => ! empty($b['italic']),
            'underline' => ! empty($b['underline']),
        ], is_array($hf['baris_instansi'] ?? null) ? $hf['baris_instansi'] : []),
        'alamat' => (string) ($hf['alamat'] ?? ''),
        'kontak' => (string) ($hf['kontak'] ?? ''),
        'logoLeft' => ! empty($hf['logo_base64']) ? array_merge(
            is_array($hf['logo_left_meta'] ?? null) ? $hf['logo_left_meta'] : ['wrap' => 'inline', 'w' => 1.6, 'h' => 0, 'x' => 0, 'y' => 0, 'lock' => true, 'crop' => ['t' => 0, 'r' => 0, 'b' => 0, 'l' => 0]],
            ['data' => $hf['logo_base64']]
        ) : null,
        'logoRight' => ! empty($hf['logo_kanan_base64']) ? array_merge(
            is_array($hf['logo_right_meta'] ?? null) ? $hf['logo_right_meta'] : ['wrap' => 'inline', 'w' => 1.6, 'h' => 0, 'x' => 0, 'y' => 0, 'lock' => true, 'crop' => ['t' => 0, 'r' => 0, 'b' => 0, 'l' => 0]],
            ['data' => $hf['logo_kanan_base64']]
        ) : null,
        'garis' => [
            'gaya' => (string) ($hf['garis_gaya'] ?? 'tebal_tipis'),
            'atas' => (int) ($hf['garis_atas_px'] ?? 3),
            'bawah' => (int) ($hf['garis_bawah_px'] ?? 1),
            'jarak' => (int) ($hf['garis_jarak_px'] ?? 2),
            'warna' => (string) ($hf['garis_warna'] ?? '#000000'),
            'kiri' => (int) ($hf['garis_kiri_px'] ?? 0),
            'lebar' => (int) ($hf['garis_lebar_pct'] ?? 100),
        ],
        'bismillah' => [
            'show' => (bool) ($hf['bismillah_show'] ?? ($hf['tampilkan_bismillah'] ?? true)),
            'size' => (int) ($hf['bismillah_size_pt'] ?? 22),
            'w' => (float) ($hf['bismillah_width_cm'] ?? 5.5),
            'data' => $hf['bismillah_base64'] ?? '',
        ],
    ];
    $pakaiBismillahPrv = $denganBismillah ?? true;
    $skalaPrv = isset($scale) ? (float) $scale : 0.72;
@endphp
<div class="rt-kop-inline"
     x-data="{
        kopCfg: @js($kopDataPrv),
        tampilBism: @js((bool) $pakaiBismillahPrv),
        init() {
            if (!window.RTFormatter) return;
            $el.innerHTML = window.RTFormatter.kop(this.kopCfg) + (this.tampilBism ? window.RTFormatter.bismillah(this.kopCfg) : '');
        }
     }"
     style="zoom: {{ $skalaPrv }}; margin-bottom: 6px;"></div>
