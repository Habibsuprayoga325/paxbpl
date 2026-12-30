@props(['node', 'puncak' => false, 'sub' => 'Lihat profil & sindikat'])

@php
    $clickable = ! empty($node['profil_id']);
@endphp

@if($clickable)
    <button type="button" class="pb-org-card {{ $puncak ? 'puncak' : '' }}" @click="bukaProfil({{ (int) $node['profil_id'] }})">
        <span class="pb-org-avatar">
            @if(! empty($node['foto']))
                <img src="{{ $node['foto'] }}" alt="Foto {{ $node['nama'] }}" width="64" height="64" loading="lazy">
            @else
                <span aria-hidden="true">{{ $node['inisial'] ?? 'PB' }}</span>
            @endif
        </span>
        <span class="pb-org-body">
            <strong>{{ $node['nama'] }}</strong>
            <span class="pb-org-jabatan">{{ $node['jabatan'] }}</span>
            <small>{{ $sub }} &rarr;</small>
        </span>
    </button>
@else
    <div class="pb-org-card statis {{ $puncak ? 'puncak' : '' }}">
        <span class="pb-org-avatar">
            @if(! empty($node['foto']))
                <img src="{{ $node['foto'] }}" alt="" width="64" height="64" loading="lazy">
            @else
                <span aria-hidden="true">{{ $node['inisial'] ?? 'PB' }}</span>
            @endif
        </span>
        <span class="pb-org-body">
            <strong>{{ $node['nama'] }}</strong>
            @if(($node['nama'] ?? '') !== ($node['jabatan'] ?? ''))
                <span class="pb-org-jabatan">{{ $node['jabatan'] }}</span>
            @endif
        </span>
    </div>
@endif
