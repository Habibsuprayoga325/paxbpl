<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Balasan Surat Permohonan</title>
</head>
<body style="font-family: 'Segoe UI', Tahoma, Arial, sans-serif; color: #12211A; background: #F6F8F5; margin: 0; padding: 24px;">
    <div style="max-width: 620px; margin: 0 auto; background: #FFFFFF; border: 1px solid #DFE5E1; border-radius: 14px; overflow: hidden;">
        <div style="background: #00753A; color: #FFFFFF; padding: 18px 24px;">
            <div style="font-size: 12px; opacity: 0.9;">BADAN PENGELOLA LATIHAN (BPL)</div>
            <div style="font-size: 18px; font-weight: 700; margin-top: 2px;">HMI Cabang (P) Kabupaten Bekasi</div>
        </div>
        <div style="padding: 22px 24px; line-height: 1.6; font-size: 14px;">
            <p style="margin-top: 0;"><strong>Assalamu'alaikum Wr. Wb.</strong></p>
            <p>Yth. <strong>{{ $surat->dari }}</strong>,</p>
            <p>
                Terima kasih telah mengirimkan surat permohonan Anda dengan perihal
                <strong>"{{ $surat->perihal ?: 'Permohonan Surat' }}"</strong>
                (diterima pada {{ $surat->created_at?->format('d/m/Y H:i') }} WIB).
            </p>
            <p>Permohonan Anda telah diverifikasi dan ditindaklanjuti oleh Badan Pengelola Latihan (BPL) HMI Cabang (P) Kabupaten Bekasi.</p>

            @if($surat->catatan)
                <div style="background: #F4F9F6; border-left: 4px solid #00753A; padding: 12px 14px; border-radius: 6px; margin: 16px 0;">
                    <div style="font-size: 12px; font-weight: 700; color: #00753A; text-transform: uppercase;">Catatan Tindak Lanjut</div>
                    <div style="margin-top: 4px; white-space: pre-line;">{{ $surat->catatan }}</div>
                </div>
            @endif

            @if($surat->berkasBalasan)
                <p>Surat balasan resmi dalam format PDF telah kami lampirkan langsung pada email ini.</p>
            @endif

            <p style="margin-bottom: 0;">
                <em>Billahittaufiq Wal Hidayah,</em><br>
                <strong>Wassalamu'alaikum Wr. Wb.</strong>
            </p>
        </div>
        <div style="background: #F6F8F5; border-top: 1px solid #DFE5E1; padding: 12px 24px; font-size: 12px; color: #526058;">
            Dashboard PA &times; BPL — HMI Cabang (P) Kabupaten Bekasi
        </div>
    </div>
</body>
</html>
