@extends('layouts.app')

@section('judul', 'Log Aktivitas')

@section('konten')
    <div class="mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-ink-950 tracking-tight">Log Aktivitas &amp; Audit Keamanan</h1>
            <p class="text-sm text-ink-600 mt-0.5">Rekam jejak seluruh login, perubahan data, unduhan dokumen, dan tindakan keamanan sistem.</p>
        </div>
        <a href="{{ route('log.ekspor', request()->query()) }}"
           class="px-4 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-sm font-semibold transition shrink-0">
            Unduh Excel (.xlsx)
        </a>
    </div>

    <form method="GET" action="{{ route('log.index') }}" class="bg-white rounded-lg border border-line-200 p-4 mb-5 grid sm:grid-cols-12 gap-3 items-center">
        <div class="sm:col-span-4">
            <input type="text" name="q" value="{{ $q }}" placeholder="Cari username, nama, aksi, atau detail..."
                   class="w-full rounded-md border border-line-300 px-3 py-2 text-sm focus:border-hmi-700 outline-none">
        </div>
        <div class="sm:col-span-3">
            <select name="role" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                <option value="">Semua Peran</option>
                @foreach($roleList as $k => $lbl)
                    <option value="{{ $k }}" @selected($role === $k)>{{ $lbl }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-3">
            <select name="komisariat_id" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                <option value="">Semua Komisariat</option>
                @foreach($komisariatList as $kom)
                    <option value="{{ $kom->id }}" @selected((int) $komisariatId === (int) $kom->id)>{{ $kom->namaSingkat() }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-2 flex gap-2">
            <button type="submit" class="flex-1 px-3 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-sm font-semibold cursor-pointer">Filter</button>
            @if($q !== '' || $role !== '' || $komisariatId > 0)
                <a href="{{ route('log.index') }}" class="px-3 py-2 rounded-md border border-line-300 text-xs font-semibold text-ink-600 flex items-center">Reset</a>
            @endif
        </div>
    </form>

    <div class="bg-white rounded-lg border border-line-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-canvas border-b border-line-200 text-xs uppercase tracking-wider text-ink-600">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Waktu (WIB)</th>
                        <th class="px-4 py-3 font-semibold">Pengguna</th>
                        <th class="px-4 py-3 font-semibold">Peran</th>
                        <th class="px-4 py-3 font-semibold">Aktivitas &amp; Detail</th>
                        <th class="px-4 py-3 font-semibold">IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line-200">
                    @forelse($logs as $log)
                        <tr class="hover:bg-canvas/70">
                            <td class="px-4 py-3 font-mono text-xs text-ink-600 whitespace-nowrap">
                                {{ $log->created_at?->format('d/m/Y H:i:s') }} WIB
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-ink-950">{{ $log->nama }}</div>
                                <div class="text-xs font-mono text-ink-500">{{ $log->username }}</div>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="inline-block px-2 py-0.5 rounded border border-hmi-200 bg-hmi-100 text-hmi-900 text-xs font-medium whitespace-nowrap">
                                    {{ \App\Models\User::labelPeran($log->role) }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-ink-950">{{ $log->aksi }}</div>
                                @if($log->detail)
                                    <div class="text-xs text-ink-600 mt-0.5">{{ $log->detail }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-ink-500 whitespace-nowrap">
                                {{ $log->ip_address ?? '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-ink-500">Belum ada log aktivitas yang cocok.</td>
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
