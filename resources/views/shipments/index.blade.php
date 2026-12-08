@extends('layouts.app')

@section('title', 'Direktori Pengiriman Kargo')

@section('content')
<div class="space-y-6">
    <!-- Header Halaman -->
    <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-3">
                <h1 class="text-2xl font-bold text-slate-900">
                    {{ Auth::user()->isCustomer() ? 'Pengiriman Kargo Saya' : 'Direktori Pengiriman Global' }}
                </h1>
                <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-[#0B1F3A]/10 text-[#0B1F3A] border border-[#0B1F3A]/20">
                    Tampilan {{ Auth::user()->role->label() }}
                </span>
            </div>
            <p class="text-sm text-slate-500 mt-1">
                {{ Auth::user()->isCustomer()
                    ? 'Menampilkan konsinyasi kargo yang terdaftar khusus pada akun pelanggan Anda.'
                    : 'Visibilitas pelacakan real-time untuk seluruh pengiriman kargo internasional aktif, transit, dan riwayat arsip.' }}
            </p>
        </div>

        @if(Auth::user()->isAdmin() || Auth::user()->isOperator())
            <div>
                <a href="{{ route('shipments.create') }}"
                   class="inline-flex items-center px-4 py-2.5 rounded-lg bg-[#0B1F3A] hover:bg-[#122B4D] active:bg-[#08172C] text-white text-sm font-semibold shadow-xs border border-[#1E3A5F] transition">
                    <svg class="w-4 h-4 mr-1.5 text-[#C59B27]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    + Buat Pengiriman Baru
                </a>
            </div>
        @endif
    </div>

    <!-- Toolbar Pencarian, Filter & Pengurutan -->
    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
        <form action="{{ route('shipments.index') }}" method="GET" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-3">
                <!-- Pencarian Berdasarkan Nomor Resi -->
                <div class="sm:col-span-2">
                    <label for="search" class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1">Cari No. Resi (Tracking #)</label>
                    <div class="relative">
                        <input type="text" id="search" name="search" value="{{ request('search') }}"
                               placeholder="Nomor resi pelacakan..."
                               class="w-full pl-9 pr-3 py-2 rounded-lg border border-slate-300 text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27]">
                        <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                </div>

                <!-- Filter Status Pengiriman -->
                <div>
                    <label for="status" class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1">Status</label>
                    <select id="status" name="status" class="w-full px-2.5 py-2 rounded-lg border border-slate-300 text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27] bg-white">
                        <option value="">Semua Status</option>
                        @foreach($statuses as $st)
                            <option value="{{ $st->value }}" {{ request('status') === $st->value ? 'selected' : '' }}>
                                {{ $st->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Filter Mitra Ekspedisi -->
                <div>
                    <label for="carrier_id" class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1">Ekspedisi (Carrier)</label>
                    <select id="carrier_id" name="carrier_id" class="w-full px-2.5 py-2 rounded-lg border border-slate-300 text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27] bg-white">
                        <option value="">Semua Ekspedisi</option>
                        @foreach($carriers as $c)
                            <option value="{{ $c->id }}" {{ request('carrier_id') == $c->id ? 'selected' : '' }}>
                                {{ $c->name }} ({{ $c->code }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Filter Kondisi Keterlambatan -->
                <div>
                    <label for="is_delayed" class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1">Kondisi Keterlambatan</label>
                    <select id="is_delayed" name="is_delayed" class="w-full px-2.5 py-2 rounded-lg border border-slate-300 text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27] bg-white">
                        <option value="">Semua Jadwal</option>
                        <option value="1" {{ request('is_delayed') === '1' ? 'selected' : '' }}>Hanya Terlambat</option>
                        <option value="0" {{ request('is_delayed') === '0' ? 'selected' : '' }}>Tepat Waktu (On Schedule)</option>
                    </select>
                </div>

                <!-- Pengurutan Data -->
                <div>
                    <label for="sort" class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1">Urutan</label>
                    <select id="sort" name="sort" class="w-full px-2.5 py-2 rounded-lg border border-slate-300 text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27] bg-white">
                        <option value="newest" {{ request('sort', 'newest') === 'newest' ? 'selected' : '' }}>Terbaru Terlebih Dahulu</option>
                        <option value="oldest" {{ request('sort') === 'oldest' ? 'selected' : '' }}>Terlama Terlebih Dahulu</option>
                    </select>
                </div>
            </div>

            <!-- Baris Filter Lokasi Asal & Tujuan Rute -->
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3 pt-2 border-t border-slate-100 items-end">
                <div>
                    <label for="origin_location_id" class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1">Hub Asal (Origin)</label>
                    <select id="origin_location_id" name="origin_location_id" class="w-full px-2.5 py-2 rounded-lg border border-slate-300 text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27] bg-white">
                        <option value="">Semua Asal</option>
                        @foreach($locations as $loc)
                            <option value="{{ $loc->id }}" {{ request('origin_location_id') == $loc->id ? 'selected' : '' }}>
                                {{ $loc->city }} ({{ $loc->country }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="destination_location_id" class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1">Hub Tujuan (Destination)</label>
                    <select id="destination_location_id" name="destination_location_id" class="w-full px-2.5 py-2 rounded-lg border border-slate-300 text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27] bg-white">
                        <option value="">Semua Tujuan</option>
                        @foreach($locations as $loc)
                            <option value="{{ $loc->id }}" {{ request('destination_location_id') == $loc->id ? 'selected' : '' }}>
                                {{ $loc->city }} ({{ $loc->country }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2 flex items-center space-x-2">
                    <button type="submit"
                            class="px-4 py-2 rounded-lg bg-[#0B1F3A] hover:bg-[#122B4D] text-white text-xs font-semibold shadow-xs border border-[#1E3A5F] transition">Terapkan Filter</button>
                    @if(request()->hasAny(['search', 'status', 'carrier_id', 'origin_location_id', 'destination_location_id', 'is_delayed', 'sort']))
                        <a href="{{ route('shipments.index') }}"
                           class="px-3 py-2 rounded-lg border border-slate-300 text-slate-600 hover:bg-slate-50 text-xs font-medium transition">Reset Filter</a>
                    @endif
                </div>
            </div>
        </form>
    </div>

    <!-- Tombol Cepat Filter Status (Pills) -->
    <div class="bg-white p-4 sm:p-5 rounded-xl border border-slate-200 shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 pb-3 border-b border-slate-100">
            <div class="flex items-center space-x-2">
                <span class="w-2 h-2 rounded-full bg-[#C59B27]"></span>
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700">Filter Cepat Status</h3>
                <span class="text-xs text-slate-400 hidden sm:inline">&bull; Klik untuk menyaring pengiriman berdasarkan status secara instan</span>
            </div>
            @if(request()->filled('status'))
                <div>
                    <a href="{{ route('shipments.index', request()->except(['status', 'page'])) }}"
                       class="inline-flex items-center text-xs font-semibold text-rose-600 hover:text-rose-700 transition space-x-1">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                        <span>Hapus Filter Status</span>
                    </a>
                </div>
            @endif
        </div>

        <div class="flex flex-wrap gap-2 pt-3 items-center">
            <!-- Semua Status -->
            @php
                $isAllActive = !request()->filled('status');
                $allUrl = route('shipments.index', request()->except(['status', 'page']));
                $totalCount = $totalShipmentsCount ?? $shipments->total();
            @endphp
            <a href="{{ $allUrl }}"
               title="Tampilkan seluruh pengiriman tanpa filter status"
               class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold transition duration-150 border {{ $isAllActive ? 'bg-[#0B1F3A] text-white border-[#0B1F3A] shadow-xs ring-2 ring-[#C59B27]/40' : 'bg-slate-50 text-slate-700 hover:bg-slate-100 hover:text-slate-900 border-slate-200' }}">
                <span class="w-2 h-2 rounded-full {{ $isAllActive ? 'bg-[#C59B27]' : 'bg-slate-400' }}"></span>
                <span>Semua Status</span>
                <span class="inline-flex items-center justify-center px-2 py-0.5 text-[11px] font-bold rounded-full {{ $isAllActive ? 'bg-[#122B4D] text-[#C59B27] border border-[#C59B27]/40' : 'bg-white text-slate-600 border border-slate-200' }}">
                    {{ $totalCount }}
                </span>
            </a>

            <!-- Tombol Filter Status Individual -->
            @foreach($statuses as $st)
                @php
                    $isActive = request('status') === $st->value;
                    $statusUrl = route('shipments.index', array_merge(request()->except('page'), ['status' => $st->value]));
                    $count = $statusCounts[$st->value] ?? 0;

                    $dotClass = match($st->value) {
                        'DELIVERED' => 'bg-emerald-500',
                        'IN_TRANSIT' => 'bg-blue-500',
                        'PICKED_UP' => 'bg-amber-500',
                        'BOOKED' => 'bg-indigo-500',
                        default => 'bg-slate-400',
                    };
                @endphp
                <a href="{{ $statusUrl }}"
                   title="Filter pengiriman dengan status {{ $st->label() }}"
                   class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold transition duration-150 border {{ $isActive ? 'bg-[#0B1F3A] text-white border-[#0B1F3A] shadow-xs ring-2 ring-[#C59B27]/40' : 'bg-slate-50 text-slate-700 hover:bg-slate-100 hover:text-slate-900 border-slate-200' }}">
                    <span class="w-2 h-2 rounded-full {{ $dotClass }} {{ $isActive ? 'ring-2 ring-white/50' : '' }}"></span>
                    <span>{{ $st->label() }}</span>
                    <span class="inline-flex items-center justify-center px-2 py-0.5 text-[11px] font-bold rounded-full {{ $isActive ? 'bg-[#122B4D] text-[#C59B27] border border-[#C59B27]/40' : 'bg-white text-slate-600 border border-slate-200' }}">
                        {{ $count }}
                    </span>
                </a>
            @endforeach
        </div>
    </div>

    <!-- Tabel Daftar Pengiriman Kargo -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-base font-bold text-slate-900">Daftar Pengiriman Kargo</h2>
            <span class="text-xs text-slate-500">Menampilkan {{ $shipments->firstItem() ?? 0 }}-{{ $shipments->lastItem() ?? 0 }} dari {{ $shipments->total() }} data</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <th class="py-3 px-6">No. Resi (Tracking #)</th>
                        @if(!Auth::user()->isCustomer())
                            <th class="py-3 px-6">Pelanggan</th>
                        @endif
                        <th class="py-3 px-6">Ekspedisi</th>
                        <th class="py-3 px-6">Rute Perjalanan</th>
                        <th class="py-3 px-6">Kategori Kargo</th>
                        <th class="py-3 px-6 text-right">Total Berat</th>
                        <th class="py-3 px-6">Status</th>
                        <th class="py-3 px-6">Jadwal &amp; ETA</th>
                        <th class="py-3 px-6 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 text-slate-700">
                    @forelse($shipments as $shipment)
                        <tr class="hover:bg-slate-50/50 transition">
                            <td class="py-3.5 px-6 font-mono font-bold text-[#0B1F3A]">
                                <a href="{{ route('shipments.show', $shipment) }}" class="hover:text-[#C59B27] hover:underline">
                                    {{ $shipment->tracking_number }}
                                </a>
                            </td>

                            @if(!Auth::user()->isCustomer())
                                <td class="py-3.5 px-6 font-medium text-slate-900">
                                    {{ $shipment->customer->name }}
                                </td>
                            @endif

                            <td class="py-3.5 px-6 text-xs font-semibold">
                                <span class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 text-slate-800">
                                    {{ $shipment->carrier->code }}
                                </span>
                            </td>

                            <td class="py-3.5 px-6 text-xs text-slate-600">
                                <span class="font-medium text-slate-800">{{ $shipment->originLocation->city }}</span>
                                &rarr;
                                <span class="font-medium text-slate-800">{{ $shipment->destinationLocation->city }}</span>
                            </td>

                            <td class="py-3.5 px-6 text-xs text-slate-600">
                                {{ $shipment->cargo_category }}
                                <span class="text-slate-400 block text-[11px]">{{ $shipment->items->count() }} baris item</span>
                            </td>

                            <td class="py-3.5 px-6 text-right font-mono text-xs font-semibold text-slate-900">
                                {{ number_format($shipment->total_weight, 2) }} kg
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
                                @endphp
                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $statusBadge }}">
                                    {{ $shipment->current_status->label() }}
                                </span>
                                @php
                                    $activeEx = $shipment->exceptions->first(function ($ex) {
                                        return in_array($ex->status->value, ['OPEN', 'INVESTIGATING']);
                                    });
                                @endphp
                                @if($activeEx)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-800 border border-rose-200 mt-1 block w-max">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-600 mr-1 animate-pulse"></span>
                                        {{ $activeEx->exception_type->label() }}
                                    </span>
                                @endif
                            </td>

                            <td class="py-3.5 px-6 text-xs">
                                @if($shipment->is_delayed)
                                    <span class="inline-flex items-center text-rose-700 font-semibold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500 mr-1.5"></span>
                                        +{{ $shipment->delay_hours }}h ({{ $shipment->delay_severity->label() }})
                                    </span>
                                @else
                                    <span class="inline-flex items-center text-emerald-700 font-medium">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5"></span>
                                        Tepat Waktu (On Time)
                                    </span>
                                @endif
                            </td>

                            <td class="py-3.5 px-6 text-right space-x-1 whitespace-nowrap">
                                <a href="{{ route('shipments.show', $shipment) }}"
                                   class="inline-flex items-center px-2.5 py-1.5 rounded-md text-xs font-semibold text-[#0B1F3A] bg-slate-100 hover:bg-[#0B1F3A] hover:text-white border border-slate-200 hover:ring-2 hover:ring-[#C59B27]/40 transition">Lihat</a>

                                @can('update', $shipment)
                                    <a href="{{ route('shipments.edit', $shipment) }}"
                                       class="inline-flex items-center px-2.5 py-1.5 rounded-md text-xs font-medium text-slate-700 bg-slate-100 hover:bg-slate-200 transition">Ubah</a>
                                @endcan

                                @can('delete', $shipment)
                                    <form action="{{ route('shipments.destroy', $shipment) }}" method="POST" class="inline"
                                          onsubmit="return confirm('Apakah Anda yakin ingin menghapus pengiriman {{ $shipment->tracking_number }} secara permanen?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="inline-flex items-center px-2.5 py-1.5 rounded-md text-xs font-medium text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 transition">Hapus</button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ Auth::user()->isCustomer() ? 8 : 9 }}" class="py-14 px-6 text-center">
                                @if(request()->hasAny(['search', 'status', 'carrier_id', 'origin_location_id', 'destination_location_id', 'is_delayed', 'sort']))
                                    <!-- Kondisi 1: Filter / Pencarian tidak menemukan data (0 hasil) -->
                                    <div class="max-w-md mx-auto space-y-3.5">
                                        <div class="w-14 h-14 mx-auto rounded-2xl bg-amber-50 border border-amber-200 flex items-center justify-center text-amber-600 shadow-xs relative">
                                            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v3m0 0v3m0-3h3m-3 0H7" />
                                            </svg>
                                            <span class="absolute -top-1 -right-1 w-3.5 h-3.5 rounded-full bg-[#C59B27] border-2 border-white flex items-center justify-center"></span>
                                        </div>
                                        <div>
                                            <h3 class="text-sm font-bold text-slate-800">Tidak Ada Hasil Pengiriman yang Cocok</h3>
                                            <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                                                No shipments found matching the specified search or filter criteria. Silakan ubah kata kunci pencarian nomor resi atau sesuaikan filter status dan carrier Anda.
                                            </p>
                                        </div>
                                        <div class="pt-1">
                                            <a href="{{ route('shipments.index') }}"
                                               class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-lg bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold border border-slate-300 shadow-2xs transition">
                                                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                                </svg>
                                                <span>Reset Semua Filter</span>
                                            </a>
                                        </div>
                                    </div>
                                @else
                                    <!-- Kondisi 2: Belum ada data pengiriman di database -->
                                    <div class="max-w-md mx-auto space-y-3.5">
                                        <div class="w-14 h-14 mx-auto rounded-2xl bg-slate-100 border border-slate-200 flex items-center justify-center text-slate-400 shadow-xs relative">
                                            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                                            </svg>
                                            <span class="absolute -top-1 -right-1 w-3.5 h-3.5 rounded-full bg-[#C59B27] border-2 border-white flex items-center justify-center"></span>
                                        </div>
                                        <div>
                                            <h3 class="text-sm font-bold text-slate-800">Belum Ada Data Pengiriman Kargo</h3>
                                            <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                                                {{ Auth::user()->isCustomer()
                                                    ? 'Belum ada konsinyasi kargo yang terdaftar pada akun pelanggan Anda saat ini.'
                                                    : 'Sistem belum memiliki catatan pengiriman konsinyasi yang tersimpan dalam direktori internasional.' }}
                                            </p>
                                        </div>
                                        @if(Auth::user()->isAdmin() || Auth::user()->isOperator())
                                            <div class="pt-1">
                                                <a href="{{ route('shipments.create') }}"
                                                   class="inline-flex items-center space-x-1.5 px-4 py-2.5 rounded-lg bg-[#0B1F3A] hover:bg-[#122B4D] text-white text-xs font-semibold shadow-xs border border-[#1E3A5F] transition">
                                                    <svg class="w-4 h-4 text-[#C59B27]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                                                    </svg>
                                                    <span>Buat Pengiriman Baru</span>
                                                </a>
                                            </div>
                                        @endif
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($shipments->hasPages())
            <div class="px-6 py-4 border-t border-slate-200 bg-slate-50">
                {{ $shipments->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
