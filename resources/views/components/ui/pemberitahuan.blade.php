@props(['nada' => 'berhasil'])
{{-- nada: berhasil | menunggu | khusus | bahaya --}}
<div role="{{ $nada === 'bahaya' ? 'alert' : 'status' }}" {{ $attributes->class(['fg-alert', $nada]) }}>
    <x-ui.ikon :nama="['berhasil' => 'centang-bulat', 'bahaya' => 'peringatan'][$nada] ?? 'info'" class="w-5 h-5 mt-px" />
    <div class="min-w-0 flex-1">{{ $slot }}</div>
</div>
