@extends('layouts.app')

@section('title', 'Portal Pelanggan - Pengiriman Saya')

@section('content')
<div class="space-y-6">
    <!-- Banner Header dengan Informasi Pelanggan -->
    <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-3">
                <h1 class="text-2xl font-bold text-slate-900">Portal Kargo Pelanggan</h1>
                <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-emerald-100 text-emerald-700 border border-emerald-200">
                    Akses Khusus Pelanggan Terisolasi
                </span>
            </div>
            <p class="text-sm text-slate-500 mt-1">Pelacakan langsung status kargo dan jadwal perjalanan untuk pemesanan konsinyasi perusahaan Anda.</p>
        </div>
        <div class="text-xs text-slate-500 bg-slate-50 border border-slate-200 rounded-lg p-3">
            <span class="font-semibold text-slate-700 block">Akun Pelanggan:</span>
            <span class="text-slate-900 font-medium">{{ $user->name }}</span>
            <span class="block text-slate-400">{{ $user->email }}</span>
        </div>
    </div>

    <!-- Kartu Statistik Kargo Pelanggan -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-xl border border-slate-200/90 shadow-2xs hover:shadow-md hover:border-[#C59B27]/50 transition-all duration-200 block group">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Pengiriman Anda</span>
                <div class="w-8 h-8 rounded-lg bg-slate-100 border border-slate-200 flex items-center justify-center text-[#0B1F3A]">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                    </svg>
                </div>
            </div>
            <div class="mt-3 flex items-baseline">
                <span class="text-3xl font-extrabold text-slate-900">{{ $stats['total_shipments'] }}</span>
                <span class="ml-2 text-xs text-slate-400 group-hover:text-[#C59B27] transition">kargo &rarr;</span>
            </div>
        </div>

        <div class="bg-white p-5 rounded-xl border border-slate-200/90 shadow-2xs hover:shadow-md hover:border-[#C59B27]/50 transition-all duration-200 block group">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Sedang Dalam Rute</span>
                <div class="w-8 h-8 rounded-lg bg-blue-50 border border-blue-200 flex items-center justify-center text-blue-700">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"/>
                    </svg>
                </div>
            </div>
            <div class="mt-3 flex items-baseline">
                <span class="text-3xl font-extrabold text-[#0B1F3A]">{{ $stats['active_shipments'] }}</span>
                <span class="ml-2 text-xs text-slate-400 group-hover:text-[#C59B27] transition">perjalanan &rarr;</span>
            </div>
        </div>

        <div class="bg-white p-5 rounded-xl border border-slate-200/90 shadow-2xs hover:shadow-md hover:border-emerald-300 transition-all duration-200 block group">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Telah Diterima</span>
                <div class="w-8 h-8 rounded-lg bg-emerald-50 border border-emerald-200 flex items-center justify-center text-emerald-700">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
            <div class="mt-3 flex items-baseline">
                <span class="text-3xl font-extrabold text-emerald-600">{{ $stats['delivered_shipments'] }}</span>
                <span class="ml-2 text-xs text-slate-400 group-hover:text-emerald-600 transition">selesai &rarr;</span>
            </div>
        </div>

        <div class="bg-white p-5 rounded-xl border border-slate-200/90 shadow-2xs hover:shadow-md hover:border-rose-300 transition-all duration-200 block group">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Peringatan Terlambat</span>
                <div class="w-8 h-8 rounded-lg bg-rose-50 border border-rose-200 flex items-center justify-center text-rose-700">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
            <div class="mt-3 flex items-baseline">
                <span class="text-3xl font-extrabold {{ $stats['delayed_shipments'] > 0 ? 'text-rose-600' : 'text-slate-900' }}">
                    {{ $stats['delayed_shipments'] }}
                </span>
                <span class="ml-2 text-xs text-slate-400 group-hover:text-rose-600 transition">ditandai &rarr;</span>
            </div>
        </div>
    </div>

    <!-- Tabel Kargo Pelanggan (Terisolasi ketat berdasarkan customer_id) -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-base font-bold text-slate-900">Daftar Portofolio Pengiriman Kargo Anda</h2>
            <span class="text-xs text-slate-500">Disaring khusus ID Akun: {{ $user->id }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <th class="py-3 px-6">Nomor Resi (Tracking #)</th>
                        <th class="py-3 px-6">Ekspedisi</th>
                        <th class="py-3 px-6">Rute</th>
                        <th class="py-3 px-6">Status</th>
                        <th class="py-3 px-6">Kondisi Jadwal</th>
                        <th class="py-3 px-6">Estimasi Tiba (ETA)</th>
                        <th class="py-3 px-6 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 text-slate-700">
                    @forelse($shipments as $shipment)
                        <tr class="hover:bg-slate-50/50 transition">
                            <td class="py-3.5 px-6 font-mono font-bold text-[#0B1F3A]">
                                <a href="{{ route('customer.shipments.show', $shipment) }}" class="hover:text-[#C59B27] hover:underline">
                                    {{ $shipment->tracking_number }}
                                </a>
                            </td>
                            <td class="py-3.5 px-6">
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-800 text-xs font-semibold border border-slate-200">
                                    {{ $shipment->carrier->name }} ({{ $shipment->carrier->code }})
                                </span>
                            </td>
                            <td class="py-3.5 px-6 text-xs text-slate-600">
                                <span class="font-medium text-slate-800">{{ $shipment->originLocation->city }}</span>
                                &rarr;
                                <span class="font-medium text-slate-800">{{ $shipment->destinationLocation->city }}</span>
                            </td>
                            <td class="py-3.5 px-6">
                                @php
                                    $statusBadge = match($shipment->current_status->value) {
                                        'DELIVERED' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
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
                                @if($shipment->is_delayed)
                                    <span class="inline-flex items-center text-rose-700 font-semibold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500 mr-1.5"></span>
                                        Terlambat +{{ $shipment->delay_hours }} jam ({{ $shipment->delay_severity->label() }})
                                    </span>
                                @else
                                    <span class="inline-flex items-center text-emerald-700 font-medium">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5"></span>
                                        Tepat Waktu (On Schedule)
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-6 text-xs font-mono">
                                {{ $shipment->current_eta ? $shipment->current_eta->format('M d, Y H:i') : '-' }}
                            </td>
                            <td class="py-3.5 px-6 text-right">
                                <a href="{{ route('customer.shipments.show', $shipment) }}"
                                    class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-semibold text-[#0B1F3A] bg-slate-100 hover:bg-[#0B1F3A] hover:text-white border border-slate-200 hover:ring-2 hover:ring-[#C59B27]/40 transition">
                                    Lihat Detail &rarr;
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-slate-500">
                                Saat ini belum ada pengiriman kargo yang terdaftar di bawah akun Anda.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
