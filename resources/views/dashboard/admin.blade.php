@extends('layouts.app')

@section('title', 'Dasbor Administrator')

@section('content')
<div class="space-y-6">
    <!-- Banner Header Dasbor -->
    <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-3">
                <h1 class="text-2xl font-bold text-slate-900">Konsol Kendali Administrator</h1>
                <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-purple-100 text-purple-700 border border-purple-200">
                    Kendali Penuh Sistem
                </span>
            </div>
            <p class="text-sm text-slate-500 mt-1">Ringkasan platform, metrik database, dan statistik antar-ekspedisi kargo global secara terpusat.</p>
        </div>
        <div class="flex items-center space-x-3">
            <a href="{{ route('shipments.create') }}"
               class="inline-flex items-center px-4 py-2.5 rounded-lg bg-[#0B1F3A] hover:bg-[#122B4D] active:bg-[#08172C] text-white text-xs font-semibold shadow-xs border border-[#1E3A5F] transition">
                <svg class="w-4 h-4 mr-1.5 text-[#C59B27]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                + Buat Pengiriman Baru
            </a>
            <div class="text-xs text-slate-500 bg-slate-50 border border-slate-200 rounded-lg p-2.5">
                <span class="font-semibold text-slate-700 block">Administrator Terhubung:</span>
                <span>{{ Auth::user()->name }}</span>
            </div>
        </div>
    </div>

    <!-- Grid Statistik Sistem dengan Tautan Pintas -->
    <div class="grid grid-cols-2 md:grid-cols-6 gap-4">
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
                <span class="ml-2 text-xs text-slate-400 group-hover:text-[#C59B27] transition">kargo &rarr;</span>
            </div>
        </a>

        <!-- Total Mitra Ekspedisi -->
        <a href="{{ route('admin.carriers.index') }}" class="bg-white p-5 rounded-xl border border-slate-200/90 shadow-2xs hover:shadow-md hover:border-[#C59B27]/50 transition-all duration-200 block group">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Mitra Ekspedisi</span>
                <div class="w-8 h-8 rounded-lg bg-blue-50 border border-blue-200 flex items-center justify-center text-blue-700">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"/>
                    </svg>
                </div>
            </div>
            <div class="mt-3 flex items-baseline">
                <span class="text-3xl font-extrabold text-[#0B1F3A]">{{ $stats['total_carriers'] }}</span>
                <span class="ml-2 text-xs text-slate-400 group-hover:text-[#C59B27] transition">kelola &rarr;</span>
            </div>
        </a>

        <!-- Total Lokasi & Hub -->
        <a href="{{ route('admin.locations.index') }}" class="bg-white p-5 rounded-xl border border-slate-200/90 shadow-2xs hover:shadow-md hover:border-[#C59B27]/50 transition-all duration-200 block group">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Hub &amp; Pelabuhan</span>
                <div class="w-8 h-8 rounded-lg bg-purple-50 border border-purple-200 flex items-center justify-center text-purple-700">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                </div>
            </div>
            <div class="mt-3 flex items-baseline">
                <span class="text-3xl font-extrabold text-[#0B1F3A]">{{ $stats['total_locations'] }}</span>
                <span class="ml-2 text-xs text-slate-400 group-hover:text-[#C59B27] transition">kelola &rarr;</span>
            </div>
        </a>

        <!-- Kargo Mengalami Keterlambatan -->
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

        <!-- Total Pengguna Terdaftar -->
        <a href="{{ route('admin.users.index') }}" class="bg-white p-5 rounded-xl border border-slate-200/90 shadow-2xs hover:shadow-md hover:border-[#C59B27]/50 transition-all duration-200 block group">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Pengguna Terdaftar</span>
                <div class="w-8 h-8 rounded-lg bg-emerald-50 border border-emerald-200 flex items-center justify-center text-emerald-700">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                    </svg>
                </div>
            </div>
            <div class="mt-3 flex items-baseline">
                <span class="text-3xl font-extrabold text-emerald-600">{{ $stats['total_users'] }}</span>
                <span class="ml-2 text-xs text-slate-400 group-hover:text-[#C59B27] transition">kelola &rarr;</span>
            </div>
        </a>

        <!-- Kendala Kargo Terbuka (Open Exceptions) -->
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
                <span class="ml-2 text-xs text-slate-400 group-hover:text-rose-600 transition">insiden &rarr;</span>
            </div>
        </a>
    </div>

    <!-- Analisis Grafik Visual (Chart.js) -->
    <div class="space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-bold text-slate-900">Visualisasi & Analisis Grafik Kargo</h2>
                <p class="text-xs text-slate-500">Grafik interaktif real-time berdasarkan data aktual database sistem.</p>
            </div>
            <span class="text-xs font-semibold px-2.5 py-1 rounded bg-slate-100 text-[#0B1F3A] border border-slate-200 self-start sm:self-auto font-mono">
                Data Dinamis Aktual
            </span>
        </div>

        @if($stats['total_shipments'] > 0)
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Grafik 1: Distribusi Status Pengiriman -->
                <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm flex flex-col">
                    <div class="pb-3 border-b border-slate-100 flex items-center justify-between mb-2">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700">Status Siklus Kargo</h3>
                        <span class="text-[10px] text-slate-400 font-mono">Doughnut</span>
                    </div>
                    <div class="relative flex-1 flex items-center justify-center" style="height: 240px;">
                        <canvas id="statusChartCanvas"></canvas>
                    </div>
                    <p class="text-[11px] text-slate-400 text-center mt-3">Proporsi kargo di setiap tahapan status lifecycle.</p>
                </div>

                <!-- Grafik 2: Aktivitas Pengiriman Berdasarkan Waktu -->
                <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm flex flex-col">
                    <div class="pb-3 border-b border-slate-100 flex items-center justify-between mb-2">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700">Aktivitas Berdasarkan Waktu</h3>
                        <span class="text-[10px] text-slate-400 font-mono">Bar / Trend</span>
                    </div>
                    <div class="relative flex-1 flex items-center justify-center" style="height: 240px;">
                        <canvas id="activityChartCanvas"></canvas>
                    </div>
                    <p class="text-[11px] text-slate-400 text-center mt-3">Tren volume pengiriman kargo per periode waktu.</p>
                </div>

                <!-- Grafik 3: Ringkasan Operasional Logistik -->
                <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm flex flex-col">
                    <div class="pb-3 border-b border-slate-100 flex items-center justify-between mb-2">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700">Ringkasan Operasional</h3>
                        <span class="text-[10px] text-slate-400 font-mono">Summary</span>
                    </div>
                    <div class="relative flex-1 flex items-center justify-center" style="height: 240px;">
                        <canvas id="operationalChartCanvas"></canvas>
                    </div>
                    <p class="text-[11px] text-slate-400 text-center mt-3">Perbandingan kargo Terkirim, Aktif, & Kendala.</p>
                </div>
            </div>
        @else
            <div class="bg-white p-8 rounded-xl border border-slate-200 shadow-sm text-center">
                <p class="text-sm text-slate-400">Belum ada data pengiriman di database untuk dianalisis grafiknya.</p>
            </div>
        @endif
    </div>

    <!-- Tabel Pengiriman Kargo Global Terbaru -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-base font-bold text-slate-900">Pengiriman Kargo Global Terbaru</h2>
            <a href="{{ route('shipments.index') }}" class="text-xs font-semibold text-[#0B1F3A] hover:text-[#C59B27] transition">
                Lihat Semua Pengiriman &rarr;
            </a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <th class="py-3 px-6">Nomor Resi (Tracking #)</th>
                        <th class="py-3 px-6">Pelanggan</th>
                        <th class="py-3 px-6">Ekspedisi</th>
                        <th class="py-3 px-6">Rute</th>
                        <th class="py-3 px-6">Status</th>
                        <th class="py-3 px-6">Status Jadwal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 text-slate-700">
                    @forelse($recentShipments as $shipment)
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
                                {{ $shipment->originLocation->city }} &rarr; {{ $shipment->destinationLocation->city }}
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
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-500">
                                Tidak ada data pengiriman yang ditemukan di database.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    @if($stats['total_shipments'] > 0)
        // 1. Grafik Donat Distribusi Status
        const statusCtx = document.getElementById('statusChartCanvas');
        if (statusCtx) {
            new Chart(statusCtx, {
                type: 'doughnut',
                data: {
                    labels: {!! json_encode($statusChart['labels']) !!},
                    datasets: [{
                        data: {!! json_encode($statusChart['data']) !!},
                        backgroundColor: {!! json_encode($statusChart['colors']) !!},
                        borderWidth: 2,
                        borderColor: '#ffffff',
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                boxWidth: 10,
                                font: { size: 10, family: 'Inter' }
                            }
                        }
                    },
                    cutout: '65%'
                }
            });
        }

        // 2. Grafik Batang Aktivitas Berdasarkan Waktu
        const activityCtx = document.getElementById('activityChartCanvas');
        if (activityCtx) {
            new Chart(activityCtx, {
                type: 'bar',
                data: {
                    labels: {!! json_encode($activityChart['labels']) !!},
                    datasets: [{
                        label: 'Pengiriman per Periode',
                        data: {!! json_encode($activityChart['data']) !!},
                        backgroundColor: '#6366f1',
                        borderRadius: 6,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { precision: 0, font: { size: 10 } }
                        },
                        x: {
                            ticks: { font: { size: 10 } }
                        }
                    }
                }
            });
        }

        // 3. Grafik Batang Ringkasan Operasional
        const operationalCtx = document.getElementById('operationalChartCanvas');
        if (operationalCtx) {
            new Chart(operationalCtx, {
                type: 'bar',
                data: {
                    labels: {!! json_encode($operationalChart['labels']) !!},
                    datasets: [{
                        label: 'Jumlah Kargo',
                        data: {!! json_encode($operationalChart['data']) !!},
                        backgroundColor: {!! json_encode($operationalChart['colors']) !!},
                        borderRadius: 6,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { precision: 0, font: { size: 10 } }
                        },
                        x: {
                            ticks: { font: { size: 9 } }
                        }
                    }
                }
            });
        }
    @endif
});
</script>
@endpush
