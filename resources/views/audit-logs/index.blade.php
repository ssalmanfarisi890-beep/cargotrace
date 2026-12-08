@extends('layouts.app')

@section('title', 'Riwayat Aktivitas Sistem (Audit Log)')

@section('content')
<div class="space-y-6">
    <!-- Banner Header Halaman -->
    <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-3">
                <h1 class="text-2xl font-bold text-slate-900">Riwayat Aktivitas Sistem</h1>
                <span class="px-2.5 py-0.5 text-xs font-bold rounded-full bg-[#0B1F3A]/10 text-[#0B1F3A] border border-[#0B1F3A]/20">
                    Audit Trail (Read-Only)
                </span>
            </div>
            <p class="text-sm text-slate-500 mt-1">Catatan jejak audit permanen dari seluruh aksi perubahan data, master kurir, hub, manifes pengiriman, dan checkpoint.</p>
        </div>
        <div class="flex items-center space-x-2">
            <span class="text-xs text-slate-500 bg-slate-50 border border-slate-200 px-3 py-1.5 rounded-lg flex items-center">
                <svg class="w-4 h-4 text-emerald-500 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                </svg>
                Integritas Data Terjamin
            </span>
        </div>
    </div>

    <!-- Statistik Ringkas Audit -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Log Tercatat</span>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-2xl font-extrabold text-slate-900">{{ $stats['total_logs'] }}</span>
                <span class="text-xs text-slate-400">Entri Terverifikasi</span>
            </div>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Aktivitas Hari Ini</span>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-2xl font-extrabold text-blue-700">{{ $stats['today_logs'] }}</span>
                <span class="text-xs text-slate-400">Mutasi 24 Jam Terakhir</span>
            </div>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Pengguna Aktif</span>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-2xl font-extrabold text-emerald-600">{{ $stats['unique_actors'] }}</span>
                <span class="text-xs text-emerald-400">Aktor Teridentifikasi</span>
            </div>
        </div>
    </div>

    <!-- Filter & Pencarian Log -->
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3">
            <div class="sm:col-span-5 relative">
                <input type="text" name="search" value="{{ request('search') }}"
                       placeholder="Cari tindakan, nama pengguna, atau ID entitas..."
                       class="w-full pl-9 pr-4 py-2 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27]">
                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
            </div>
            <div class="sm:col-span-3">
                <select name="user_id" class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27]">
                    <option value="">Semua Aktor Pengguna</option>
                    @foreach($actors as $actor)
                        <option value="{{ $actor->id }}" {{ request('user_id') == $actor->id ? 'selected' : '' }}>
                            {{ $actor->name }} ({{ $actor->role->value }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <select name="action_module" class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27]">
                    <option value="">Semua Modul</option>
                    @foreach($modules as $key => $label)
                        <option value="{{ $key }}" {{ request('action_module') === $key ? 'selected' : '' }}>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2 flex items-center space-x-2">
                <button type="submit" class="px-4 py-2 bg-[#0B1F3A] hover:bg-[#122B4D] text-white text-sm font-semibold rounded-lg transition shadow-xs w-full">
                    Filter
                </button>
                @if(request()->hasAny(['search', 'user_id', 'action_module']))
                    <a href="{{ route('admin.audit-logs.index') }}" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-medium rounded-lg transition">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Tabel Riwayat Audit Log -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <th class="py-3.5 px-4">Waktu</th>
                        <th class="py-3.5 px-4">Pengguna (Aktor)</th>
                        <th class="py-3.5 px-4">Tindakan (Action)</th>
                        <th class="py-3.5 px-4">Objek Data Terkait</th>
                        <th class="py-3.5 px-4">Ringkasan Perubahan</th>
                        <th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse($auditLogs as $log)
                        <tr class="hover:bg-slate-50/75 transition">
                            <!-- Waktu -->
                            <td class="py-3.5 px-4 whitespace-nowrap text-xs text-slate-600">
                                <span class="font-bold text-slate-800 block">{{ $log->created_at->format('d M Y, H:i:s') }}</span>
                                <span class="text-[11px] text-slate-400 font-mono">{{ $log->created_at->diffForHumans() }}</span>
                            </td>

                            <!-- Aktor -->
                            <td class="py-3.5 px-4">
                                @if($log->user)
                                    <div class="flex items-center space-x-2">
                                        <div class="w-7 h-7 rounded-full bg-slate-100 border border-slate-200 flex items-center justify-center font-bold text-slate-600 text-xs">
                                            {{ strtoupper(substr($log->user->name, 0, 1)) }}
                                        </div>
                                        <div>
                                            <span class="font-bold text-slate-900 text-xs block">{{ $log->user->name }}</span>
                                            <span class="text-[10px] font-mono text-slate-400">{{ $log->user->email }}</span>
                                        </div>
                                    </div>
                                @else
                                    <span class="text-xs text-slate-400 italic">Sistem / Anonymous</span>
                                @endif
                            </td>

                            <!-- Tindakan -->
                            <td class="py-3.5 px-4">
                                @php
                                    $actionName = $log->action;
                                    $badgeClass = 'bg-slate-100 text-slate-700 border-slate-200';
                                    if (str_contains($actionName, 'created')) {
                                        $badgeClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                                    } elseif (str_contains($actionName, 'updated') || str_contains($actionName, 'eta')) {
                                        $badgeClass = 'bg-blue-50 text-blue-700 border-blue-200';
                                    } elseif (str_contains($actionName, 'deleted')) {
                                        $badgeClass = 'bg-rose-50 text-rose-700 border-rose-200';
                                    } elseif (str_contains($actionName, 'exception')) {
                                        $badgeClass = 'bg-amber-50 text-amber-700 border-amber-200';
                                    }
                                @endphp
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-mono font-semibold border {{ $badgeClass }}">
                                    {{ $log->action }}
                                </span>
                            </td>

                            <!-- Objek Data -->
                            <td class="py-3.5 px-4 text-xs">
                                <span class="font-semibold text-slate-800 block">{{ class_basename($log->auditable_type) }}</span>
                                <span class="text-slate-400 font-mono">ID: #{{ $log->auditable_id }}</span>
                            </td>

                            <!-- Ringkasan Perubahan -->
                            <td class="py-3.5 px-4 text-xs text-slate-600 max-w-xs truncate">
                                @if($log->new_values)
                                    <span class="font-mono text-slate-500 bg-slate-100 px-1.5 py-0.5 rounded text-[11px]">
                                        {{ count($log->new_values) }} parameter diubah
                                    </span>
                                @elseif($log->old_values && !$log->new_values)
                                    <span class="font-mono text-rose-600 bg-rose-50 px-1.5 py-0.5 rounded text-[11px]">
                                        Entitas dihapus
                                    </span>
                                @else
                                    <span class="text-slate-400 italic">Tidak ada rincian nilai</span>
                                @endif
                            </td>

                            <!-- Aksi -->
                            <td class="py-3.5 px-4 text-right">
                                <a href="{{ route('admin.audit-logs.show', $log) }}"
                                   class="inline-flex items-center px-2.5 py-1.5 rounded-md text-xs font-semibold text-[#0B1F3A] bg-slate-100 hover:bg-[#0B1F3A] hover:text-white border border-slate-200 transition">
                                    Rincian Audit &rarr;
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 px-6">
                                <div class="max-w-md mx-auto text-center space-y-3.5">
                                    @if(request()->hasAny(['search', 'user_id', 'action_module']))
                                        <div class="mx-auto w-12 h-12 rounded-full bg-amber-50 border border-amber-200 flex items-center justify-center text-amber-600 shadow-xs">
                                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                            </svg>
                                        </div>
                                        <div>
                                            <h3 class="text-sm font-bold text-slate-900">Catatan Audit Tidak Ditemukan</h3>
                                            <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                                                Tidak ada catatan riwayat audit yang sesuai dengan filter atau kata kunci pencarian. Coba bersihkan filter pencarian atau pilih modul lainnya.
                                            </p>
                                        </div>
                                        <div>
                                            <a href="{{ route('admin.audit-logs.index') }}"
                                               class="inline-flex items-center px-3.5 py-1.5 rounded-lg text-xs font-semibold text-[#0B1F3A] bg-slate-100 hover:bg-[#0B1F3A] hover:text-white border border-slate-300 shadow-xs transition">
                                                <svg class="w-3.5 h-3.5 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                                </svg>
                                                Reset Filter Audit
                                            </a>
                                        </div>
                                    @else
                                        <div class="mx-auto w-14 h-14 rounded-full bg-[#0B1F3A]/5 border border-[#0B1F3A]/15 flex items-center justify-center text-[#0B1F3A] shadow-xs">
                                            <svg class="w-7 h-7 text-[#0B1F3A]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                            </svg>
                                        </div>
                                        <div>
                                            <h3 class="text-sm font-bold text-slate-900">Belum Ada Aktivitas Audit Tercatat</h3>
                                            <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                                                Setiap perubahan data shipment, update checkpoint, dan insiden kargo akan otomatis dicatat dalam log audit platform ini.
                                            </p>
                                        </div>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($auditLogs->hasPages())
            <div class="px-6 py-4 border-t border-slate-200 bg-slate-50">
                {{ $auditLogs->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
