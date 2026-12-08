@extends('layouts.app')

@section('title', 'Dasbor Operator Logistik')

@section('content')
<div class="space-y-6">
    <!-- Banner Header Dasbor -->
    <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-3">
                <h1 class="text-2xl font-bold text-slate-900">Pusat Operasional Logistik</h1>
                <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-blue-100 text-blue-700 border border-blue-200">
                    Operasional &amp; Dispatch
                </span>
            </div>
            <p class="text-sm text-slate-500 mt-1">Pemantauan operasional pengiriman, pelacakan rute kargo, dan eskalasi penanganan kendala aktif.</p>
        </div>
        <div class="flex items-center space-x-3">
            <a href="{{ route('shipments.create') }}"
               class="inline-flex items-center px-4 py-2.5 rounded-lg bg-[#0B1F3A] hover:bg-[#122B4D] active:bg-[#08172C] text-white text-xs font-semibold shadow-xs border border-[#1E3A5F] transition">
                <svg class="w-4 h-4 mr-1.5 text-[#C59B27]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                + Tambah Pengiriman Baru
            </a>
            <div class="text-xs text-slate-500 bg-slate-50 border border-slate-200 rounded-lg p-2.5">
                <span class="font-semibold text-slate-700 block">Operator Terhubung:</span>
                <span>{{ Auth::user()->name }}</span>
            </div>
        </div>
    </div>

    <!-- Grid Statistik Operasional dengan Tautan Pintas -->
    <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
        <!-- Total Pengiriman -->
        <a href="{{ route('shipments.index') }}" class="bg-white p-5 rounded-xl border border-slate-200/90 shadow-2xs hover:shadow-md hover:border-[#C59B27]/50 transition-all duration-200 block group">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Pengiriman</span>
                <div class="w-8 h-8 rounded-lg bg-slate-100 border border-slate-200 flex items-center justify-center text-[#0B1F3A]">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                    </svg>
                </div>
            </div>
            <div class="mt-3 flex items-baseline">
                <span class="text-3xl font-extrabold text-slate-900">{{ $stats['total_shipments'] }}</span>
                <span class="ml-2 text-xs text-slate-400 group-hover:text-[#C59B27] transition">daftar &rarr;</span>
            </div>
        </a>

        <!-- Dalam Perjalanan (In Transit) -->
        <a href="{{ route('shipments.index', ['status' => 'IN_TRANSIT']) }}" class="bg-white p-5 rounded-xl border border-slate-200/90 shadow-2xs hover:shadow-md hover:border-[#C59B27]/50 transition-all duration-200 block group">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Dalam Perjalanan</span>
                <div class="w-8 h-8 rounded-lg bg-blue-50 border border-blue-200 flex items-center justify-center text-blue-700">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"/>
                    </svg>
                </div>
            </div>
            <div class="mt-3 flex items-baseline">
                <span class="text-3xl font-extrabold text-[#0B1F3A]">{{ $stats['in_transit'] }}</span>
                <span class="ml-2 text-xs text-slate-400 group-hover:text-[#C59B27] transition">di perjalanan &rarr;</span>
            </div>
        </a>

        <!-- Dijemput Kurir (Picked Up) -->
        <a href="{{ route('shipments.index', ['status' => 'PICKED_UP']) }}" class="bg-white p-5 rounded-xl border border-slate-200/90 shadow-2xs hover:shadow-md hover:border-[#C59B27]/50 transition-all duration-200 block group">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Telah Dijemput</span>
                <div class="w-8 h-8 rounded-lg bg-amber-50 border border-amber-200 flex items-center justify-center text-amber-700">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                    </svg>
                </div>
            </div>
            <div class="mt-3 flex items-baseline">
                <span class="text-3xl font-extrabold text-amber-600">{{ $stats['picked_up'] }}</span>
                <span class="ml-2 text-xs text-slate-400 group-hover:text-amber-600 transition">di terminal &rarr;</span>
            </div>
        </a>

        <!-- Kargo Terlambat -->
        <a href="{{ route('shipments.index', ['is_delayed' => 1]) }}" class="bg-white p-5 rounded-xl border border-slate-200/90 shadow-2xs hover:shadow-md hover:border-rose-300 transition-all duration-200 block group">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Peringatan Terlambat</span>
                <div class="w-8 h-8 rounded-lg bg-rose-50 border border-rose-200 flex items-center justify-center text-rose-700">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
            <div class="mt-3 flex items-baseline">
                <span class="text-3xl font-extrabold {{ $stats['delayed_shipments'] > 0 ? 'text-rose-600' : 'text-slate-900' }}">{{ $stats['delayed_shipments'] }}</span>
                <span class="ml-2 text-xs text-slate-400 group-hover:text-rose-600 transition">ditandai &rarr;</span>
            </div>
        </a>

        <!-- Kendala Kargo Aktif (Open Exceptions) -->
        <a href="{{ route('exceptions.index') }}" class="bg-white p-5 rounded-xl border border-slate-200/90 shadow-2xs hover:shadow-md hover:border-rose-300 transition-all duration-200 block group col-span-2 md:col-span-1">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Kendala Aktif (Open)</span>
                <div class="w-8 h-8 rounded-lg bg-rose-50 border border-rose-200 flex items-center justify-center text-rose-700">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
            </div>
            <div class="mt-3 flex items-baseline">
                <span class="text-3xl font-extrabold {{ $stats['open_exceptions'] > 0 ? 'text-rose-600' : 'text-slate-900' }}">
                    {{ $stats['open_exceptions'] }}
                </span>
                <span class="ml-2 text-xs text-slate-400 group-hover:text-rose-600 transition">tindakan &rarr;</span>
            </div>
        </a>
    </div>

    <!-- Tabel Pengiriman Operasional Aktif -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-base font-bold text-slate-900">Jalur Kargo Operasional Aktif</h2>
            <a href="{{ route('shipments.index') }}" class="text-xs font-semibold text-[#0B1F3A] hover:text-[#C59B27] transition">
                Semua Pengiriman &rarr;
            </a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <th class="py-3 px-6">Nomor Resi (Tracking #)</th>
                        <th class="py-3 px-6">Pelanggan</th>
                        <th class="py-3 px-6">Ekspedisi</th>
                        <th class="py-3 px-6">Kategori Kargo</th>
                        <th class="py-3 px-6">Status</th>
                        <th class="py-3 px-6">Kendala</th>
                        <th class="py-3 px-6">Estimasi Tiba (ETA)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 text-slate-700">
                    @forelse($operationalShipments as $shipment)
                        <tr class="hover:bg-slate-50/50 transition">
                            <td class="py-3.5 px-6 font-mono font-bold text-[#0B1F3A]">
                                <a href="{{ route('shipments.show', $shipment) }}" class="hover:text-[#C59B27] hover:underline">
                                    {{ $shipment->tracking_number }}
                                </a>
                            </td>
                            <td class="py-3.5 px-6 font-medium text-slate-900">
                                {{ $shipment->customer->name }}
                            </td>
                            <td class="py-3.5 px-6">
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-800 text-xs font-semibold border border-slate-200">
                                    {{ $shipment->carrier->code }}
                                </span>
                            </td>
                            <td class="py-3.5 px-6 text-xs text-slate-600">
                                {{ $shipment->cargo_category }} ({{ number_format($shipment->total_weight, 2) }} kg)
                            </td>
                            <td class="py-3.5 px-6">
                                @php
                                    $statusBadge = match($shipment->current_status->value) {
                                        'IN_TRANSIT' => 'bg-blue-50 text-blue-700 border-blue-200',
                                        'PICKED_UP' => 'bg-amber-50 text-amber-700 border-amber-200',
                                        'BOOKED' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                                        default => 'bg-slate-50 text-slate-700 border-slate-200',
                                    };
                                    $statusIndo = match($shipment->current_status->value) {
                                        'CREATED' => 'Dibuat (Created)',
                                        'BOOKED' => 'Dipesan (Booked)',
                                        'PICKED_UP' => 'Dijemput (Picked Up)',
                                        'IN_TRANSIT' => 'Dalam Perjalanan (In Transit)',
                                        'DELIVERED' => 'Terkirim (Delivered)',
                                        default => $shipment->current_status->label(),
                                    };
                                @endphp
                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $statusBadge }}">
                                    {{ $statusIndo }}
                                </span>
                            </td>
                            <td class="py-3.5 px-6 text-xs">
                                @if($shipment->exceptions->count() > 0)
                                    @php $firstEx = $shipment->exceptions->first(); @endphp
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold {{ $firstEx->status->value === 'OPEN' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800' }}">
                                        {{ $firstEx->exception_type->label() }} ({{ $firstEx->status->value }})
                                    </span>
                                @else
                                    <span class="text-slate-400">Lancar</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-6 text-xs font-mono">
                                {{ $shipment->current_eta ? $shipment->current_eta->format('Y-m-d H:i') : '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-slate-500">
                                Tidak ada pengiriman operasional aktif saat ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
