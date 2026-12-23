{{-- Jenjang pelatihan dan penanda instruktur. Variabel: $k --}}
@forelse($k->jenjangUnik() as $j)
    <x-ui.status :nada="$j === 'SC' ? 'khusus' : 'berhasil'">{{ $j }}</x-ui.status>
@empty
    <span class="text-[13px] text-ink-600">Belum ada jenjang</span>
@endforelse
@if($k->is_instruktur && $k->instruktur_aktif)
    <x-ui.status nada="khusus">Instruktur</x-ui.status>
@endif
