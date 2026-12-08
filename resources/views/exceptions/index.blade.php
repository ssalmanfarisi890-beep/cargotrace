@extends('layouts.app')

@section('title', 'Registri Kendala Kargo (Cargo Exceptions)')

@section('content')
<div class="space-y-6">
    <!-- Header Halaman -->
    <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-3">
                <h1 class="text-2xl font-bold text-slate-900">Registri Kendala &amp; Insiden Kargo (Cargo Exceptions Registry)</h1>
                <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-rose-100 text-rose-700 border border-rose-200">
                    Incident Oversight
                </span>
            </div>
            <p class="text-sm text-slate-500 mt-1">
                Registri terpusat untuk penahanan bea cukai, keterlambatan cuaca, kerusakan kargo, dan kendala dokumentasi.
            </p>
        </div>
        <div class="text-xs text-slate-500 bg-slate-50 border border-slate-200 rounded-lg p-2.5 text-right">
            <span>Total Insiden Dicatat:</span>
            <strong class="text-slate-800 block text-sm font-mono">{{ $exceptions->total() }} records</strong>
        </div>
    </div>

    <!-- Toolbar Pencarian & Filter -->
    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
        <form action="{{ route('exceptions.index') }}" method="GET" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-3">
                <!-- Pencarian Nomor Resi -->
                <div>
                    <label for="search" class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1">Cari No. Resi</label>
                    <input type="text" id="search" name="search" value="{{ request('search') }}"
                           placeholder="e.g. CT-2026-004..."
                           class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27] font-mono">
                </div>

                <!-- Filter Jenis Kendala -->
                <div>
                    <label for="exception_type" class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1">Jenis Insiden</label>
                    <select id="exception_type" name="exception_type"
                            class="w-full px-2.5 py-2 rounded-lg border border-slate-300 text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27] bg-white">
                        <option value="">Semua Jenis Insiden</option>
                        @foreach($exceptionTypes as $type)
                            <option value="{{ $type->value }}" {{ request('exception_type') === $type->value ? 'selected' : '' }}>
                                {{ $type->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Filter Status Kendala -->
                <div>
                    <label for="status" class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1">Status Penanganan</label>
                    <select id="status" name="status"
                            class="w-full px-2.5 py-2 rounded-lg border border-slate-300 text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27] bg-white">
                        <option value="">Semua Status</option>
                        @foreach($exceptionStatuses as $st)
                            <option value="{{ $st->value }}" {{ request('status') === $st->value ? 'selected' : '' }}>
                                {{ $st->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Filter Tingkat Keparahan -->
                <div>
                    <label for="severity" class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1">Tingkat Keparahan</label>
                    <select id="severity" name="severity"
                            class="w-full px-2.5 py-2 rounded-lg border border-slate-300 text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27] bg-white">
                        <option value="">Semua Tingkat Keparahan</option>
                        @foreach($delaySeverities as $sev)
                            <option value="{{ $sev->value }}" {{ request('severity') === $sev->value ? 'selected' : '' }}>
                                {{ $sev->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Urutan Tampilan -->
                <div>
                    <label for="sort" class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1">Urutan</label>
                    <select id="sort" name="sort"
                            class="w-full px-2.5 py-2 rounded-lg border border-slate-300 text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27] bg-white">
                        <option value="newest" {{ request('sort', 'newest') === 'newest' ? 'selected' : '' }}>Terbaru Terlebih Dahulu</option>
                        <option value="oldest" {{ request('sort') === 'oldest' ? 'selected' : '' }}>Terlama Terlebih Dahulu</option>
                    </select>
                </div>
            </div>

            <div class="flex justify-end space-x-2 pt-2 border-t border-slate-100">
                <a href="{{ route('exceptions.index') }}"
                   class="px-3.5 py-1.5 rounded-lg border border-slate-300 text-xs font-semibold text-slate-600 hover:bg-slate-50 transition">
                    Reset
                </a>
                <button type="submit"
                        class="px-4 py-1.5 rounded-lg bg-[#0B1F3A] hover:bg-[#122B4D] text-white text-xs font-semibold shadow-xs border border-[#1E3A5F] transition">Terapkan Filter</button>
            </div>
        </form>
    </div>

    <!-- Tabel Kendala & Insiden Kargo -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                        <th class="py-3 px-5">Incident ID</th>
                        <th class="py-3 px-5">Consignment #</th>
                        <th class="py-3 px-5">Customer</th>
                        <th class="py-3 px-5">Incident Type</th>
                        <th class="py-3 px-5">Severity</th>
                        <th class="py-3 px-5">Status</th>
                        <th class="py-3 px-5">Logged Date</th>
                        <th class="py-3 px-5 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($exceptions as $exception)
                        @php
                            $statusBadge = match($exception->status->value) {
                                'OPEN' => 'bg-rose-100 text-rose-800 border-rose-200',
                                'INVESTIGATING' => 'bg-amber-100 text-amber-800 border-amber-200',
                                'RESOLVED' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                                default => 'bg-slate-100 text-slate-800 border-slate-200',
                            };

                            $sevBadge = match($exception->severity->value) {
                                'HIGH' => 'bg-rose-50 text-rose-700 border-rose-200',
                                'MEDIUM' => 'bg-orange-50 text-orange-700 border-orange-200',
                                'LOW' => 'bg-amber-50 text-amber-700 border-amber-200',
                                default => 'bg-slate-50 text-slate-700 border-slate-200',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/50 transition">
                            <td class="py-3.5 px-5 font-mono font-bold text-slate-900">
                                #EX-{{ str_pad($exception->id, 4, '0', STR_PAD_LEFT) }}
                            </td>
                            <td class="py-3.5 px-5 font-mono font-bold text-[#0B1F3A]">
                                <a href="{{ route('shipments.show', $exception->shipment_id) }}" class="hover:text-[#C59B27] hover:underline">
                                    {{ $exception->shipment->tracking_number }}
                                </a>
                            </td>
                            <td class="py-3.5 px-5 font-medium text-slate-900">
                                {{ $exception->shipment->customer->name }}
                            </td>
                            <td class="py-3.5 px-5 font-semibold text-slate-800">
                                {{ $exception->exception_type->label() }}
                            </td>
                            <td class="py-3.5 px-5">
                                <span class="inline-flex px-2 py-0.5 rounded text-[10px] font-semibold border {{ $sevBadge }}">
                                    {{ $exception->severity->label() }}
                                </span>
                            </td>
                            <td class="py-3.5 px-5">
                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-bold border {{ $statusBadge }}">
                                    {{ $exception->status->label() }}
                                </span>
                            </td>
                            <td class="py-3.5 px-5 font-mono text-slate-500">
                                {{ $exception->created_at ? $exception->created_at->format('Y-m-d H:i') : '-' }}
                            </td>
                            <td class="py-3.5 px-5 text-right whitespace-nowrap">
                                <a href="{{ route('exceptions.show', $exception) }}"
                                   class="inline-flex items-center px-2.5 py-1.5 rounded-md text-xs font-semibold text-[#0B1F3A] bg-slate-100 hover:bg-[#0B1F3A] hover:text-white border border-slate-200 transition">
                                    View File &rarr;
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 px-6">
                                <div class="max-w-md mx-auto text-center space-y-3.5">
                                    @if(request()->hasAny(['search', 'exception_type', 'status', 'severity']))
                                        <div class="mx-auto w-12 h-12 rounded-full bg-amber-50 border border-amber-200 flex items-center justify-center text-amber-600 shadow-xs">
                                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                                            </svg>
                                        </div>
                                        <div>
                                            <h3 class="text-sm font-bold text-slate-900">Tidak Ada Insiden yang Sesuai Filter</h3>
                                            <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                                                No cargo exceptions match the selected filter criteria. Coba sesuaikan kata kunci pelacakan atau ubah parameter tipe, status, dan tingkat keparahan insiden.
                                            </p>
                                        </div>
                                        <div>
                                            <a href="{{ route('exceptions.index') }}"
                                               class="inline-flex items-center px-3.5 py-1.5 rounded-lg text-xs font-semibold text-[#0B1F3A] bg-slate-100 hover:bg-[#0B1F3A] hover:text-white border border-slate-300 shadow-xs transition">
                                                <svg class="w-3.5 h-3.5 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                                </svg>
                                                Reset Filter Insiden
                                            </a>
                                        </div>
                                    @else
                                        <div class="mx-auto w-12 h-12 rounded-full bg-emerald-50 border border-emerald-200 flex items-center justify-center text-emerald-600 shadow-xs">
                                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                            </svg>
                                        </div>
                                        <div>
                                            <h3 class="text-sm font-bold text-slate-900">Operasional Bersih &mdash; Tidak Ada Insiden</h3>
                                            <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                                                Saat ini tidak ada laporan insiden kargo atau hambatan logistik dalam sistem. Seluruh proses transit berjalan normal.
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

        @if($exceptions->hasPages())
            <div class="px-6 py-4 border-t border-slate-200">
                {{ $exceptions->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
