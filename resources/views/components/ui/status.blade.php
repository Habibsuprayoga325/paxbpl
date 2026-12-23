@props(['nada' => 'netral'])
{{-- nada: netral | berhasil (selesai, disetujui, aktif) | menunggu (perlu tindakan) | khusus (instruktur) | bahaya (ditolak) --}}
<span {{ $attributes->class(['fg-status', $nada]) }}>{{ $slot }}</span>
