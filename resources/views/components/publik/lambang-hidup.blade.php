{{-- Kartu "Arti lambang HMI" di bawah tanya jawab. Gaya: public/css/lambang-hidup.css, gerak: public/js/lambang-hidup.js --}}
@php($gambarLambang = asset('images/lambang-hmi.png'))
<link rel="stylesheet" href="{{ asset('css/lambang-hidup.css') }}?v=1">
<div class="pb-hidup" data-lambang-hidup role="group" aria-label="Arti lambang HMI" style="--lambang: url('{{ $gambarLambang }}')">
    <canvas class="pb-hidup-debu" aria-hidden="true"></canvas>
    <div class="pb-hidup-isi">
        <button type="button" class="pb-hidup-panggung" aria-label="Lambang HMI. Putar ulang animasi Yakin Usaha Sampai">
            <span class="pb-hidup-lambang" aria-hidden="true">
                @for ($lapis = 8; $lapis >= 1; $lapis--)
                    <img class="tebal" src="{{ $gambarLambang }}" alt="" style="transform: translateZ(-{{ $lapis * 1.5 }}px)">
                @endfor
                <img src="{{ $gambarLambang }}" alt="" width="458" height="1240">
                <span class="pb-hidup-kilau"></span>
                <svg class="pb-hidup-sorot" viewBox="0 0 332 900" preserveAspectRatio="none">
                    <g><path class="redup" d="M2 87L70 2L118 64L166 2L215 64L262 2L330 87V785L166 898L2 785ZM2 87L70 2L118 64L166 2L215 64L262 2L330 87V130L262 45L215 107L166 45L118 107L70 45L2 130Z"/><path class="garis" pathLength="1" d="M2 87L70 2L118 64L166 2L215 64L262 2L330 87"/></g>
                    <g><path class="redup" d="M2 87L70 2L118 64L166 2L215 64L262 2L330 87V785L166 898L2 785ZM211 135A90.3 90.3 0 1 0 211 277A75.2 75.2 0 1 1 211 135ZM221 170L230 195L256 195L235 211L242 236L221 221L200 236L207 211L187 195L212 195Z"/><path class="garis" pathLength="1" d="M211 135A90.3 90.3 0 1 0 211 277A75.2 75.2 0 1 1 211 135Z"/><path class="garis" pathLength="1" d="M221 170L230 195L256 195L235 211L242 236L221 221L200 236L207 211L187 195L212 195Z"/></g>
                    <g><path class="garis" pathLength="1" d="M166 40V872"/><path class="garis" pathLength="1" d="M24 318H308"/></g>
                    <g><path class="redup" d="M2 87L70 2L118 64L166 2L215 64L262 2L330 87V785L166 898L2 785ZM85 352H134V408H199V352H248V494H199V438H134V494H85ZM65 657V549C85 510 145 510 166 538C187 510 250 510 269 549V657H226V572C222 558 191 558 187 572V657H147V572C143 558 114 558 110 572V657ZM141 680H191V827H141Z"/><path class="garis" pathLength="1" d="M85 352H134V408H199V352H248V494H199V438H134V494H85Z"/><path class="garis" pathLength="1" d="M65 657V549C85 510 145 510 166 538C187 510 250 510 269 549V657H226V572C222 558 191 558 187 572V657H147V572C143 558 114 558 110 572V657Z"/><path class="garis" pathLength="1" d="M141 680H191V827H141Z"/></g>
                    <g><path class="redup" d="M2 87L70 2L118 64L166 2L215 64L262 2L330 87V785L166 898L2 785ZM2 690H330V785L166 898L2 785Z"/><path class="garis" pathLength="1" d="M2 690V785L166 898L330 785V690"/></g>
                    <g><path class="garis" pathLength="1" d="M2 87L70 2L118 64L166 2L215 64L262 2L330 87V785L166 898L2 785Z"/></g>
                </svg>
            </span>
        </button>
        <div class="pb-hidup-teks">
            <h3>Arti di Balik Lambang HMI</h3>
            <div class="pb-hidup-arti">
                <div class="aktif"><strong>Puncak Tiga</strong><p>Melambangkan Iman, Islam, dan Ihsan, juga keterpaduan iman, ilmu, dan amal.</p></div>
                <div><strong>Bulan Bintang</strong><p>Lambang kejayaan umat Islam di seluruh dunia.</p></div>
                <div><strong>Hijau dan Hitam</strong><p>Hijau berarti keimanan dan kemakmuran, hitam berarti ilmu pengetahuan. Keduanya seimbang dalam diri kader.</p></div>
                <div><strong>Warna Putih</strong><p>Kemurnian dan kesucian perjuangan HMI.</p></div>
                <div><strong>Bentuk Pena</strong><p>Kader HMI selalu haus akan ilmu pengetahuan dan informasi.</p></div>
                <div><strong>Bentuk Perisai</strong><p>HMI berdiri di depan sebagai pelopor.</p></div>
            </div>
            <div class="pb-hidup-kendali">
                <button type="button" class="pb-hidup-langkah" aria-label="Puncak Tiga" title="Puncak Tiga"><span><i></i></span></button>
                <button type="button" class="pb-hidup-langkah" aria-label="Bulan Bintang" title="Bulan Bintang"><span><i></i></span></button>
                <button type="button" class="pb-hidup-langkah" aria-label="Hijau dan Hitam" title="Hijau dan Hitam"><span><i></i></span></button>
                <button type="button" class="pb-hidup-langkah" aria-label="Warna Putih" title="Warna Putih"><span><i></i></span></button>
                <button type="button" class="pb-hidup-langkah" aria-label="Bentuk Pena" title="Bentuk Pena"><span><i></i></span></button>
                <button type="button" class="pb-hidup-langkah" aria-label="Bentuk Perisai" title="Bentuk Perisai"><span><i></i></span></button>
                <button type="button" class="pb-hidup-jeda" aria-label="Jeda">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path class="henti" d="M7 5h3.5v14H7zM13.5 5H17v14h-3.5z"/><path class="putar" d="M8 5l11 7-11 7z"/></svg>
                </button>
            </div>
            <a href="#kontak" class="pb-hidup-tanya">Tanya Sekretariat</a>
        </div>
    </div>
</div>
<script src="{{ asset('js/lambang-hidup.js') }}?v=1" defer></script>
