@extends('layouts.app')

@section('title', 'Shipment Details - ' . $shipment->tracking_number)

@section('content')
<div class="space-y-6 max-w-5xl mx-auto">
    <!-- Tombol Kembali & Judul Halaman -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <a href="{{ route('customer.dashboard') }}" class="inline-flex items-center text-xs font-semibold text-[#0B1F3A] hover:text-[#C59B27] transition mb-2">
                &larr; Kembali ke Pengiriman Saya
            </a>
            <div class="flex items-center space-x-3">
                <h1 class="text-2xl font-extrabold text-slate-900 font-mono tracking-tight">{{ $shipment->tracking_number }}</h1>
                @php
                    $statusBadge = match($shipment->current_status->value) {
                        'DELIVERED' => 'bg-emerald-100 text-emerald-800 border-emerald-300',
                        'IN_TRANSIT' => 'bg-blue-100 text-blue-800 border-blue-300',
                        'PICKED_UP' => 'bg-amber-100 text-amber-800 border-amber-300',
                        'BOOKED' => 'bg-indigo-100 text-indigo-800 border-indigo-300',
                        default => 'bg-slate-100 text-slate-800 border-slate-300',
                    };
                @endphp
                <span class="inline-flex px-3 py-1 rounded-full text-xs font-bold border {{ $statusBadge }}">
                    {{ $shipment->current_status->label() }}
                </span>
            </div>
            <p class="text-xs text-slate-500 mt-1">Consignment ID #{{ $shipment->id }} &bull; Owned by {{ $shipment->customer->name }}</p>
        </div>

        <!-- Lencana Status Keterlambatan -->
        <div>
            @if($shipment->is_delayed)
                <div class="px-4 py-2.5 rounded-lg bg-rose-50 border border-rose-200 text-right">
                    <span class="text-xs font-semibold text-rose-800 uppercase tracking-wide block">Peringatan Keterlambatan</span>
                    <span class="text-sm font-bold text-rose-700">+{{ $shipment->delay_hours }} Jam ({{ $shipment->delay_severity->label() }})</span>
                </div>
            @else
                <div class="px-4 py-2.5 rounded-lg bg-emerald-50 border border-emerald-200 text-right">
                    <span class="text-xs font-semibold text-emerald-800 uppercase tracking-wide block">Status Jadwal</span>
                    <span class="text-sm font-bold text-emerald-700">Tepat Waktu / Optimal</span>
                </div>
            @endif
        </div>
    </div>

    <!-- Kartu Ikhtisar: Rute & Jadwal Pengiriman -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <!-- Lokasi Asal & Tujuan -->
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm space-y-4">
            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500">Rute Jalur Transit</h2>
            <div class="flex items-start justify-between">
                <div>
                    <span class="text-[10px] uppercase font-semibold text-slate-400 block">Hub Asal (Origin)</span>
                    <p class="text-base font-bold text-slate-900">{{ $shipment->originLocation->city }}, {{ $shipment->originLocation->country }}</p>
                    <p class="text-xs text-slate-500">{{ $shipment->originLocation->name }}</p>
                    <p class="text-[11px] font-mono text-slate-400 mt-0.5">{{ $shipment->originLocation->latitude }}, {{ $shipment->originLocation->longitude }}</p>
                </div>
                <div class="px-4 text-slate-300 font-bold text-lg">&rarr;</div>
                <div class="text-right">
                    <span class="text-[10px] uppercase font-semibold text-slate-400 block">Hub Tujuan (Destination)</span>
                    <p class="text-base font-bold text-slate-900">{{ $shipment->destinationLocation->city }}, {{ $shipment->destinationLocation->country }}</p>
                    <p class="text-xs text-slate-500">{{ $shipment->destinationLocation->name }}</p>
                    <p class="text-[11px] font-mono text-slate-400 mt-0.5">{{ $shipment->destinationLocation->latitude }}, {{ $shipment->destinationLocation->longitude }}</p>
                </div>
            </div>
            <div class="pt-2 border-t border-slate-100 flex items-center justify-between text-xs text-slate-600">
                <span>Ekspedisi yang Ditugaskan:</span>
                <span class="font-semibold text-slate-900">{{ $shipment->carrier->name }} ({{ $shipment->carrier->code }})</span>
            </div>
        </div>

        <!-- Jadwal & Estimasi Waktu Tempuh -->
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm space-y-3">
            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500">Garis Waktu &amp; Milestone ETA</h2>
            <div class="grid grid-cols-2 gap-3 text-xs">
                <div class="p-2.5 rounded bg-slate-50 border border-slate-100">
                    <span class="text-[10px] text-slate-400 uppercase font-semibold block">Perkiraan Keberangkatan</span>
                    <span class="font-medium text-slate-800">{{ $shipment->expected_departure ? $shipment->expected_departure->format('M d, Y H:i') : '-' }}</span>
                </div>
                <div class="p-2.5 rounded bg-slate-50 border border-slate-100">
                    <span class="text-[10px] text-slate-400 uppercase font-semibold block">Rencana Kedatangan</span>
                    <span class="font-medium text-slate-800">{{ $shipment->expected_arrival ? $shipment->expected_arrival->format('M d, Y H:i') : '-' }}</span>
                </div>
                <div class="p-2.5 rounded bg-indigo-50 border border-indigo-100 col-span-2">
                    <span class="text-[10px] text-indigo-700 uppercase font-semibold block">Estimasi Waktu Kedatangan Terkini (ETA)</span>
                    <span class="text-sm font-bold text-indigo-950 font-mono">{{ $shipment->current_eta ? $shipment->current_eta->format('l, F j, Y - H:i') : '-' }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Daftar Barang Kargo -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900">Daftar Barang Kargo Konsinyasi</h2>
            <span class="text-xs text-slate-500">Category: <strong class="text-slate-800">{{ $shipment->cargo_category }}</strong> &bull; Total Berat: <strong class="text-slate-800">{{ number_format($shipment->total_weight, 2) }} kg</strong></span>
        </div>
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    <th class="py-2.5 px-6">Deskripsi Barang</th>
                    <th class="py-2.5 px-6">Kategori</th>
                    <th class="py-2.5 px-6 text-right">Jumlah</th>
                    <th class="py-2.5 px-6 text-right">Berat (kg)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-slate-700">
                @forelse($shipment->items as $item)
                    <tr>
                        <td class="py-3 px-6 font-medium text-slate-900">{{ $item->item_name }}</td>
                        <td class="py-3 px-6 text-slate-500">{{ $item->cargo_category }}</td>
                        <td class="py-3 px-6 text-right font-mono">{{ number_format($item->quantity) }}</td>
                        <td class="py-3 px-6 text-right font-mono">{{ number_format($item->weight, 2) }} kg</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="py-4 text-center text-slate-400">Rincian barang tidak tersedia.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Riwayat Titik Pantau Pelacakan (Hanya-Baca) -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h2 class="text-sm font-bold text-slate-900">Riwayat Pelacakan &amp; Titik Pantau</h2>
            <span class="text-xs text-slate-500 font-mono">{{ $shipment->trackingEvents->count() }} titik pantau</span>
        </div>
        <div class="space-y-4">
            @php
                $sortedEvents = $shipment->trackingEvents->sortBy([
                    ['event_timestamp', 'asc'],
                    ['id', 'asc']
                ]);
            @endphp
            @forelse($sortedEvents as $event)
                <div class="flex items-start space-x-3 text-xs border-l-2 border-indigo-400 pl-4 py-1">
                    <div>
                        <div class="flex items-center space-x-2">
                            <span class="font-bold text-slate-900">{{ $event->status->label() }}</span>
                            <span class="text-slate-400">&bull;</span>
                            <span class="text-slate-600 font-medium">{{ $event->location_name }}</span>
                            <span class="text-slate-400">&bull;</span>
                            <span class="text-slate-400 font-mono">{{ $event->event_timestamp ? $event->event_timestamp->format('Y-m-d H:i') : '' }}</span>
                        </div>
                        <p class="text-slate-600 mt-1">{{ $event->description }}</p>
                    </div>
                </div>
            @empty
                <p class="text-xs text-slate-400 italic">Belum ada riwayat pelacakan yang dicatat.</p>
            @endforelse
        </div>
    </div>

    <!-- Pemberitahuan Kendala Pengiriman (jika ada) -->
    @if($shipment->exceptions->count() > 0)
        <div class="bg-rose-50 rounded-xl border border-rose-200 p-6">
            <h2 class="text-sm font-bold text-rose-900 mb-3">Pemberitahuan &amp; Kendala Kargo yang Dicatat</h2>
            <div class="space-y-3">
                @foreach($shipment->exceptions as $exception)
                    <div class="bg-white p-3.5 rounded-lg border border-rose-100 text-xs text-slate-700">
                        <div class="flex items-center justify-between mb-1">
                            <span class="font-bold text-rose-800">{{ $exception->exception_type->label() }}</span>
                            <span class="px-2 py-0.5 rounded text-[10px] font-semibold {{ $exception->status->value === 'RESOLVED' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                Status: {{ $exception->status->value }}
                            </span>
                        </div>
                        <p class="text-slate-600">{{ $exception->description }}</p>
                        @if($exception->resolved_at)
                            <p class="text-[10px] text-emerald-700 mt-1 font-medium">Resolved at: {{ $exception->resolved_at->format('Y-m-d H:i') }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
