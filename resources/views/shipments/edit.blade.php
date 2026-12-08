@extends('layouts.app')

@section('title', 'Ubah Pengiriman - ' . $shipment->tracking_number)

@section('content')
@php
    $isEarlyStage = in_array($shipment->current_status, [
        \App\Enums\ShipmentStatus::CREATED,
        \App\Enums\ShipmentStatus::BOOKED,
    ]);
@endphp

<div class="max-w-4xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <a href="{{ route('shipments.show', $shipment) }}" class="text-xs font-semibold text-[#0B1F3A] hover:text-[#C59B27] transition">
                &larr; Kembali ke Detail Pengiriman
            </a>
            <div class="flex items-center space-x-3 mt-1">
                <h1 class="text-2xl font-bold text-slate-900 font-mono">{{ $shipment->tracking_number }}</h1>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-800 border border-slate-200">
                    Status: {{ $shipment->current_status->label() }}
                </span>
            </div>
        </div>
    </div>

    @if(!$isEarlyStage)
        <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs flex items-start space-x-3">
            <svg class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
            <div>
                <span class="font-bold block">Pemberitahuan Pengawasan Kargo Dalam Perjalanan:</span>
                Pengiriman ini telah mencapai status <strong>{{ $shipment->current_status->label() }}</strong>. Karena kargo fisik telah dijemput atau dalam perjalanan, hub rute, kepemilikan pelanggan, dan rincian item kargo dikunci demi integritas jejak audit. Anda tetap dapat memperbarui ekspedisi, status transit, dan ETA kedatangan.
            </div>
        </div>
    @endif

    @if ($errors->any())
        <div class="p-4 bg-rose-50 border border-rose-200 rounded-xl text-sm text-rose-700 shadow-sm">
            <span class="font-bold block mb-1">Mohon perbaiki kesalahan validasi berikut:</span>
            <ul class="list-disc list-inside space-y-1 text-xs">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('shipments.update', $shipment) }}" method="POST" id="editShipmentForm" class="space-y-6">
        @csrf
        @method('PUT')

        <!-- Kontrol Status & Titik Milestone Kargo -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 space-y-4">
            <h2 class="text-sm font-bold uppercase tracking-wider text-slate-700 border-b border-slate-100 pb-2">
                Status Operasional &amp; Tahapan Pengiriman
            </h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="current_status" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        Status Transit Terkini <span class="text-rose-500">*</span>
                    </label>
                    <select id="current_status" name="current_status" required
                            class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27] text-sm text-slate-900 bg-white">
                        @foreach($statuses as $st)
                            <option value="{{ $st->value }}" {{ old('current_status', $shipment->current_status->value) === $st->value ? 'selected' : '' }}>
                                {{ $st->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="carrier_id" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        Ekspedisi yang Ditugaskan <span class="text-rose-500">*</span>
                    </label>
                    <select id="carrier_id" name="carrier_id" required
                            class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27] text-sm text-slate-900 bg-white">
                        @foreach($carriers as $car)
                            <option value="{{ $car->id }}" {{ old('carrier_id', $shipment->carrier_id) == $car->id ? 'selected' : '' }}>
                                {{ $car->name }} ({{ $car->code }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="current_eta" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        ETA Terkini (Perkiraan Kedatangan)
                    </label>
                    <input type="datetime-local" id="current_eta" name="current_eta"
                           value="{{ old('current_eta', $shipment->current_eta ? $shipment->current_eta->format('Y-m-d\TH:i') : '') }}"
                           class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27] text-sm text-slate-900">
                </div>
            </div>
        </div>

        @if($isEarlyStage)
            <!-- Penugasan Rute & Pelanggan -->
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 space-y-4">
                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-700 border-b border-slate-100 pb-2">
                    Rute Perjalanan &amp; Penetapan Pelanggan
                </h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="customer_id" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                            Akun Pelanggan <span class="text-rose-500">*</span>
                        </label>
                        <select id="customer_id" name="customer_id" required
                                class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27] text-sm text-slate-900 bg-white">
                            @foreach($customers as $cust)
                                <option value="{{ $cust->id }}" {{ old('customer_id', $shipment->customer_id) == $cust->id ? 'selected' : '' }}>
                                    {{ $cust->name }} ({{ $cust->email }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="cargo_category" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                            Klasifikasi Kargo <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" id="cargo_category" name="cargo_category"
                               value="{{ old('cargo_category', $shipment->cargo_category) }}" required
                               class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27] text-sm text-slate-900">
                    </div>

                    <div>
                        <label for="origin_location_id" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                            Hub Keberangkatan Asal <span class="text-rose-500">*</span>
                        </label>
                        <select id="origin_location_id" name="origin_location_id" required
                                class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27] text-sm text-slate-900 bg-white">
                            @foreach($locations as $loc)
                                <option value="{{ $loc->id }}" {{ old('origin_location_id', $shipment->origin_location_id) == $loc->id ? 'selected' : '' }}>
                                    {{ $loc->city }}, {{ $loc->country }} - {{ $loc->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="destination_location_id" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                            Hub Kedatangan Tujuan <span class="text-rose-500">*</span>
                        </label>
                        <select id="destination_location_id" name="destination_location_id" required
                                class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27] text-sm text-slate-900 bg-white">
                            @foreach($locations as $loc)
                                <option value="{{ $loc->id }}" {{ old('destination_location_id', $shipment->destination_location_id) == $loc->id ? 'selected' : '' }}>
                                    {{ $loc->city }}, {{ $loc->country }} - {{ $loc->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="expected_departure" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                            Perkiraan Keberangkatan <span class="text-rose-500">*</span>
                        </label>
                        <input type="datetime-local" id="expected_departure" name="expected_departure"
                               value="{{ old('expected_departure', $shipment->expected_departure ? $shipment->expected_departure->format('Y-m-d\TH:i') : '') }}" required
                               class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27] text-sm text-slate-900">
                    </div>

                    <div>
                        <label for="expected_arrival" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                            Perkiraan Kedatangan <span class="text-rose-500">*</span>
                        </label>
                        <input type="datetime-local" id="expected_arrival" name="expected_arrival"
                               value="{{ old('expected_arrival', $shipment->expected_arrival ? $shipment->expected_arrival->format('Y-m-d\TH:i') : '') }}" required
                               class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27] text-sm text-slate-900">
                    </div>
                </div>
            </div>

            <!-- Bagian Daftar Barang (Dapat diedit pada tahap awal) -->
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                    <div>
                        <h2 class="text-sm font-bold uppercase tracking-wider text-slate-700">
                            Rincian Item Kargo
                        </h2>
                        <p class="text-xs text-slate-400">Mengubah baris item akan memperbarui total berat secara otomatis.</p>
                    </div>
                    <button type="button" onclick="addItemRow()"
                            class="inline-flex items-center px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-[#0B1F3A] hover:text-white text-[#0B1F3A] text-xs font-semibold border border-slate-300 transition">
                        + Tambah Baris Barang
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-slate-500 font-semibold uppercase tracking-wider">
                                <th class="py-2.5 px-3">Deskripsi Barang</th>
                                <th class="py-2.5 px-3">Kategori</th>
                                <th class="py-2.5 px-3 w-28">Jumlah</th>
                                <th class="py-2.5 px-3 w-32">Berat Satuan (kg)</th>
                                <th class="py-2.5 px-3 w-32 text-right">Subtotal Berat</th>
                                <th class="py-2.5 px-3 w-16 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700" id="itemsTableBody">
                            @php
                                $itemsToDisplay = old('items', $shipment->items->toArray());
                            @endphp

                            @foreach($itemsToDisplay as $index => $item)
                                <tr class="item-row hover:bg-slate-50/70 transition">
                                    <td class="py-2 px-3">
                                        <input type="text" name="items[{{ $index }}][item_name]"
                                               value="{{ $item['item_name'] ?? '' }}" required
                                               class="w-full px-2.5 py-1.5 rounded border border-slate-300 text-xs focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27]">
                                    </td>
                                    <td class="py-2 px-3">
                                        <input type="text" name="items[{{ $index }}][cargo_category]"
                                               value="{{ $item['cargo_category'] ?? '' }}"
                                               class="w-full px-2.5 py-1.5 rounded border border-slate-300 text-xs focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27]">
                                    </td>
                                    <td class="py-2 px-3">
                                        <input type="number" name="items[{{ $index }}][quantity]" min="1"
                                               value="{{ $item['quantity'] ?? 1 }}" required oninput="recalcTotals()"
                                               class="item-qty w-full px-2.5 py-1.5 rounded border border-slate-300 text-xs font-mono focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27]">
                                    </td>
                                    <td class="py-2 px-3">
                                        <input type="number" step="0.01" min="0.01" name="items[{{ $index }}][weight]"
                                               value="{{ $item['weight'] ?? 1.0 }}" required oninput="recalcTotals()"
                                               class="item-weight w-full px-2.5 py-1.5 rounded border border-slate-300 text-xs font-mono focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27]">
                                    </td>
                                    <td class="py-2 px-3 text-right font-mono text-xs font-bold text-slate-800 item-subtotal">
                                        {{ number_format(($item['quantity'] ?? 1) * ($item['weight'] ?? 1.0), 2) }} kg
                                    </td>
                                    <td class="py-2 px-3 text-center">
                                        <button type="button" onclick="removeItemRow(this)"
                                                class="p-1 rounded text-rose-600 hover:bg-rose-50 transition" title="Hapus baris">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                            </svg>
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="flex items-center justify-between p-3.5 rounded-lg bg-[#0B1F3A]/5 border border-[#0B1F3A]/15 text-xs">
                    <span class="font-semibold text-[#0B1F3A]">Total Berat Dihitung Ulang:</span>
                    <span class="text-sm font-bold font-mono text-[#0B1F3A]" id="liveTotalWeight">
                        {{ number_format($shipment->total_weight, 2) }} kg
                    </span>
                </div>
            </div>
        @else
            <!-- Tahap lanjutan: Hanya estimasi waktu tiba yang dapat disesuaikan untuk kalkulasi ulang jadwal -->
            <input type="hidden" name="expected_arrival" value="{{ $shipment->expected_arrival ? $shipment->expected_arrival->format('Y-m-d\TH:i') : '' }}">
        @endif

        <div class="flex items-center justify-end space-x-3 pt-4 border-t border-slate-200">
            <a href="{{ route('shipments.show', $shipment) }}"
               class="px-4 py-2.5 rounded-lg border border-slate-300 text-sm font-medium text-slate-700 hover:bg-slate-50 transition">Batal</a>
            <button type="submit"
                    class="px-6 py-2.5 rounded-lg bg-[#0B1F3A] hover:bg-[#122B4D] active:bg-[#08172C] text-white text-sm font-semibold shadow-xs border border-[#1E3A5F] transition">Simpan Perubahan</button>
        </div>
    </form>
</div>

<script>
    let rowIndex = {{ count(old('items', $shipment->items->toArray())) }};

    function addItemRow() {
        const tbody = document.getElementById('itemsTableBody');
        const tr = document.createElement('tr');
        tr.className = 'item-row hover:bg-slate-50/70 transition';
        tr.innerHTML = `
            <td class="py-2 px-3">
                <input type="text" name="items[${rowIndex}][item_name]" required
                       class="w-full px-2.5 py-1.5 rounded border border-slate-300 text-xs focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27]"
                       placeholder="Deskripsi barang...">
            </td>
            <td class="py-2 px-3">
                <input type="text" name="items[${rowIndex}][cargo_category]"
                       class="w-full px-2.5 py-1.5 rounded border border-slate-300 text-xs focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27]"
                       placeholder="Kategori...">
            </td>
            <td class="py-2 px-3">
                <input type="number" name="items[${rowIndex}][quantity]" min="1" value="1" required oninput="recalcTotals()"
                       class="item-qty w-full px-2.5 py-1.5 rounded border border-slate-300 text-xs font-mono focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27]">
            </td>
            <td class="py-2 px-3">
                <input type="number" step="0.01" min="0.01" name="items[${rowIndex}][weight]" value="1.0" required oninput="recalcTotals()"
                       class="item-weight w-full px-2.5 py-1.5 rounded border border-slate-300 text-xs font-mono focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27]">
            </td>
            <td class="py-2 px-3 text-right font-mono text-xs font-bold text-slate-800 item-subtotal">
                1.00 kg
            </td>
            <td class="py-2 px-3 text-center">
                <button type="button" onclick="removeItemRow(this)"
                        class="p-1 rounded text-rose-600 hover:bg-rose-50 transition" title="Hapus baris">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                </button>
            </td>
        `;
        tbody.appendChild(tr);
        rowIndex++;
        recalcTotals();
    }

    function removeItemRow(btn) {
        const rows = document.querySelectorAll('.item-row');
        if (rows.length <= 1) {
            alert('Pengiriman harus memiliki setidaknya satu baris item barang kargo.');
            return;
        }
        btn.closest('tr').remove();
        recalcTotals();
    }

    function recalcTotals() {
        let grandTotal = 0;
        document.querySelectorAll('.item-row').forEach(row => {
            const qty = parseFloat(row.querySelector('.item-qty')?.value) || 0;
            const wt = parseFloat(row.querySelector('.item-weight')?.value) || 0;
            const sub = qty * wt;
            grandTotal += sub;
            const subtotalElem = row.querySelector('.item-subtotal');
            if (subtotalElem) {
                subtotalElem.textContent = sub.toFixed(2) + ' kg';
            }
        });
        const liveTotalElem = document.getElementById('liveTotalWeight');
        if (liveTotalElem) {
            liveTotalElem.textContent = grandTotal.toFixed(2) + ' kg';
        }
    }
</script>
@endsection
