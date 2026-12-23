{{--
    Pemilih jam 24 jam (jam dan menit kelipatan 5). Mengirim satu nilai "HH:MM" pada kolom $name.
    jam / menit: nama variabel Alpine yang menyimpan bagian jam dan menit.
--}}
@props(['label', 'name', 'jam', 'menit', 'wajib' => false])
<fieldset class="min-w-0">
    <legend class="fg-label">{{ $label }} (WIB)@if($wajib)<span class="text-danger-700" aria-hidden="true"> *</span>@endif</legend>
    <input type="hidden" name="{{ $name }}" x-bind:value="{{ $jam }} + ':' + {{ $menit }}">
    <div class="flex items-center gap-1.5">
        <select x-model="{{ $jam }}" aria-label="{{ $label }}, jam" class="fg-input min-w-0 flex-1 px-2! tabular-nums">
            @for($h = 0; $h < 24; $h++)<option value="{{ sprintf('%02d', $h) }}">{{ sprintf('%02d', $h) }}</option>@endfor
        </select>
        <span class="font-semibold text-ink-600" aria-hidden="true">:</span>
        <select x-model="{{ $menit }}" aria-label="{{ $label }}, menit" class="fg-input min-w-0 flex-1 px-2! tabular-nums">
            @for($m = 0; $m < 60; $m += 5)<option value="{{ sprintf('%02d', $m) }}">{{ sprintf('%02d', $m) }}</option>@endfor
            <template x-if="{{ $menit }} && !['00','05','10','15','20','25','30','35','40','45','50','55'].includes(String({{ $menit }}))">
                <option :value="{{ $menit }}" x-text="{{ $menit }}"></option>
            </template>
        </select>
    </div>
</fieldset>
