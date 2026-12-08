@extends('layouts.app')

@section('title', 'Shipment Details - ' . $shipment->tracking_number)

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
    <style>
        /* Latar belakang warna samudra gelap untuk kontainer Leaflet agar tidak terjadi kilatan putih atau tile kosong */
        #shipment-map,
        #shipment-map .leaflet-container {
            background-color: #081628 !important;
        }
        #shipment-map .leaflet-tile {
            transition: opacity 0.15s ease-in-out;
        }
        /* Kustomisasi tampilan popup Leaflet */
        .leaflet-popup-content-wrapper {
            background: #ffffff;
            border-radius: 0.75rem;
            padding: 0;
            box-shadow: 0 20px 25px -5px rgba(11, 31, 58, 0.25), 0 8px 10px -6px rgba(11, 31, 58, 0.2);
            border: 1px solid rgba(11, 31, 58, 0.15);
            overflow: hidden;
            font-family: 'Inter', system-ui, sans-serif;
        }
        .leaflet-popup-content {
            margin: 0 !important;
            line-height: 1.4;
        }
        .leaflet-popup-tip {
            background: #ffffff;
            border: 1px solid rgba(11, 31, 58, 0.15);
        }
        /* Scrollbar kustom untuk bilah tab pada tampilan seluler */
        .tab-scroll-container::-webkit-scrollbar {
            height: 4px;
        }
        .tab-scroll-container::-webkit-scrollbar-track {
            background: #F1F5F9;
        }
        .tab-scroll-container::-webkit-scrollbar-thumb {
            background: #CBD5E1;
            border-radius: 9999px;
        }

        /* Penanda Pin Logistik Kustom */
        .ct-map-pin {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            transform: translate(-50%, -100%);
            pointer-events: auto;
            cursor: pointer;
        }
        .ct-pin-bubble {
            width: 32px;
            height: 32px;
            border-radius: 9999px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2.5px solid #ffffff;
            box-shadow: 0 4px 12px rgba(0,0,0,0.35);
            transition: transform 0.18s ease-in-out;
            color: #ffffff;
        }
        .ct-pin-bubble:hover {
            transform: scale(1.18);
        }
        .ct-pin-halo {
            position: absolute;
            width: 52px;
            height: 52px;
            border-radius: 9999px;
            background: rgba(197, 155, 39, 0.35);
            animation: ctRadarPulse 2.2s cubic-bezier(0.24, 0, 0.38, 1) infinite;
            pointer-events: none;
            z-index: -1;
            top: -10px;
        }
        @keyframes ctRadarPulse {
            0% { transform: scale(0.6); opacity: 0.95; }
            50% { transform: scale(1.35); opacity: 0.45; }
            100% { transform: scale(2.1); opacity: 0; }
        }
        .ct-pin-tag {
            white-space: nowrap;
            font-size: 10px;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 6px;
            margin-bottom: 3px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.3);
            pointer-events: none;
            user-select: none;
            display: flex;
            align-items: center;
            gap: 4px;
        }
        .ct-pin-stem {
            width: 2px;
            height: 4px;
            background: rgba(0,0,0,0.4);
        }
    </style>
@endpush

