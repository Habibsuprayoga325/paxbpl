@extends('layouts.app')

@section('judul', 'Log Aktivitas')

@section('konten')
    <div class="mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <div class="flex items-center gap-4">
                <img src="{{ asset('images/3d/perisai.webp') }}" alt="" class="fg-gambar-kepala">
                <div class="min-w-0">
                    <h1 class="text-2xl font-semibold tracking-tight text-ink-950">Log Aktivitas &amp; Audit Keamanan</h1>
                    <p class="mt-1 text-sm text-ink-600 max-w-3xl">Rekam jejak seluruh login, perubahan data, unduhan dokumen, dan tindakan keamanan sistem.</p>
                </div>
            </div>
        </div>
        <a href="{{ route('log.ekspor', request()->query()) }}"
           class="fg-btn-primary shrink-0">
            Unduh Excel (.xlsx)
        </a>
    </div>

    <form method="GET" action="{{ route('log.index') }}" class="fg-card p-4 mb-5 grid grid-cols-2 sm:grid-cols-12 gap-3 items-center">
        <div class="col-span-2 sm:col-span-4">
            <input aria-label="Cari username, nama, aksi, atau detail" type="text" name="q" value="{{ $q }}" placeholder="Cari username, nama, aksi, atau detail..."
                   class="fg-input">
        </div>
        <div class="sm:col-span-3">
            <select aria-label="Peran" name="role" class="fg-input">
                <option value="">Semua Peran</option>
                @foreach($roleList as $k => $lbl)
                    <option value="{{ $k }}" @selected($role === $k)>{{ $lbl }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-3">
            <select aria-label="Komisariat" name="komisariat_id" class="fg-input">
                <option value="">Semua Komisariat</option>
                @foreach($komisariatList as $kom)
                    <option value="{{ $kom->id }}" @selected((int) $komisariatId === (int) $kom->id)>{{ $kom->namaSingkat() }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-span-2 sm:col-span-2 flex gap-2">
            <button type="submit" class="fg-btn-primary flex-1">Filter</button>
            @if($q !== '' || $role !== '' || $komisariatId > 0)
                <a href="{{ route('log.index') }}" class="fg-btn-secondary">Reset</a>
            @endif
        </div>
    </form>

    <div class="fg-card p-3 sm:p-4">
        <div class="fg-table-wrap">
            <table class="fg-table bertumpuk">
                <thead>
                    <tr>
                        <th scope="col">Waktu (WIB)</th>
                        <th scope="col">Pengguna</th>
                        <th scope="col">Peran</th>
                        <th scope="col">Aktivitas &amp; Detail</th>
                        <th scope="col">IP</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        <tr>
                            <td class="whitespace-nowrap tabular-nums">
                                {{ $log->created_at?->format('d/m/Y H:i:s') }} WIB
                            </td>
                            <td data-label="Pengguna"><div>
                                <div class="font-semibold text-ink-950">{{ $log->nama }}</div>
                                <div class="text-[13px] font-mono text-ink-500">{{ $log->username }}</div></div></td>
                            <td data-label="Peran" class="whitespace-nowrap"><div>
                                <span class="fg-status berhasil whitespace-nowrap">
                                    {{ \App\Models\User::labelPeran($log->role) }}
                                </span></div></td>
                            <td data-label="Aktivitas &amp; Detail"><div>
                                <div class="font-semibold text-ink-950">{{ $log->aksi }}</div>
                                @if($log->detail)
                                    <div class="text-[13px] text-ink-600 mt-0.5">{{ $log->detail }}</div>
                                @endif</div></td>
                            <td data-label="IP" class="whitespace-nowrap tabular-nums"><div>
                                {{ $log->ip_address ?? '-' }}</div></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center">Belum ada log aktivitas yang cocok.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($logs->hasPages())
            <div class="px-4 py-3 border-t border-line-200">{{ $logs->links() }}</div>
        @endif
    </div>
@endsection