@section('content')
<div class="space-y-6 max-w-5xl mx-auto">
    <!-- Navigasi Kembali & Bilah Header Atas -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <a href="{{ Auth::user()->isCustomer() ? route('customer.dashboard') : route('shipments.index') }}"
               class="inline-flex items-center text-xs font-semibold text-[#0B1F3A] hover:text-[#C59B27] transition mb-2 space-x-1">
                <span>&larr;</span>
                <span>{{ Auth::user()->isCustomer() ? 'Kembali ke Dashboard Saya' : 'Kembali ke Direktori Pengiriman' }}</span>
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
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold border {{ $statusBadge }}">
                    @if($shipment->current_status->value === 'IN_TRANSIT')
                        <span class="w-2 h-2 rounded-full bg-blue-600 mr-1.5 animate-pulse"></span>
                    @elseif($shipment->current_status->value === 'DELIVERED')
                        <span class="w-2 h-2 rounded-full bg-emerald-600 mr-1.5"></span>
                    @endif
                    {{ $shipment->current_status->label() }}
                </span>
            </div>
            <p class="text-xs text-slate-500 mt-1">
                ID Konsinyasi #{{ $shipment->id }} &bull; Pelanggan: <strong>{{ $shipment->customer->name }}</strong> ({{ $shipment->customer->email }})
            </p>
        </div>

        <!-- Lencana Status Keterlambatan & Tombol Aksi -->
        <div class="flex items-center space-x-3">
            @if($shipment->is_delayed)
                <div class="px-4 py-2.5 rounded-lg bg-rose-50 border border-rose-200 text-right">
                    <span class="text-xs font-semibold text-rose-800 uppercase tracking-wide block">Peringatan Keterlambatan</span>
                    <span class="text-sm font-bold text-rose-700">+{{ $shipment->delay_hours }}h ({{ $shipment->delay_severity->label() }})</span>
                </div>
            @else
                <div class="px-4 py-2.5 rounded-lg bg-emerald-50 border border-emerald-200 text-right">
                    <span class="text-xs font-semibold text-emerald-800 uppercase tracking-wide block">Status Jadwal</span>
                    <span class="text-sm font-bold text-emerald-700">Tepat Waktu / Optimal</span>
                </div>
            @endif

            @can('update', $shipment)
                <a href="{{ route('shipments.edit', $shipment) }}"
                   class="inline-flex items-center px-3.5 py-2 rounded-lg bg-[#0B1F3A] hover:bg-[#122B4D] text-white text-xs font-semibold shadow-xs transition">
                    Edit
                </a>
            @endcan

            @can('delete', $shipment)
                <form action="{{ route('shipments.destroy', $shipment) }}" method="POST" class="inline"
                      onsubmit="return confirm('Apakah Anda yakin ingin menghapus pengiriman {{ $shipment->tracking_number }}?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="inline-flex items-center px-3.5 py-2 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-semibold transition">
                        Delete
                    </button>
                </form>
            @endcan
        </div>
    </div>

    @php
        $activeExceptionsCount = $shipment->exceptions->whereIn('status.value', ['OPEN', 'INVESTIGATING'])->count();
        $totalExceptionsCount = $shipment->exceptions->count();
        $totalEventsCount = $shipment->trackingEvents->count();
        $totalItemsCount = $shipment->items->count();
    @endphp

    <!-- P2.2 & P4.1: BILAH NAVIGASI TAB -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-1.5 sm:p-2">
        <nav class="flex space-x-1 sm:space-x-2 overflow-x-auto tab-scroll-container pb-1 sm:pb-0" aria-label="Shipment Sections" role="tablist">
            <!-- Tab 1: Ikhtisar Pengiriman -->
            <button type="button" role="tab" id="tab-overview" data-target="pane-overview"
                    onclick="switchShipmentTab('overview')"
                    class="tab-btn inline-flex items-center space-x-2 px-3.5 py-2.5 rounded-lg text-xs font-bold transition whitespace-nowrap bg-[#0B1F3A] text-white shadow-xs">
                <svg class="w-4 h-4 text-[#C59B27]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Ringkasan &amp; ETA</span>
            </button>

            <!-- Tab 2: Peta Rute & Cuaca -->
            <button type="button" role="tab" id="tab-map" data-target="pane-map"
                    onclick="switchShipmentTab('map')"
                    class="tab-btn inline-flex items-center space-x-2 px-3.5 py-2.5 rounded-lg text-xs font-semibold transition whitespace-nowrap text-slate-600 hover:text-slate-900 hover:bg-slate-100">
                <svg class="w-4 h-4 text-slate-400 group-hover:text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                </svg>
                <span>Peta Rute &amp; Cuaca</span>
                @if($mapData['has_map_data'])
                    <span class="w-2 h-2 rounded-full bg-emerald-500 inline-block" title="Koordinat aktif"></span>
                @endif
            </button>

            <!-- Tab 3: Riwayat Pelacakan -->
            <button type="button" role="tab" id="tab-tracking" data-target="pane-tracking"
                    onclick="switchShipmentTab('tracking')"
                    class="tab-btn inline-flex items-center space-x-2 px-3.5 py-2.5 rounded-lg text-xs font-semibold transition whitespace-nowrap text-slate-600 hover:text-slate-900 hover:bg-slate-100">
                <svg class="w-4 h-4 text-slate-400 group-hover:text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                </svg>
                <span>Riwayat Pelacakan</span>
                <span class="tab-badge px-2 py-0.5 text-[10px] font-bold rounded-full bg-slate-100 text-slate-600 border border-slate-200">
                    {{ $totalEventsCount }}
                </span>
            </button>

            <!-- Tab 4: Barang Kargo -->
            <button type="button" role="tab" id="tab-items" data-target="pane-items"
                    onclick="switchShipmentTab('items')"
                    class="tab-btn inline-flex items-center space-x-2 px-3.5 py-2.5 rounded-lg text-xs font-semibold transition whitespace-nowrap text-slate-600 hover:text-slate-900 hover:bg-slate-100">
                <svg class="w-4 h-4 text-slate-400 group-hover:text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                </svg>
                <span>Item Kargo</span>
                <span class="tab-badge px-2 py-0.5 text-[10px] font-bold rounded-full bg-slate-100 text-slate-600 border border-slate-200">
                    {{ $totalItemsCount }}
                </span>
            </button>

            <!-- Tab 5: Kendala & Insiden -->
            <button type="button" role="tab" id="tab-exceptions" data-target="pane-exceptions"
                    onclick="switchShipmentTab('exceptions')"
                    class="tab-btn inline-flex items-center space-x-2 px-3.5 py-2.5 rounded-lg text-xs font-semibold transition whitespace-nowrap text-slate-600 hover:text-slate-900 hover:bg-slate-100">
                <svg class="w-4 h-4 text-slate-400 group-hover:text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <span>Kendala &amp; Insiden</span>
                @if($activeExceptionsCount > 0)
                    <span class="tab-badge px-2 py-0.5 text-[10px] font-bold rounded-full bg-rose-100 text-rose-700 border border-rose-300 animate-pulse">
                        {{ $activeExceptionsCount }}
                    </span>
                @else
                    <span class="tab-badge px-2 py-0.5 text-[10px] font-bold rounded-full bg-slate-100 text-slate-600 border border-slate-200">
                        {{ $totalExceptionsCount }}
                    </span>
                @endif
            </button>
        </nav>
    </div>

    <!-- ========================================================================= -->
    <!-- PANEL TAB 1: IKHTISAR & ANALISIS ESTIMASI TIBA (ETA) -->
    <!-- ========================================================================= -->
    <div id="pane-overview" class="tab-pane space-y-6">
        <!-- Bilah Progres Pengiriman Bertahap (Progress Stepper) -->
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400 block">Progres Siklus Transit Kargo</span>
                    <h2 class="text-sm font-bold text-slate-900">
                        {{ $shipment->originLocation->city }} &rarr; {{ $shipment->destinationLocation->city }}
                    </h2>
                </div>
                <div class="flex items-center space-x-3 text-xs">
                    <span class="text-slate-500">Progres: <strong class="text-[#0B1F3A] font-mono">{{ $mapData['progress_percentage'] ?? 50 }}%</strong></span>
                    <button type="button" onclick="switchShipmentTab('map')"
                            class="inline-flex items-center text-xs font-semibold text-[#0B1F3A] hover:text-[#C59B27] bg-[#0B1F3A]/5 hover:bg-[#0B1F3A]/10 px-2.5 py-1 rounded-md transition">
                        <span>Lihat di Peta &rarr;</span>
                    </button>
                </div>
            </div>

            <!-- Bilah Progres Visual -->
            <div class="w-full bg-slate-100 rounded-full h-2.5 overflow-hidden">
                <div class="bg-gradient-to-r from-[#0B1F3A] via-[#0284c7] to-[#C59B27] h-2.5 rounded-full transition-all duration-500"
                     style="width: {{ $mapData['progress_percentage'] ?? 50 }}%;"></div>
            </div>

            <div class="flex justify-between text-[11px] text-slate-400 pt-1">
                <span class="{{ $shipment->current_status->value !== 'CREATED' ? 'text-emerald-700 font-semibold' : 'text-slate-600' }}">1. Dipesan (Booked)</span>
                <span class="{{ in_array($shipment->current_status->value, ['PICKED_UP', 'IN_TRANSIT', 'DELIVERED']) ? 'text-emerald-700 font-semibold' : '' }}">2. Dijemput (Picked Up)</span>
                <span class="{{ in_array($shipment->current_status->value, ['IN_TRANSIT', 'DELIVERED']) ? 'text-blue-700 font-bold' : '' }}">3. Dalam Perjalanan (In Transit)</span>
                <span class="{{ $shipment->current_status->value === 'DELIVERED' ? 'text-emerald-700 font-bold' : '' }}">4. Terkirim (Delivered)</span>
            </div>
        </div>

        <!-- Kartu Ikhtisar: Rute & Jadwal Pengiriman -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <!-- Asal & Tujuan Pengiriman -->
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
                    <span class="font-semibold text-slate-900">{{ $shipment->carrier->name }} ({{ $shipment->carrier->code }} - {{ $shipment->carrier->type }})</span>
                </div>
            </div>

            <!-- Jadwal & Waktu Tahapan Perjalanan -->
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
                    <div class="p-2.5 rounded bg-[#0B1F3A]/5 border border-[#0B1F3A]/15 col-span-2">
                        <span class="text-[10px] text-[#0B1F3A] uppercase font-semibold block">Estimasi Waktu Kedatangan Terkini (ETA)</span>
                        <span class="text-sm font-bold text-[#0B1F3A] font-mono">{{ $shipment->current_eta ? $shipment->current_eta->format('l, F j, Y - H:i') : '-' }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Panel Analisis Deteksi Keterlambatan & ETA (Fase 5) -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-3 border-b border-slate-100 gap-2">
                <div class="flex items-center space-x-2.5">
                    <div class="p-2 rounded-lg {{ $shipment->is_delayed ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700' }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Analisis ETA &amp; Keterlambatan (ETA &amp; Delay Analysis)</h2>
                        <p class="text-xs text-slate-500">Deterministic transit schedule tracking &mdash; pelacakan jadwal transit deterministik dan deteksi keterlambatan.</p>
                    </div>
                </div>

                <!-- Lencana Tingkat Keparahan Keterlambatan -->
                @php
                    $severityBadge = match($shipment->delay_severity->value) {
                        'HIGH' => 'bg-rose-100 text-rose-800 border-rose-300',
                        'MEDIUM' => 'bg-orange-100 text-orange-800 border-orange-300',
                        'LOW' => 'bg-amber-100 text-amber-800 border-amber-300',
                        default => 'bg-emerald-100 text-emerald-800 border-emerald-300',
                    };
                @endphp
                <div class="flex items-center space-x-2">
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold border {{ $severityBadge }}">
                        <span class="w-1.5 h-1.5 rounded-full mr-1.5 {{ $shipment->is_delayed ? 'bg-rose-500' : 'bg-emerald-500' }}"></span>
                        {{ $shipment->delay_severity->label() }}
                    </span>
                </div>
            </div>

            <!-- Grid Metrik Keterlambatan -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                <div class="p-3 rounded-lg bg-slate-50 border border-slate-200/80">
                    <span class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider block">Rencana Kedatangan</span>
                    <span class="text-sm font-bold text-slate-800 font-mono mt-0.5 block">
                        {{ $shipment->expected_arrival ? $shipment->expected_arrival->format('Y-m-d H:i') : '-' }}
                    </span>
                    <span class="text-[11px] text-slate-400">Milestone kontrak acuan dasar</span>
                </div>

                <div class="p-3 rounded-lg bg-[#0B1F3A]/5 border border-[#0B1F3A]/15">
                    <span class="text-[10px] font-semibold text-[#0B1F3A] uppercase tracking-wider block">Estimasi Kedatangan Terkini</span>
                    <span class="text-sm font-bold text-[#0B1F3A] font-mono mt-0.5 block">
                        {{ $shipment->current_eta ? $shipment->current_eta->format('Y-m-d H:i') : '-' }}
                    </span>
                    <span class="text-[11px] text-[#0B1F3A]/80">ETA algoritmik aktif</span>
                </div>

                <div class="p-3 rounded-lg {{ $shipment->is_delayed ? 'bg-rose-50 border border-rose-200' : 'bg-emerald-50 border border-emerald-200' }}">
                    <span class="text-[10px] font-semibold {{ $shipment->is_delayed ? 'text-rose-700' : 'text-emerald-700' }} uppercase tracking-wider block">Kondisi Jadwal</span>
                    <span class="text-sm font-bold {{ $shipment->is_delayed ? 'text-rose-800' : 'text-emerald-800' }} mt-0.5 block">
                        {{ $shipment->is_delayed ? 'Delayed Schedule' : 'On Schedule / Optimal' }}
                    </span>
                    <span class="text-[11px] {{ $shipment->is_delayed ? 'text-rose-600' : 'text-emerald-600' }}">
                        {{ $shipment->is_delayed ? '+' . $shipment->delay_hours . ' hour(s) variance' : 'Within planned schedule' }}
                    </span>
                </div>

                <div class="p-3 rounded-lg bg-slate-50 border border-slate-200/80">
                    <span class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider block">Klasifikasi Tingkat Keparahan</span>
                    <span class="text-sm font-bold text-slate-800 mt-0.5 block">
                        {{ $shipment->delay_severity->value }}
                    </span>
                    <span class="text-[11px] text-slate-500">
                        Low &le; {{ config('cargotrace.delay_thresholds.low_max_hours', 6) }}h &bull; Med &le; {{ config('cargotrace.delay_thresholds.medium_max_hours', 24) }}h
                    </span>
                </div>
            </div>

            <!-- Kotak Penjelasan Deterministik Keterlambatan -->
            <div class="p-3.5 rounded-lg {{ $shipment->is_delayed ? 'bg-rose-50/70 border border-rose-200/80 text-rose-900' : 'bg-emerald-50/70 border border-emerald-200/80 text-emerald-900' }} text-xs">
                <div class="flex items-start space-x-2">
                    <span class="font-bold uppercase text-[10px] tracking-wide {{ $shipment->is_delayed ? 'text-rose-700' : 'text-emerald-700' }} block mt-0.5 whitespace-nowrap">
                        {{ $shipment->is_delayed ? 'Delay Analysis: Analisis Keterlambatan' : 'Status Analysis: Analisis Status' }}
                    </span>
                    <p class="leading-relaxed">
                        @if($shipment->is_delayed)
                            @if($shipment->current_eta && $shipment->expected_arrival && $shipment->current_eta->gt($shipment->expected_arrival))
                                Current ETA is <strong>{{ $shipment->delay_hours }} hour(s) later</strong> than Expected Arrival ({{ $shipment->expected_arrival ? $shipment->expected_arrival->format('M d, Y H:i') : '' }}).
                            @else
                                Expected Arrival ({{ $shipment->expected_arrival ? $shipment->expected_arrival->format('M d, Y H:i') : '' }}) has passed by <strong>{{ $shipment->delay_hours }} hour(s)</strong> while shipment status remains <strong>{{ $shipment->current_status->label() }}</strong> and Current ETA has not been updated past the scheduled arrival.
                            @endif
                            Categorized as <strong>{{ $shipment->delay_severity->label() }}</strong> under configured delay thresholds (Low: &le; {{ config('cargotrace.delay_thresholds.low_max_hours', 6) }}h, Medium: &le; {{ config('cargotrace.delay_thresholds.medium_max_hours', 24) }}h, High: &gt; {{ config('cargotrace.delay_thresholds.medium_max_hours', 24) }}h).
                        @else
                            Current ETA is aligned with or earlier than the scheduled arrival milestone ({{ $shipment->expected_arrival ? $shipment->expected_arrival->format('M d, Y H:i') : '' }}). Transit is progressing on time.
                        @endif
                    </p>
                </div>
                <p class="text-[11px] {{ $shipment->is_delayed ? 'text-rose-600' : 'text-emerald-600' }} mt-2 border-t {{ $shipment->is_delayed ? 'border-rose-200/60' : 'border-emerald-200/60' }} pt-1.5 italic">
                    Notice: ETA values are deterministic estimates calculated from transit events, reported carrier schedules, and operational buffer thresholds.
                </p>
            </div>

            <!-- Formulir Pembaruan Cepat ETA untuk Admin & Operator (selama belum DELIVERED) -->
            @can('updateEta', $shipment)
                <div class="pt-2">
                    <details class="text-xs group" {{ $errors->has('current_eta') || $errors->has('reason') ? 'open' : '' }}>
                        <summary class="cursor-pointer text-[#0B1F3A] hover:text-[#C59B27] font-semibold select-none inline-flex items-center space-x-1.5 p-1.5 rounded hover:bg-slate-50 transition">
                            <svg class="w-4 h-4 text-[#0B1F3A]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                            </svg>
                            <span>Perbarui Estimasi Kedatangan (Update Estimated Arrival (ETA)) &mdash; Operator / Admin</span>
                        </summary>
                        <form action="{{ route('shipments.update-eta', $shipment) }}" method="POST" class="mt-3 p-4 bg-slate-50 rounded-lg border border-slate-200 space-y-3">
                            @csrf
                            @method('PATCH')
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label for="current_eta" class="block text-[11px] font-semibold text-slate-700 mb-1">
                                        Estimasi Kedatangan Baru (ETA) <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="datetime-local" name="current_eta" id="current_eta" required
                                           value="{{ old('current_eta', $shipment->current_eta ? $shipment->current_eta->format('Y-m-d\TH:i') : '') }}"
                                           class="w-full text-xs rounded-lg border border-slate-300 py-1.5 px-3 bg-white font-mono focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27]">
                                    @error('current_eta')
                                        <p class="text-rose-600 text-[11px] mt-1">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div>
                                    <label for="reason" class="block text-[11px] font-semibold text-slate-700 mb-1">
                                        Adjustment Reason / Remarks
                                    </label>
                                    <input type="text" name="reason" id="reason" maxlength="500"
                                           placeholder="e.g. Severe sea weather, flight connection delay..."
                                           value="{{ old('reason') }}"
                                           class="w-full text-xs rounded-lg border border-slate-300 py-1.5 px-3 bg-white focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27]">
                                    @error('reason')
                                        <p class="text-rose-600 text-[11px] mt-1">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                            <div class="flex items-center justify-between pt-1">
                                <span class="text-[11px] text-slate-400">Delay metrics and severity will be automatically recalculated and logged.</span>
                                <button type="submit"
                                        class="inline-flex items-center px-3.5 py-1.5 rounded-lg bg-[#0B1F3A] hover:bg-[#122B4D] text-white text-xs font-semibold shadow-xs transition">
                                    Recalculate &amp; Save ETA
                                </button>
                            </div>
                        </form>
                    </details>
                </div>
            @endcan
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- PANEL TAB 2: PETA RUTE & CUACA LOGISTIK TERPADU -->
    <!-- ========================================================================= -->
    <div id="pane-map" class="tab-pane space-y-6 hidden">
        <!-- Kartu Visualisasi Peta Pengiriman -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 sm:p-6 space-y-4">
            <!-- Header Peta & Ringkasan Metadata -->
            <div class="flex flex-col md:flex-row md:items-center justify-between pb-3 border-b border-slate-100 gap-3">
                <div class="flex items-center space-x-2.5">
                    <div class="p-2.5 rounded-xl bg-[#0B1F3A] text-[#C59B27] shadow-sm">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
                        </svg>
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-sm font-bold text-slate-900">Peta Rute &amp; Transit Pengiriman (Shipment Route &amp; Transit Map)</h2>
                            <span class="text-[10px] font-semibold uppercase tracking-wider px-2 py-0.5 rounded bg-[#122B4D]/10 text-[#0B1F3A] border border-[#122B4D]/20">
                                OpenStreetMap &bull; Esri Satellite @if(!empty($mapData['has_carto_key']))&bull; CARTO @endif
                            </span>
                        </div>
                        <p class="text-xs text-slate-500">Visualisasi pelacakan geografis multi-layer interaktif dan titik singgah fasilitas logistik.</p>
                    </div>
                </div>

                <!-- Lencana Ringkasan Rute Cepat -->
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <div class="px-2.5 py-1 rounded bg-slate-50 border border-slate-200 font-mono text-[11px] text-slate-700">
                        <span class="text-slate-400">Tracking:</span> <strong class="text-[#0B1F3A]">{{ $shipment->tracking_number }}</strong>
                    </div>
                    <div class="px-2.5 py-1 rounded bg-slate-50 border border-slate-200 text-[11px] text-slate-700">
                        <span class="text-slate-400">Origin:</span> <strong class="text-slate-800">{{ $shipment->originLocation->city }}</strong>
                        &rarr;
                        <span class="text-slate-400">Dest:</span> <strong class="text-slate-800">{{ $shipment->destinationLocation->city }}</strong>
                    </div>
                    <div class="px-2.5 py-1 rounded bg-slate-50 border border-slate-200 text-[11px] text-slate-700">
                        <span class="text-slate-400">Status:</span>
                        <span class="font-semibold text-slate-800">{{ $shipment->current_status->label() }}</span>
                    </div>
                </div>
            </div>

            <!-- Banner Lokasi Terakhir Diketahui -->
            <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between text-xs gap-2">
                <div class="flex items-center space-x-2">
                    <span class="flex h-2.5 w-2.5 relative">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#C59B27] opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-[#C59B27]"></span>
                    </span>
                    <span class="text-slate-500 font-medium">Lokasi Terakhir Diketahui:</span>
                    @if($mapData['latest_location'])
                        <strong class="text-slate-900 font-semibold">
                            {{ $mapData['latest_location']['location_name'] }}
                        </strong>
                        <span class="text-[11px] text-slate-400 font-mono">
                            ({{ number_format($mapData['latest_location']['latitude'], 4) }}, {{ number_format($mapData['latest_location']['longitude'], 4) }})
                        </span>
                        @if($mapData['latest_location']['is_origin_fallback'])
                            <span class="text-[10px] bg-amber-100 text-amber-800 px-1.5 py-0.5 rounded border border-amber-200">Fasilitas Asal (Menunggu Titik Pantau)</span>
                        @endif
                    @else
                        <span class="text-slate-400 italic">No coordinates reported yet</span>
                    @endif
                </div>
                @if($mapData['latest_location'] && $mapData['latest_location']['event_timestamp'])
                    <span class="text-[11px] text-slate-500 font-mono">
                        Reported: {{ $mapData['latest_location']['event_timestamp'] }}
                    </span>
                @endif
            </div>

            @if(!$mapData['has_map_data'])
                <!-- Tampilan Kosong jika koordinat lokasi tidak tersedia (Dibutuhkan untuk Pengujian) -->
                <div class="p-8 text-center bg-slate-50 rounded-xl border border-dashed border-slate-300 space-y-3">
                    <div class="mx-auto w-12 h-12 rounded-full bg-slate-100 flex items-center justify-center text-slate-400">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-sm font-semibold text-slate-800">Tidak Ada Koordinat Lokasi yang Tersedia (No Location Coordinates Available)</h3>
                        <p class="text-xs text-slate-500 max-w-md mx-auto mt-1">
                            Belum ada data koordinat lokasi geografis yang valid untuk origin, tujuan, maupun tracking event pada shipment ini. Peta akan otomatis muncul setelah koordinat checkpoint tercatat.
                        </p>
                    </div>
                </div>
            @else
                <!-- Kontainer Peta Interaktif Leaflet dengan Lapisan Overlay -->
                <div class="relative rounded-xl overflow-hidden border border-slate-300 shadow-md">
                    <!-- Tombol Pengalih Lapisan Peta / Layer Switcher (Kanan Atas) -->
                    <div class="absolute top-3 right-3 z-[1000] flex items-center bg-[#0B1F3A]/90 p-1 rounded-xl shadow-lg border border-white/20 backdrop-blur-md">
                        <button type="button" id="btn-layer-map" onclick="window.switchTileLayer('map')"
                                class="px-3 py-1.5 rounded-lg text-xs font-bold transition flex items-center space-x-1.5 bg-[#C59B27] text-[#0B1F3A] shadow-xs">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
                            </svg>
                            <span>Peta (Map)</span>
                        </button>
                        <button type="button" id="btn-layer-satellite" onclick="window.switchTileLayer('satellite')"
                                class="px-3 py-1.5 rounded-lg text-xs font-semibold transition flex items-center space-x-1.5 text-slate-200 hover:text-white">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>Satelit (Satellite)</span>
                        </button>
                    </div>

                    <!-- Lapisan Peringatan Kesalahan Pemuatan Tile Peta -->
                    <div id="map-tile-warning" class="hidden absolute top-14 right-3 z-[1000] bg-amber-50/95 border border-amber-200 text-amber-800 text-[11px] px-3 py-1.5 rounded-md shadow-md flex items-center space-x-1.5 backdrop-blur-sm">
                        <svg class="w-4 h-4 text-amber-600 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                        </svg>
                        <span>Ubin peta OpenStreetMap lambat atau jaringan offline. Marker tetap terplot.</span>
                    </div>

                    <!-- Elemen Peta Div (ID shipment-map dipertahankan untuk kebutuhan pengujian) -->
                    <div id="shipment-map" class="h-[440px] sm:h-[480px] md:h-[540px] w-full bg-[#081628] z-10" style="background-color: #081628 !important;"></div>

                    <!-- Overlay Legenda Peta Melayang (Kiri Bawah) -->
                    <div class="absolute bottom-4 left-4 z-[1000] bg-[#0B1F3A]/90 backdrop-blur-md border border-white/15 rounded-xl p-3 text-white shadow-xl max-w-xs hidden sm:block">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-[#C59B27] mb-2 flex items-center justify-between">
                            <span>Legenda Peta (Map Legend)</span>
                            <span class="text-[9px] text-slate-400 font-normal">CargoTrace Geo</span>
                        </div>
                        <div class="grid grid-cols-2 gap-x-3 gap-y-1.5 text-[11px]">
                            <div class="flex items-center space-x-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 border border-white shadow-xs"></span>
                                <span class="text-slate-200">Hub Asal (Origin)</span>
                            </div>
                            <div class="flex items-center space-x-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-sky-500 border border-white shadow-xs"></span>
                                <span class="text-slate-200">Titik Pantau (Checkpoint)</span>
                            </div>
                            <div class="flex items-center space-x-2">
                                <span class="w-3 h-3 rounded-full bg-[#C59B27] ring-2 ring-amber-300 border border-[#0B1F3A] animate-pulse"></span>
                                <span class="font-bold text-amber-300">Posisi Saat Ini</span>
                            </div>
                            <div class="flex items-center space-x-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-purple-500 border border-white shadow-xs"></span>
                                <span class="text-slate-200">Tujuan (Destination)</span>
                            </div>
                            <div class="flex items-center space-x-2 col-span-2 pt-1 border-t border-white/10">
                                <span class="w-5 h-0.5 border-t-2 border-dashed border-sky-400"></span>
                                <span class="text-slate-300">Rute Transit Pelayaran</span>
                            </div>
                        </div>
                    </div>

                    <!-- Kartu Pratinjau Fasilitas Aktif Melayang (Kanan Bawah) -->
                    @if($mapData['latest_location'])
                        <div id="floating-facility-card"
                             class="absolute bottom-4 right-4 z-[1000] bg-[#0B1F3A]/90 backdrop-blur-md border border-white/15 rounded-xl p-3 text-white shadow-xl max-w-xs hidden md:flex items-center space-x-3 cursor-pointer hover:border-[#C59B27] transition"
                             onclick="window.centerOnLatestLocation()" title="Pusatkan peta ke lokasi ini">
                            <div class="w-10 h-10 rounded-lg bg-[#C59B27]/20 border border-[#C59B27]/40 flex items-center justify-center text-[#C59B27] flex-shrink-0">
                                @if(str_contains(strtolower($mapData['latest_location']['facility_type'] ?? ''), 'seaport') || str_contains(strtolower($mapData['latest_location']['location_name']), 'port'))
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                                    </svg>
                                @elseif(str_contains(strtolower($mapData['latest_location']['facility_type'] ?? ''), 'air'))
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                                    </svg>
                                @else
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                @endif
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between">
                                    <span class="text-[9px] font-bold uppercase tracking-wider text-[#C59B27]">Fasilitas Aktif</span>
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-ping"></span>
                                </div>
                                <p class="text-xs font-bold text-white truncate">{{ $mapData['latest_location']['location_name'] }}</p>
                                <p class="text-[10px] text-slate-300 font-mono">{{ number_format($mapData['latest_location']['latitude'], 4) }}, {{ number_format($mapData['latest_location']['longitude'], 4) }}</p>
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Baris 4 Kartu Metrik KPI di Bawah Peta -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 pt-2">
                    <!-- Kartu 1: Rute & Estimasi Jarak Tempuh -->
                    <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-200 flex items-center space-x-3">
                        <div class="w-9 h-9 rounded-lg bg-[#0B1F3A]/10 text-[#0B1F3A] flex items-center justify-center flex-shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <span class="text-[10px] font-bold uppercase text-slate-400 tracking-wider block">Rute</span>
                            <p class="text-xs font-bold text-slate-900 truncate">
                                {{ $shipment->originLocation->city }} &rarr; {{ $shipment->destinationLocation->city }}
                            </p>
                            <span class="text-[11px] text-slate-500 font-mono">
                                {{ $mapData['estimated_distance_km'] ? '~' . number_format($mapData['estimated_distance_km']) . ' km' : 'Transit Lane' }}
                            </span>
                        </div>
                    </div>

                    <!-- Kartu 2: Total Berat Muatan Kargo -->
                    <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-200 flex items-center space-x-3">
                        <div class="w-9 h-9 rounded-lg bg-amber-500/10 text-amber-700 flex items-center justify-center flex-shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <span class="text-[10px] font-bold uppercase text-slate-400 tracking-wider block">Total Berat</span>
                            <p class="text-xs font-bold text-slate-900 font-mono">
                                {{ number_format($shipment->total_weight, 1) }} kg
                            </p>
                            <span class="text-[11px] text-slate-500 truncate block">
                                {{ $shipment->cargo_category }} ({{ $totalItemsCount }} items)
                            </span>
                        </div>
                    </div>

                    <!-- Kartu 3: Status Ketepatan Jadwal -->
                    <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-200 flex items-center space-x-3">
                        <div class="w-9 h-9 rounded-lg {{ $shipment->is_delayed ? 'bg-rose-500/10 text-rose-700' : 'bg-emerald-500/10 text-emerald-700' }} flex items-center justify-center flex-shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <span class="text-[10px] font-bold uppercase text-slate-400 tracking-wider block">Status Keterlambatan</span>
                            <p class="text-xs font-bold {{ $shipment->is_delayed ? 'text-rose-700' : 'text-emerald-700' }}">
                                {{ $shipment->is_delayed ? 'Delayed (+' . $shipment->delay_hours . 'h)' : 'On Schedule' }}
                            </p>
                            <span class="text-[11px] text-slate-500 truncate block">
                                {{ $shipment->is_delayed ? $shipment->delay_severity->label() : 'Optimal Transit' }}
                            </span>
                        </div>
                    </div>

                    <!-- Kartu 4: Kondisi Cuaca di Lokasi / Tujuan -->
                    <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-200 flex items-center space-x-3">
                        <div class="w-9 h-9 rounded-lg bg-sky-500/10 text-sky-700 flex items-center justify-center flex-shrink-0 text-base">
                            {{ $weather['icon'] ?? '🌤️' }}
                        </div>
                        <div class="min-w-0">
                            <span class="text-[10px] font-bold uppercase text-slate-400 tracking-wider block">Kondisi Cuaca</span>
                            @if($weather['is_available'])
                                <p class="text-xs font-bold text-slate-900 truncate">
                                    {{ number_format($weather['temperature'], 0) }}°C &bull; {{ $weather['condition'] }}
                                </p>
                                <span class="text-[11px] text-slate-500 truncate block font-mono">
                                    Wind: {{ number_format($weather['wind_speed'], 1) }} km/h
                                </span>
                            @else
                                <p class="text-xs font-medium text-slate-600">Kondisi Standar</p>
                                <span class="text-[11px] text-slate-400">Atmosfer normal</span>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Legenda Bawah & Catatan Titik Dilewati (Memenuhi kebutuhan pengujian) -->
                <div class="space-y-2 pt-1 text-xs">
                    <!-- Legenda Standar (Cadangan untuk perangkat seluler & aksesibilitas) -->
                    <div class="flex flex-wrap items-center justify-between gap-3 bg-slate-50 p-2.5 rounded-lg border border-slate-200 text-[11px] text-slate-700">
                        <div class="font-semibold text-slate-900 flex items-center space-x-1">
                            <span>Legenda Peta:</span>
                        </div>
                        <div class="flex flex-wrap items-center gap-4">
                            <div class="flex items-center space-x-1.5">
                                <span class="w-3 h-3 rounded-full bg-emerald-600 border border-emerald-800 inline-block"></span>
                                <span>Hub Asal (Origin)</span>
                            </div>
                            <div class="flex items-center space-x-1.5">
                                <span class="w-3 h-3 rounded-full bg-blue-500 border border-blue-700 inline-block"></span>
                                <span>Tracking Titik Pantau (Checkpoint)</span>
                            </div>
                            <div class="flex items-center space-x-1.5">
                                <span class="w-3.5 h-3.5 rounded-full bg-[#0B1F3A] ring-2 ring-[#C59B27] border border-white inline-block"></span>
                                <span class="font-semibold text-[#0B1F3A]">Latest / Current Location</span>
                            </div>
                            <div class="flex items-center space-x-1.5">
                                <span class="w-3 h-3 rounded-full bg-purple-600 border border-purple-800 inline-block"></span>
                                <span>Hub Tujuan (Destination)</span>
                            </div>
                            <div class="flex items-center space-x-1.5">
                                <span class="w-5 h-0.5 bg-[#0B1F3A] inline-block"></span>
                                <span>Tracking Polyline</span>
                            </div>
                        </div>
                    </div>

                    <!-- Catatan Kaki & Pemberitahuan Titik Dilewati (Diuji ketat dalam pengujian otomatis) -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between text-[11px] text-slate-500 gap-1 pt-1">
                        <p>
                            <span class="font-medium text-slate-700">Catatan:</span>
                            Garis pada peta merupakan visualisasi urutan titik tracking event dari database, bukan rute transportasi aktual.
                        </p>
                        @if($mapData['skipped_events_count'] > 0)
                            <div class="text-amber-700 bg-amber-50 px-2 py-0.5 rounded border border-amber-200 font-medium inline-flex items-center space-x-1 whitespace-nowrap">
                                <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                                </svg>
                                <span>{{ $mapData['skipped_events_count'] }} tracking event tanpa koordinat valid dilewati dari peta.</span>
                            </div>
                        @endif
                    </div>
                </div>
            @endif
        </div>

        <!-- Konteks Cuaca Terkini (Integrasi Open-Meteo) -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-3 border-b border-slate-100 gap-2">
                <div class="flex items-center space-x-2.5">
                    <div class="p-2 rounded-lg bg-sky-100 text-sky-700">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 00-9.78 2.096A4.001 4.001 0 003 15z" />
                        </svg>
                    </div>
                    <div>
                        <div class="flex items-center space-x-2">
                            <h2 class="text-sm font-bold text-slate-900">Cuaca Lokasi Terkini (Current Location Weather)</h2>
                            <span class="text-[10px] font-semibold uppercase tracking-wider px-2 py-0.5 rounded bg-sky-50 text-sky-700 border border-sky-200">
                                Open-Meteo API
                            </span>
                        </div>
                        <p class="text-xs text-slate-500">Live meteorological atmospheric context at the shipment's latest reported coordinates.</p>
                    </div>
                </div>

                <div class="text-xs text-slate-500">
                    Location: <strong class="text-slate-800">{{ $weather['location_name'] ?? ($mapData['latest_location']['location_name'] ?? 'Transit Hub') }}</strong>
                </div>
            </div>

            @if($weather['is_available'])
                <!-- Grid Parameter Cuaca -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                    <!-- Kondisi Cuaca -->
                    <div class="p-3 rounded-lg bg-slate-50 border border-slate-200/80 flex items-center space-x-3">
                        <span class="text-2xl">{{ $weather['icon'] ?? '🌤️' }}</span>
                        <div>
                            <span class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider block">Kondisi Atmosfer</span>
                            <span class="text-sm font-bold text-slate-800 mt-0.5 block">{{ $weather['condition'] }}</span>
                            <span class="text-[11px] text-slate-500">WMO Code: {{ $weather['weather_code'] }}</span>
                        </div>
                    </div>

                    <!-- Suhu Udara -->
                    <div class="p-3 rounded-lg bg-slate-50 border border-slate-200/80">
                        <span class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider block">Suhu Permukaan</span>
                        <span class="text-sm font-bold text-slate-900 font-mono mt-0.5 block">
                            {{ number_format($weather['temperature'], 1) }} {{ $weather['temperature_unit'] }}
                        </span>
                        <span class="text-[11px] text-slate-500">2-meter ambient reading</span>
                    </div>

                    <!-- Kecepatan Angin -->
                    <div class="p-3 rounded-lg bg-slate-50 border border-slate-200/80">
                        <span class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider block">Kecepatan Angin</span>
                        <span class="text-sm font-bold text-slate-900 font-mono mt-0.5 block">
                            {{ number_format($weather['wind_speed'], 1) }} {{ $weather['wind_speed_unit'] }}
                        </span>
                        <span class="text-[11px] text-slate-500">10-meter altitude velocity</span>
                    </div>
                </div>

                <!-- Peringatan Potensi Cuaca Ekstrem / Buruk -->
                @if($weather['is_adverse'])
                    <div class="p-3.5 rounded-lg bg-amber-50 border border-amber-200 text-amber-900 text-xs flex items-start space-x-2.5">
                        <svg class="w-5 h-5 text-amber-600 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                        </svg>
                        <div>
                            <span class="font-bold text-amber-800 uppercase text-[10px] tracking-wide block">Adverse Transit Weather Advisory</span>
                            <p class="mt-0.5">{{ $weather['adverse_warning'] }}</p>
                        </div>
                    </div>
                @endif
            @else
                <!-- Kotak Informasi Cadangan jika data cuaca tidak tersedia -->
                <div class="p-4 rounded-lg bg-slate-50 border border-slate-200 text-xs text-slate-600 flex items-start space-x-2.5">
                    <svg class="w-5 h-5 text-slate-400 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <div class="space-y-1">
                        <p class="font-semibold text-slate-800">Informasi Cuaca Transit Tidak Tersedia</p>
                        <p class="text-[11px] text-slate-500">{{ $weather['message'] ?? 'Layanan cuaca sedang tidak dapat dihubungi atau koordinat checkpoint belum tersedia.' }}</p>
                    </div>
                </div>
            @endif

            <!-- Catatan Penjelas Kaki & Atribusi Layanan Terbuka -->
            <div class="pt-2 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between text-[11px] text-slate-400 gap-1">
                <p>
                    <span class="font-medium text-slate-500">Catatan:</span> Informasi cuaca hanya sebagai konteks informasi operasional, bukan penentu otomatis keterlambatan kiriman.
                </p>
                <p class="text-slate-500 font-medium">
                    Weather data by <a href="https://open-meteo.com/" target="_blank" rel="noopener" class="underline hover:text-slate-700">Open-Meteo.com</a> (CC BY 4.0)
                </p>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- PANEL TAB 3: KRONOLOGI PELACAKAN & TITIK PANTAU (MILESTONES) -->
    <!-- ========================================================================= -->
    <div id="pane-tracking" class="tab-pane space-y-6 hidden">
        <!-- Kronologi Pelacakan & Titik Pantau Lintas Kota -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-4 border-b border-slate-100 gap-2">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Garis Waktu Pelacakan Multi-Kota (Multi-City Tracking Timeline)</h2>
                    <p class="text-xs text-slate-500">Rantai pengawasan kronologis, moda transportasi ekspedisi, dan milestone titik pantau.</p>
                </div>
                <div class="text-xs text-slate-500">
                    Total Titik Pantau: <span class="font-bold text-slate-800 font-mono">{{ $shipment->trackingEvents->count() }}</span>
                </div>
            </div>

            <!-- Garis Waktu Vertikal (Kronologis berurutan waktu) -->
            <div class="relative pl-7 space-y-6 before:absolute before:left-3 before:top-3 before:bottom-3 before:w-0.5 before:bg-slate-200">
                @php
                    $sortedEvents = $shipment->trackingEvents->sortBy([
                        ['event_timestamp', 'asc'],
                        ['id', 'asc']
                    ]);
                    $eventsTotal = $sortedEvents->count();
                @endphp

                @forelse($sortedEvents as $index => $event)
                    @php
                        $isLastEvent = $index === $eventsTotal - 1;

                        $dotColor = match($event->status->value) {
                            'DELIVERED' => 'bg-emerald-600 ring-4 ring-emerald-100',
                            'IN_TRANSIT' => 'bg-blue-600 ring-4 ring-blue-100',
                            'PICKED_UP' => 'bg-amber-500 ring-4 ring-amber-100',
                            'BOOKED' => 'bg-blue-600 ring-4 ring-blue-100',
                            default => 'bg-slate-500 ring-4 ring-slate-100',
                        };

                        $badgeClasses = match($event->status->value) {
                            'DELIVERED' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                            'IN_TRANSIT' => 'bg-blue-50 text-blue-700 border-blue-200',
                            'PICKED_UP' => 'bg-amber-50 text-amber-700 border-amber-200',
                            'BOOKED' => 'bg-blue-50 text-blue-700 border-blue-200',
                            default => 'bg-slate-50 text-slate-700 border-slate-200',
                        };

                        // Detect logistics icon
                        $locLower = strtolower($event->location_name ?? '');
                    @endphp

                    <div class="relative group">
                        <!-- Titik Indikator Simpul Node Garis Waktu -->
                        <div class="absolute -left-7 top-1.5 w-6 h-6 rounded-full {{ $dotColor }} -translate-x-1/2 flex items-center justify-center text-white text-[11px] shadow-sm">
                            @if($event->status->value === 'DELIVERED')
                                <span>✓</span>
                            @elseif(str_contains($locLower, 'port') || str_contains($locLower, 'tanjung') || str_contains($locLower, 'strait') || str_contains($locLower, 'sea'))
                                <span>⚓</span>
                            @elseif(str_contains($locLower, 'air') || str_contains($locLower, 'changi'))
                                <span>✈️</span>
                            @else
                                <span>📦</span>
                            @endif
                        </div>

                        <div class="bg-slate-50/70 hover:bg-slate-50 rounded-lg p-4 border border-slate-200/80 transition space-y-2 {{ $isLastEvent ? 'ring-1 ring-[#C59B27]/40 bg-amber-50/20' : '' }}">
                            <!-- Header Peristiwa Pelacakan -->
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center space-x-2">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold border {{ $badgeClasses }}">
                                        {{ $event->status->label() }}
                                    </span>
                                    <span class="text-sm font-semibold text-slate-900">{{ $event->location_name }}</span>
                                    @if($isLastEvent)
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-[#0B1F3A] text-amber-300">Latest</span>
                                    @endif
                                    @if($event->latitude && $event->longitude)
                                        <span class="text-[11px] font-mono text-slate-400 bg-white px-1.5 py-0.5 rounded border border-slate-200">
                                            {{ number_format($event->latitude, 4) }}, {{ number_format($event->longitude, 4) }}
                                        </span>
                                    @endif
                                </div>

                                <div class="text-xs text-slate-500 flex items-center space-x-2">
                                    <span class="font-mono text-slate-700 font-medium">
                                        {{ $event->event_timestamp ? $event->event_timestamp->format('Y-m-d H:i') : '-' }}
                                    </span>
                                    @if($event->creator)
                                        <span class="text-slate-400">&bull;</span>
                                        <span class="text-[11px] text-slate-500">by {{ $event->creator->name }}</span>
                                    @endif
                                </div>
                            </div>

                            <!-- Catatan / Deskripsi Peristiwa Pelacakan -->
                            <p class="text-xs text-slate-700 leading-relaxed">{{ $event->description }}</p>

                            <!-- Khusus Admin: Koreksi / Edit Catatan Pelacakan -->
                            @can('manageTrackingEvent', \App\Models\Shipment::class)
                                <div class="pt-2 border-t border-slate-200/60 flex items-center justify-end">
                                    <details class="group/edit text-xs">
                                        <summary class="cursor-pointer text-[#0B1F3A] hover:text-[#C59B27] font-semibold select-none flex items-center space-x-1">
                                            <span>Ubah Catatan (Admin)</span>
                                        </summary>
                                        <form action="{{ route('tracking-events.update', $event) }}" method="POST" class="mt-2.5 space-y-2 max-w-lg">
                                            @csrf
                                            @method('PATCH')
                                            <textarea name="description" rows="2" maxlength="500" required
                                                      class="w-full text-xs rounded-lg border border-slate-300 p-2 focus:ring-1 focus:ring-[#C59B27] focus:border-[#C59B27]">{{ $event->description }}</textarea>
                                            <div class="flex items-center justify-end space-x-2">
                                                <button type="submit" class="px-2.5 py-1 text-xs bg-[#0B1F3A] text-white rounded font-medium hover:bg-[#122B4D] transition">Perbarui Catatan</button>
                                            </div>
                                        </form>
                                    </details>
                                </div>
                            @endcan
                        </div>
                    </div>
                @empty
                    <div class="text-center py-10 px-4 bg-slate-50/60 rounded-xl border border-dashed border-slate-200 space-y-3">
                        <div class="mx-auto w-12 h-12 rounded-full bg-[#0B1F3A]/5 border border-[#0B1F3A]/15 flex items-center justify-center text-[#0B1F3A]">
                            <svg class="w-6 h-6 text-[#0B1F3A]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div>
                            <h4 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Milestone Belum Dicatat</h4>
                            <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">
                                No tracking milestones recorded yet for this consignment.
                            </p>
                        </div>
                    </div>
                @endforelse
            </div>

            <!-- Formulir Penambahan Titik Pantau (Khusus Admin & Operator, saat belum DELIVERED) -->
            @can('addTrackingEvent', $shipment)
                @php
                    $allowedTransitions = $shipment->current_status->allowedTransitions();
                    $allLocations = $locations ?? \App\Models\Location::orderBy('city')->get();
                @endphp

                @if(count($allowedTransitions) > 0)
                    <div class="mt-8 pt-6 border-t border-slate-200">
                        <div class="bg-slate-50 rounded-xl p-5 border border-slate-200 space-y-4">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                                <div>
                                    <h3 class="text-sm font-bold text-slate-900 flex items-center space-x-2">
                                        <span class="w-2 h-2 rounded-full bg-[#C59B27]"></span>
                                        <span>Catat Titik Pantau Baru (Record New Tracking Checkpoint)</span>
                                    </h3>
                                    <p class="text-xs text-slate-500 mt-0.5">
                                        Current Status: <strong class="text-slate-800">{{ $shipment->current_status->label() }}</strong>.
                                        Advance this consignment along its transit route.
                                    </p>
                                </div>
                                <span class="text-[11px] font-semibold text-[#0B1F3A] bg-[#122B4D]/10 px-2.5 py-1 rounded-md border border-[#122B4D]/20">
                                    Operator / Admin Terminal
                                </span>
                            </div>

                            <form action="{{ route('tracking-events.store', $shipment) }}" method="POST" class="space-y-4">
                                @csrf

                                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                                    <!-- Pilihan Perubahan Status (Difilter ketat sesuai alur yang diperbolehkan) -->
                                    <div>
                                        <label for="status" class="block text-xs font-semibold text-slate-700 mb-1">
                                            Status Berikutnya <span class="text-rose-500">*</span>
                                        </label>
                                        <select name="status" id="status" required
                                                class="w-full text-xs rounded-lg border border-slate-300 py-2 px-3 bg-white focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27] @error('status') border-rose-400 @enderror">
                                            @foreach($allowedTransitions as $nextStatus)
                                                <option value="{{ $nextStatus->value }}" {{ old('status') === $nextStatus->value ? 'selected' : '' }}>
                                                    {{ $nextStatus->label() }}
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('status')
                                            <p class="text-rose-600 text-[11px] mt-1">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <!-- Pilihan Lokasi Titik Pantau (Checkpoint) -->
                                    <div>
                                        <label for="location_id" class="block text-xs font-semibold text-slate-700 mb-1">
                                            Hub / Lokasi Titik Pantau <span class="text-rose-500">*</span>
                                        </label>
                                        <select name="location_id" id="location_id" required
                                                class="w-full text-xs rounded-lg border border-slate-300 py-2 px-3 bg-white focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27] @error('location_id') border-rose-400 @enderror">
                                            <option value="">-- Pilih Titik Pantau Transit --</option>
                                            @foreach($allLocations as $loc)
                                                <option value="{{ $loc->id }}" {{ old('location_id') == $loc->id ? 'selected' : '' }}>
                                                    {{ $loc->city }}, {{ $loc->country }} &mdash; {{ $loc->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('location_id')
                                            <p class="text-rose-600 text-[11px] mt-1">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <!-- Waktu Kejadian Titik Pantau -->
                                    <div>
                                        <label for="event_timestamp" class="block text-xs font-semibold text-slate-700 mb-1">
                                            Tanggal &amp; Waktu Titik Pantau <span class="text-rose-500">*</span>
                                        </label>
                                        <input type="datetime-local" name="event_timestamp" id="event_timestamp" required
                                               value="{{ old('event_timestamp', now()->format('Y-m-d\TH:i')) }}"
                                               class="w-full text-xs rounded-lg border border-slate-300 py-2 px-3 bg-white focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27] font-mono @error('event_timestamp') border-rose-400 @enderror">
                                        @error('event_timestamp')
                                            <p class="text-rose-600 text-[11px] mt-1">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <!-- Penyesuaian Estimasi Tiba (ETA Opsional) -->
                                    <div>
                                        <label for="new_eta" class="block text-xs font-semibold text-slate-700 mb-1">
                                            Penyesuaian ETA &mdash; <span class="text-slate-400 font-normal">Opsional</span>
                                        </label>
                                        <input type="datetime-local" name="new_eta" id="new_eta"
                                               value="{{ old('new_eta') }}"
                                               placeholder="Leave empty for auto buffer"
                                               class="w-full text-xs rounded-lg border border-slate-300 py-2 px-3 bg-white focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27] font-mono @error('new_eta') border-rose-400 @enderror">
                                        @error('new_eta')
                                            <p class="text-rose-600 text-[11px] mt-1">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>

                                <!-- Catatan / Deskripsi Operasional -->
                                <div>
                                    <label for="description" class="block text-xs font-semibold text-slate-700 mb-1">
                                        Operational Remarks / Activity Log <span class="text-rose-500">*</span>
                                    </label>
                                    <textarea name="description" id="description" rows="3" maxlength="500" required
                                              placeholder="e.g. Flight QR840 departed on schedule. Cargo container transferred to customs bonded warehouse."
                                              class="w-full text-xs rounded-lg border border-slate-300 p-2.5 bg-white focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27] @error('description') border-rose-400 @enderror">{{ old('description') }}</textarea>
                                    <div class="flex justify-between items-center mt-1 text-[11px] text-slate-400">
                                        <span>Maximum 500 characters. Chronological ordering strictly enforced.</span>
                                    </div>
                                    @error('description')
                                        <p class="text-rose-600 text-[11px] mt-1">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="flex justify-end pt-2">
                                    <button type="submit"
                                            class="inline-flex items-center px-4 py-2 rounded-lg bg-[#0B1F3A] hover:bg-[#122B4D] text-white text-xs font-semibold shadow-xs transition">
                                        Record Tracking Checkpoint
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                @endif
            @else
                @if($shipment->current_status->value === 'DELIVERED')
                    <div class="mt-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-center space-x-2.5">
                        <svg class="w-4 h-4 text-emerald-600 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                        </svg>
                        <span><strong>Consignment Delivered (Pengiriman Selesai):</strong> Seluruh checkpoint perjalanan kargo telah lengkap dan consignment berstatus Delivered. The final delivery milestone has been reached and the tracking lifecycle is completed.</span>
                    </div>
                @endif
            @endcan
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- PANEL TAB 4: DAFTAR BARANG KARGO -->
    <!-- ========================================================================= -->
    <div id="pane-items" class="tab-pane space-y-6 hidden">
        <!-- Tabel Daftar Barang Kargo -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <h2 class="text-sm font-bold text-slate-900">Daftar Barang Kargo Konsinyasi</h2>
                <span class="text-xs text-slate-500">
                    Category: <strong class="text-slate-800">{{ $shipment->cargo_category }}</strong> &bull;
                    Total Cargo Weight: <strong class="text-slate-900 font-mono">{{ number_format($shipment->total_weight, 2) }} kg</strong>
                </span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                            <th class="py-2.5 px-6">Deskripsi Barang</th>
                            <th class="py-2.5 px-6">Kategori</th>
                            <th class="py-2.5 px-6 text-right">Jumlah</th>
                            <th class="py-2.5 px-6 text-right">Berat Satuan (kg)</th>
                            <th class="py-2.5 px-6 text-right">Subtotal (kg)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @forelse($shipment->items as $item)
                            <tr>
                                <td class="py-3 px-6 font-medium text-slate-900">{{ $item->item_name }}</td>
                                <td class="py-3 px-6 text-slate-500">{{ $item->cargo_category }}</td>
                                <td class="py-3 px-6 text-right font-mono">{{ number_format($item->quantity) }}</td>
                                <td class="py-3 px-6 text-right font-mono">{{ number_format($item->weight, 2) }} kg</td>
                                <td class="py-3 px-6 text-right font-mono font-bold text-slate-800">
                                    {{ number_format($item->quantity * $item->weight, 2) }} kg
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 text-center bg-slate-50/50">
                                    <div class="space-y-2">
                                        <div class="mx-auto w-10 h-10 rounded-full bg-slate-100 flex items-center justify-center text-slate-400">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                                            </svg>
                                        </div>
                                        <p class="text-xs text-slate-500 font-medium">No item breakdown available.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr class="bg-slate-50 font-bold text-xs text-slate-900 border-t border-slate-200">
                            <td colspan="4" class="py-3 px-6 text-right">Total Berat Konsinyasi:</td>
                            <td class="py-3 px-6 text-right font-mono text-[#0B1F3A]">{{ number_format($shipment->total_weight, 2) }} kg</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- PANEL TAB 5: KENDALA & INSIDEN KARGO -->
    <!-- ========================================================================= -->
    <div id="pane-exceptions" class="tab-pane space-y-6 hidden">
        <!-- Bagian Kendala & Insiden Kargo -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-4 border-b border-slate-100 gap-2">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Catatan Insiden &amp; Kendala Kargo (Cargo Exceptions &amp; Incident Records)</h2>
                    <p class="text-xs text-slate-500">Gangguan operasional, penahanan bea cukai, dan pelacakan siklus penanganan masalah.</p>
                </div>
                <div class="flex items-center space-x-2">
                    @if($activeExceptionsCount > 0)
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-100 text-rose-800 border border-rose-300">
                            <span class="w-1.5 h-1.5 rounded-full bg-rose-600 mr-1.5 animate-pulse"></span>
                            {{ $activeExceptionsCount }} Insiden Aktif
                        </span>
                    @else
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            Seluruh Kendala Telah Selesai / Aman
                        </span>
                    @endif
                </div>
            </div>

            <!-- Daftar Kendala Kargo -->
            <div class="space-y-3">
                @forelse($shipment->exceptions as $exception)
                    @php
                        $statusColor = match($exception->status->value) {
                            'OPEN' => 'bg-rose-100 text-rose-800 border-rose-300',
                            'INVESTIGATING' => 'bg-amber-100 text-amber-800 border-amber-300',
                            'RESOLVED' => 'bg-emerald-100 text-emerald-800 border-emerald-300',
                            default => 'bg-slate-100 text-slate-800 border-slate-300',
                        };

                        $sevColor = match($exception->severity->value) {
                            'HIGH' => 'bg-rose-50 text-rose-700 border-rose-200',
                            'MEDIUM' => 'bg-orange-50 text-orange-700 border-orange-200',
                            'LOW' => 'bg-amber-50 text-amber-700 border-amber-200',
                            default => 'bg-slate-50 text-slate-700 border-slate-200',
                        };
                    @endphp

                    <div class="bg-slate-50/70 hover:bg-slate-50 rounded-lg p-4 border border-slate-200/80 transition space-y-2.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center space-x-2">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold border {{ $statusColor }}">
                                    {{ $exception->status->label() }}
                                </span>
                                <span class="text-sm font-bold text-slate-900">
                                    {{ $exception->exception_type->label() }}
                                </span>
                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold border {{ $sevColor }}">
                                    Severity: {{ $exception->severity->label() }}
                                </span>
                            </div>

                            <div class="flex items-center space-x-3 text-xs">
                                <span class="text-slate-400 font-mono">
                                    {{ $exception->created_at ? $exception->created_at->format('Y-m-d H:i') : '' }}
                                </span>
                                <a href="{{ route('exceptions.show', $exception) }}"
                                   class="inline-flex items-center text-xs font-semibold text-[#0B1F3A] hover:text-[#C59B27] transition">
                                    Lihat Berkas &rarr;
                                </a>
                            </div>
                        </div>

                        <!-- Deskripsi Kendala & Catatan Penanganan -->
                        <div class="text-xs text-slate-700 whitespace-pre-line leading-relaxed bg-white p-3 rounded border border-slate-200/60 font-sans">
                            {{ $exception->description }}
                        </div>

                        <!-- Metadata Pelapor & Penangan Insiden -->
                        <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500 pt-1 border-t border-slate-100">
                            <div>
                                Dicatat oleh: <strong class="text-slate-700">{{ $exception->creator?->name ?? 'System' }}</strong>
                            </div>
                            @if($exception->resolved_at)
                                <div class="text-emerald-700 font-medium">
                                    Diselesaikan pada {{ $exception->resolved_at->format('Y-m-d H:i') }} by {{ $exception->resolver?->name ?? 'Operator' }}
                                </div>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="text-center py-10 px-4 bg-emerald-50/40 rounded-xl border border-dashed border-emerald-200/80 space-y-3">
                        <div class="mx-auto w-12 h-12 rounded-full bg-emerald-100/80 border border-emerald-200 flex items-center justify-center text-emerald-700">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                            </svg>
                        </div>
                        <div>
                            <h4 class="text-xs font-bold text-emerald-900 uppercase tracking-wider">Status Perjalanan Aman</h4>
                            <p class="text-xs text-slate-600 mt-1 max-w-sm mx-auto">
                                No cargo exceptions or operational incidents recorded for this consignment.
                            </p>
                        </div>
                    </div>
                @endforelse
            </div>

            <!-- Formulir Pencatatan Kendala Baru (Khusus Admin & Operator) -->
            @can('create', \App\Models\ShipmentException::class)
                <div class="pt-4 border-t border-slate-200">
                    <details class="text-xs group" {{ $errors->has('exception_type') || $errors->has('severity') || $errors->has('description') ? 'open' : '' }}>
                        <summary class="cursor-pointer text-[#0B1F3A] hover:text-[#C59B27] font-semibold select-none inline-flex items-center space-x-1.5 p-1.5 rounded hover:bg-slate-50 transition">
                            <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                            <span>Laporkan Kendala Kargo (Log Cargo Exception) &mdash; Operator / Admin</span>
                        </summary>

                        <form action="{{ route('shipments.exceptions.store', $shipment) }}" method="POST"
                              class="mt-3 p-4 bg-rose-50/40 rounded-xl border border-rose-200/80 space-y-4">
                            @csrf

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <!-- Jenis Kendala -->
                                <div>
                                    <label for="exception_type" class="block text-xs font-semibold text-slate-700 mb-1">
                                        Jenis Insiden / Kendala <span class="text-rose-500">*</span>
                                    </label>
                                    <select name="exception_type" id="exception_type" required
                                            class="w-full text-xs rounded-lg border border-slate-300 py-2 px-3 bg-white focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27]">
                                        @foreach(\App\Enums\ExceptionType::cases() as $type)
                                            <option value="{{ $type->value }}" {{ old('exception_type') === $type->value ? 'selected' : '' }}>
                                                {{ $type->label() }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('exception_type')
                                        <p class="text-rose-600 text-[11px] mt-1">{{ $message }}</p>
                                    @enderror
                                </div>

                                <!-- Tingkat Keparahan -->
                                <div>
                                    <label for="severity" class="block text-xs font-semibold text-slate-700 mb-1">
                                        Tingkat Keparahan <span class="text-rose-500">*</span>
                                    </label>
                                    <select name="severity" id="severity" required
                                            class="w-full text-xs rounded-lg border border-slate-300 py-2 px-3 bg-white focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27]">
                                        @foreach(\App\Enums\DelaySeverity::cases() as $sev)
                                            <option value="{{ $sev->value }}" {{ old('severity') === $sev->value ? 'selected' : '' }}>
                                                {{ $sev->label() }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('severity')
                                        <p class="text-rose-600 text-[11px] mt-1">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>

                            <!-- Deskripsi Kendala -->
                            <div>
                                <label for="exception_description" class="block text-xs font-semibold text-slate-700 mb-1">
                                    Deskripsi Insiden &amp; Temuan Awal <span class="text-rose-500">*</span>
                                </label>
                                <textarea name="description" id="exception_description" rows="3" maxlength="1000" required
                                          placeholder="Provide detailed incident observations, inspection findings, customs hold reasons, or damage assessments..."
                                          class="w-full text-xs rounded-lg border border-slate-300 p-2.5 bg-white focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27]">{{ old('description') }}</textarea>
                                <p class="text-[11px] text-slate-400 mt-1">Logged initially in OPEN status. Does not alter baseline ETA automatically.</p>
                                @error('description')
                                    <p class="text-rose-600 text-[11px] mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="flex justify-end pt-1">
                                <button type="submit"
                                        class="inline-flex items-center px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold shadow-xs transition">Catat Insiden Kargo (Log Cargo Exception)</button>
                            </div>
                        </form>
                    </details>
                </div>
            @endcan
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Pengendali pergantian tab dengan sinkronisasi URL hash & render ulang peta Leaflet
    window.switchShipmentTab = function (tabKey) {
        const validTabs = ['overview', 'map', 'tracking', 'items', 'exceptions'];
        if (!validTabs.includes(tabKey)) {
            tabKey = 'overview';
        }

        // Tampilkan panel tab yang aktif
        document.querySelectorAll('.tab-pane').forEach(function (pane) {
            pane.classList.add('hidden');
        });
        const activePane = document.getElementById('pane-' + tabKey);
        if (activePane) {
            activePane.classList.remove('hidden');
        }

        // Perbarui gaya tampilan tombol tab yang aktif
        document.querySelectorAll('.tab-btn').forEach(function (btn) {
            btn.classList.remove('bg-[#0B1F3A]', 'text-white', 'shadow-xs');
            btn.classList.add('text-slate-600', 'hover:text-slate-900', 'hover:bg-slate-100');
            const svg = btn.querySelector('svg');
            if (svg) {
                svg.classList.remove('text-[#C59B27]');
                svg.classList.add('text-slate-400');
            }
        });

        const activeBtn = document.getElementById('tab-' + tabKey);
        if (activeBtn) {
            activeBtn.classList.remove('text-slate-600', 'hover:text-slate-900', 'hover:bg-slate-100');
            activeBtn.classList.add('bg-[#0B1F3A]', 'text-white', 'shadow-xs');
            const svg = activeBtn.querySelector('svg');
            if (svg) {
                svg.classList.remove('text-slate-400');
                svg.classList.add('text-[#C59B27]');
            }
        }

        // Picu penyesuaian ukuran peta Leaflet saat tab Peta ditampilkan
        if (tabKey === 'map' && window.leafletMapInstance) {
            setTimeout(function () {
                window.leafletMapInstance.invalidateSize();
            }, 50);
            setTimeout(function () {
                window.leafletMapInstance.invalidateSize();
                if (window.leafletBoundsInstance) {
                    window.leafletMapInstance.fitBounds(window.leafletBoundsInstance, { padding: [45, 45], maxZoom: 13 });
                }
            }, 250);
        }

        // Perbarui hash URL tanpa menggulir layar
        if (window.history && window.history.replaceState) {
            window.history.replaceState(null, null, '#' + tabKey);
        }
    };

    document.addEventListener('DOMContentLoaded', function () {
        // Beralih ke tab secara otomatis berdasarkan URL hash atau kesalahan validasi
        let initialTab = 'overview';
        const hash = window.location.hash.replace('#', '');
        if (['overview', 'map', 'tracking', 'items', 'exceptions'].includes(hash)) {
            initialTab = hash;
        }

        @if($errors->has('status') || $errors->has('location_id') || $errors->has('event_timestamp'))
            initialTab = 'tracking';
        @elseif($errors->has('exception_type') || $errors->has('severity') || $errors->has('description'))
            initialTab = 'exceptions';
        @elseif($errors->has('current_eta') || $errors->has('reason'))
            initialTab = 'overview';
        @endif

        if (initialTab !== 'overview') {
            window.switchShipmentTab(initialTab);
        }

        window.addEventListener('hashchange', function () {
            const h = window.location.hash.replace('#', '');
            if (['overview', 'map', 'tracking', 'items', 'exceptions'].includes(h)) {
                window.switchShipmentTab(h);
            }
        });
    });
</script>

@if($mapData['has_map_data'])
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const mapContainer = document.getElementById('shipment-map');
            if (!mapContainer) return;

            const mapData = @json($mapData);

            function escapeHtml(text) {
                if (text === null || text === undefined) return '';
                const map = {
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#039;'
                };
                return String(text).replace(/[&<>"']/g, function(m) { return map[m]; });
            }

            // Pembuat elemen HTML popup informasi penanda peta
            function createPopupHtml(roleTitle, locationName, facilityType, status, timestamp, coords, description) {
                let badgeColor = '#0B1F3A';
                if (status === 'DELIVERED') badgeColor = '#059669';
                else if (status === 'IN_TRANSIT') badgeColor = '#0284c7';
                else if (status === 'PICKED_UP') badgeColor = '#d97706';
                else if (status === 'BOOKED') badgeColor = '#4f46e5';

                let dotColor = 'bg-amber-400';
                if (roleTitle.includes('Origin')) dotColor = 'bg-emerald-400';
                else if (roleTitle.includes('Dest')) dotColor = 'bg-purple-400';
                else if (roleTitle.includes('Check')) dotColor = 'bg-sky-400';

                return `
                    <div class="text-xs font-sans overflow-hidden" style="min-width: 230px; max-width: 290px;">
                        <div class="bg-[#0B1F3A] text-white px-3.5 py-2.5 border-b-2 border-[#C59B27] flex items-center justify-between gap-2">
                            <div class="flex items-center space-x-2">
                                <span class="w-2 h-2 rounded-full ${dotColor}"></span>
                                <span class="font-bold text-[10px] uppercase tracking-wider text-amber-300">${escapeHtml(roleTitle)}</span>
                            </div>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold text-white shadow-xs" style="background-color: ${badgeColor};">
                                ${escapeHtml(status)}
                            </span>
                        </div>
                        <div class="p-3.5 space-y-2 bg-white text-slate-700">
                            <div>
                                <p class="font-extrabold text-slate-900 text-sm leading-snug">${escapeHtml(locationName)}</p>
                                ${facilityType ? `<p class="text-[11px] font-semibold text-slate-500 mt-0.5">${escapeHtml(facilityType)}</p>` : ''}
                            </div>
                            <div class="pt-1 border-t border-slate-100 space-y-1 text-[11px]">
                                ${timestamp ? `<p class="text-slate-600 font-mono"><span class="text-slate-400">Timestamp:</span> ${escapeHtml(timestamp)}</p>` : ''}
                                ${coords ? `<p class="text-slate-400 font-mono text-[10px]"><span class="text-slate-400">GPS:</span> ${escapeHtml(coords)}</p>` : ''}
                            </div>
                            ${description ? `<p class="text-xs text-slate-600 bg-slate-50 p-2 rounded-lg border border-slate-100 leading-relaxed italic">${escapeHtml(description)}</p>` : ''}
                        </div>
                    </div>
                `;
            }

            // Fungsi pembuat ikon penanda pin peta kustom
            function createPinIcon(config) {
                // konfigurasi: { color, borderColor, tagText, tagBg, tagTextCol, iconSvg, hasPulse }
                let pulseHtml = config.hasPulse ? `<div class="ct-pin-halo"></div>` : '';
                let tagHtml = config.tagText ? `
                    <div class="ct-pin-tag ${config.tagBg} ${config.tagTextCol} border ${config.tagBorder}">
                        ${config.tagText}
                    </div>` : '';

                let html = `
                    <div class="ct-map-pin">
                        ${tagHtml}
                        <div class="relative">
                            ${pulseHtml}
                            <div class="ct-pin-bubble" style="background-color: ${config.color}; border-color: ${config.borderColor};">
                                ${config.iconSvg}
                            </div>
                        </div>
                        <div class="ct-pin-stem"></div>
                    </div>
                `;

                return L.divIcon({
                    html: html,
                    className: 'ct-pin-custom-icon',
                    iconSize: [36, 44],
                    iconAnchor: [18, 44],
                    popupAnchor: [0, -44]
                });
            }

            // Ikon visual SVG untuk pin peta
            const icons = {
                origin: `<svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>`,
                checkpoint: `<svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="12" r="5" fill="currentColor"/></svg>`,
                destination: `<svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M3 21v-4m0 0V5a2 2 0 012-2h6.5l1 1H21l-3 6 3 6h-8.5l-1-1H5a2 2 0 00-2 2zm9-13.5V9"/></svg>`,
                ship: `<svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>`,
                plane: `<svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>`,
                truck: `<svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"/></svg>`
            };

            // Inisialisasi peta Leaflet
            const map = L.map('shipment-map', {
                zoomControl: true,
                attributionControl: true,
                minZoom: 3,
                maxZoom: 20
            });
            window.leafletMapInstance = map;

            // Konfigurasi lapisan multi-tile peta
            // 1. OpenStreetMap (Peta dasar default tanpa ketergantungan API key)
            const osmStandardLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                subdomains: ['a', 'b', 'c'],
                maxNativeZoom: 19,
                maxZoom: 20,
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors'
            });

            // 2. Citra Satelit Esri World Imagery (dengan fitur overzoom & filter tile kosong)
            const esriSatelliteLayer = L.tileLayer('https://{s}.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
                subdomains: ['server', 'services'],
                maxNativeZoom: 18,
                maxZoom: 20,
                crossOrigin: 'anonymous',
                errorTileUrl: 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=',
                attribution: 'Tiles &copy; Esri &mdash; Source: Esri, i-cubed, USDA, USGS, AEX, GeoEye, Getmapping, Aerogrid, IGN, IGP, UPR-EGP, and GIS User Community'
            });

            // Abaikan tile kosong Esri 2521-byte di perairan laut dalam yang tidak memiliki foto satelit
            esriSatelliteLayer.on('tileload', function(e) {
                const tile = e.tile;
                if (!tile || !tile.naturalWidth) return;
                try {
                    const canvas = document.createElement('canvas');
                    canvas.width = 2;
                    canvas.height = 2;
                    const ctx = canvas.getContext('2d');
                    ctx.drawImage(tile, 128, 128, 1, 1, 0, 0, 1, 1);
                    ctx.drawImage(tile, 10, 10, 1, 1, 1, 0, 1, 1);
                    const p1 = ctx.getImageData(0, 0, 1, 1).data;
                    const p2 = ctx.getImageData(1, 0, 1, 1).data;
                    // Tile placeholder kosong Esri berwarna abu-abu muda polos (R:237 G:237 B:237)
                    if (p1[0] >= 234 && p1[0] <= 240 && p1[1] >= 234 && p1[1] <= 240 && p1[2] >= 234 && p1[2] <= 240 &&
                        p2[0] >= 200 && p2[0] <= 240 && p2[1] >= 200 && p2[1] <= 240 && p2[2] >= 200 && p2[2] <= 240) {
                        tile.style.opacity = '0';
                    }
                } catch (err) {
                    // Fallback penanganan jika akses cross-origin atau pembacaan canvas terhalang
                }
            });

            // 3. CARTO Voyager opsional (Hanya diaktifkan jika CARTO_BASEMAP_KEY diatur di .env)
            let cartoVoyagerLayer = null;
            if (mapData.has_carto_key && mapData.carto_key) {
                cartoVoyagerLayer = L.tileLayer('https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png?api_key=' + encodeURIComponent(mapData.carto_key), {
                    subdomains: 'abcd',
                    maxNativeZoom: 19,
                    maxZoom: 20,
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors &copy; <a href="https://carto.com/attributions" target="_blank" rel="noopener">CARTO</a>'
                });
            }

            // Peta dasar utama: OpenStreetMap (atau CARTO Voyager jika key disediakan)
            const activeMapLayer = cartoVoyagerLayer ? cartoVoyagerLayer : osmStandardLayer;
            activeMapLayer.addTo(map);
            let activeLayerKey = 'map';

            // Penanganan kesalahan pemuatan tile peta
            const tileFailures = { map: 0, satellite: 0 };
            function setupTileErrorHandler(layer, key) {
                if (!layer) return;
                layer.on('tileerror', function() {
                    tileFailures[key] = (tileFailures[key] || 0) + 1;
                    if (!navigator.onLine || tileFailures[key] > 8) {
                        const warning = document.getElementById('map-tile-warning');
                        if (warning) {
                            warning.classList.remove('hidden');
                        }
                    }
                });
            }
            setupTileErrorHandler(osmStandardLayer, 'map');
            setupTileErrorHandler(esriSatelliteLayer, 'satellite');
            if (cartoVoyagerLayer) {
                setupTileErrorHandler(cartoVoyagerLayer, 'map');
            }

            // Pengendali pergantian layer peta (Peta Jalan vs Citra Satelit)
            window.switchTileLayer = function(layerKey) {
                const btnMap = document.getElementById('btn-layer-map');
                const btnSat = document.getElementById('btn-layer-satellite');

                if (layerKey === 'satellite') {
                    if (cartoVoyagerLayer && map.hasLayer(cartoVoyagerLayer)) {
                        map.removeLayer(cartoVoyagerLayer);
                    }
                    if (map.hasLayer(osmStandardLayer)) {
                        map.removeLayer(osmStandardLayer);
                    }
                    if (!map.hasLayer(esriSatelliteLayer)) {
                        esriSatelliteLayer.addTo(map);
                    }
                    activeLayerKey = 'satellite';

                    if (btnMap && btnSat) {
                        btnMap.className = 'px-3 py-1.5 rounded-lg text-xs font-semibold transition flex items-center space-x-1.5 text-slate-200 hover:text-white';
                        btnSat.className = 'px-3 py-1.5 rounded-lg text-xs font-bold transition flex items-center space-x-1.5 bg-[#C59B27] text-[#0B1F3A] shadow-xs';
                    }
                } else {
                    if (map.hasLayer(esriSatelliteLayer)) {
                        map.removeLayer(esriSatelliteLayer);
                    }
                    const targetLayer = cartoVoyagerLayer ? cartoVoyagerLayer : osmStandardLayer;
                    if (!map.hasLayer(targetLayer)) {
                        targetLayer.addTo(map);
                    }
                    activeLayerKey = 'map';

                    if (btnMap && btnSat) {
                        btnMap.className = 'px-3 py-1.5 rounded-lg text-xs font-bold transition flex items-center space-x-1.5 bg-[#C59B27] text-[#0B1F3A] shadow-xs';
                        btnSat.className = 'px-3 py-1.5 rounded-lg text-xs font-semibold transition flex items-center space-x-1.5 text-slate-200 hover:text-white';
                    }
                }
            };

            const boundsGroup = [];
            let latestMarkerInstance = null;

            // 1. Penanda Lokasi Asal Pengiriman
            let originMarker = null;
            if (mapData.origin && mapData.origin.is_valid) {
                const originLatLng = [mapData.origin.latitude, mapData.origin.longitude];
                boundsGroup.push(originLatLng);

                const originIcon = createPinIcon({
                    color: '#059669',
                    borderColor: '#ffffff',
                    tagText: `${mapData.origin.city || 'Origin'} (Hub)`,
                    tagBg: 'bg-emerald-950/90 text-emerald-300',
                    tagBorder: 'border-emerald-500/40',
                    iconSvg: icons.origin,
                    hasPulse: false
                });

                originMarker = L.marker(originLatLng, { icon: originIcon }).addTo(map);
                originMarker.bindPopup(createPopupHtml(
                    'Origin Hub',
                    mapData.origin.city ? `${mapData.origin.city} (${mapData.origin.name})` : mapData.origin.name,
                    mapData.origin.facility_type || 'Consignment Dispatch Terminal',
                    'ORIGIN',
                    '',
                    `${Number(mapData.origin.latitude).toFixed(4)}, ${Number(mapData.origin.longitude).toFixed(4)}`,
                    `Consignment dispatch origin facility in ${mapData.origin.country || 'Region'}.`
                ));
            }

            // 2. Penanda Lokasi Tujuan Pengiriman
            let destMarker = null;
            if (mapData.destination && mapData.destination.is_valid) {
                const destLatLng = [mapData.destination.latitude, mapData.destination.longitude];
                boundsGroup.push(destLatLng);

                const destIcon = createPinIcon({
                    color: '#9333ea',
                    borderColor: '#ffffff',
                    tagText: `${mapData.destination.city || 'Destination'} (Final)`,
                    tagBg: 'bg-purple-950/90 text-purple-300',
                    tagBorder: 'border-purple-500/40',
                    iconSvg: icons.destination,
                    hasPulse: false
                });

                destMarker = L.marker(destLatLng, { icon: destIcon }).addTo(map);
                destMarker.bindPopup(createPopupHtml(
                    'Destination Hub',
                    mapData.destination.city ? `${mapData.destination.city} (${mapData.destination.name})` : mapData.destination.name,
                    mapData.destination.facility_type || 'Consignment Final Delivery Gateway',
                    'DESTINATION',
                    '',
                    `${Number(mapData.destination.latitude).toFixed(4)}, ${Number(mapData.destination.longitude).toFixed(4)}`,
                    `Consignment final delivery destination facility in ${mapData.destination.country || 'Region'}.`
                ));
            }

            // 3. Penanda Titik Pantau & Garis Rute Pengiriman (Polyline)
            const eventLatLngs = [];
            const eventsCount = mapData.events.length;

            mapData.events.forEach((event, index) => {
                const latLng = [event.latitude, event.longitude];
                boundsGroup.push(latLng);
                eventLatLngs.push(latLng);

                const isLatest = index === eventsCount - 1;

                if (isLatest) {
                    // Posisi Saat Ini: Emas & Biru Tua dengan Efek Radar Berkedip
                    let activeIcon = icons.ship;
                    if (event.facility_icon === 'plane') activeIcon = icons.plane;
                    else if (event.facility_icon === 'truck') activeIcon = icons.truck;

                    const currentIcon = createPinIcon({
                        color: '#C59B27',
                        borderColor: '#0B1F3A',
                        tagText: `${event.location_name} (Current)`,
                        tagBg: 'bg-[#0B1F3A]/95 text-amber-300',
                        tagBorder: 'border-[#C59B27]/70',
                        iconSvg: activeIcon,
                        hasPulse: true
                    });

                    latestMarkerInstance = L.marker(latLng, { icon: currentIcon, zIndexOffset: 1000 }).addTo(map);

                    latestMarkerInstance.bindPopup(createPopupHtml(
                        'Latest Location',
                        event.location_name,
                        event.facility_type || 'Active Transit Waypoint',
                        event.status.label || event.status.value,
                        event.event_timestamp,
                        `${Number(event.latitude).toFixed(4)}, ${Number(event.longitude).toFixed(4)}`,
                        event.description
                    )).openPopup();
                } else {
                    // Titik Pantau: Pin Berwarna Biru Langit
                    const checkpointIcon = createPinIcon({
                        color: '#0284c7',
                        borderColor: '#ffffff',
                        tagText: `Checkpoint #${index + 1}`,
                        tagBg: 'bg-sky-950/90 text-sky-300',
                        tagBorder: 'border-sky-500/40',
                        iconSvg: icons.checkpoint,
                        hasPulse: false
                    });

                    const chkMarker = L.marker(latLng, { icon: checkpointIcon }).addTo(map);
                    chkMarker.bindPopup(createPopupHtml(
                        `Checkpoint #${index + 1}`,
                        event.location_name,
                        event.facility_type || 'Transit Waypoint Facility',
                        event.status.label || event.status.value,
                        event.event_timestamp,
                        `${Number(event.latitude).toFixed(4)}, ${Number(event.longitude).toFixed(4)}`,
                        event.description
                    ));
                }
            });

            if (eventsCount === 0 && originMarker) {
                originMarker.openPopup();
            }

            // Garis Rute Perjalanan (Garis Putus-Putus dengan Bayangan Halus)
            const polylinePoints = (mapData.transit_route_coordinates && mapData.transit_route_coordinates.length >= 2)
                ? mapData.transit_route_coordinates
                : eventLatLngs;

            if (polylinePoints.length >= 2) {
                // Garis bayangan efek pendar rute
                L.polyline(polylinePoints, {
                    color: '#38bdf8',
                    weight: 8,
                    opacity: 0.25,
                    lineJoin: 'round'
                }).addTo(map);

                // Garis rute utama bergaris putus-putus kontras tinggi
                L.polyline(polylinePoints, {
                    color: '#0284c7',
                    weight: 3.5,
                    opacity: 0.95,
                    dashArray: '8, 8',
                    lineJoin: 'round'
                }).addTo(map);
            }

            // Sesuaikan batas pandang peta (fitBounds) agar semua titik terlihat
            if (boundsGroup.length > 1) {
                const bounds = L.latLngBounds(boundsGroup);
                window.leafletBoundsInstance = bounds;
                map.fitBounds(bounds, {
                    padding: [45, 45],
                    maxZoom: 13
                });
            } else if (boundsGroup.length === 1) {
                map.setView(boundsGroup[0], 11);
            } else {
                map.setView([0, 0], 2);
            }

            // Fungsi pembantu penentuan titik tengah peta global
            window.centerOnLatestLocation = function() {
                if (latestMarkerInstance) {
                    map.flyTo(latestMarkerInstance.getLatLng(), 11, { duration: 1.2 });
                    latestMarkerInstance.openPopup();
                } else if (originMarker) {
                    map.flyTo(originMarker.getLatLng(), 11, { duration: 1.2 });
                    originMarker.openPopup();
                }
            };

            setTimeout(function () {
                map.invalidateSize();
            }, 300);
        });
    </script>
@endif
@endpush
