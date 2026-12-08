@extends('layouts.app')

@section('title', 'Buat Pengiriman Kargo Baru')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <a href="{{ route('shipments.index') }}" class="text-xs font-semibold text-[#0B1F3A] hover:text-[#C59B27] transition">
                &larr; Kembali ke Daftar Pengiriman
            </a>
            <h1 class="text-2xl font-bold text-slate-900 mt-1">Buat Pengiriman Kargo Baru</h1>
            <p class="text-xs text-slate-500">Nomor resi pelacakan akan dibuat secara otomatis saat formulir dikirimkan (contoh: CT-{{ date('Y') }}-XXX).</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="p-4 bg-rose-50 border border-rose-200 rounded-xl text-sm text-rose-700 shadow-sm">
            <span class="font-bold block mb-1">Mohon perbaiki kesalahan input berikut:</span>
            <ul class="list-disc list-inside space-y-1 text-xs">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('shipments.store') }}" method="POST" id="shipmentForm" class="space-y-6">
        @csrf

        <!-- 1. Pemilihan Pelanggan & Mitra Ekspedisi -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 space-y-4">
            <h2 class="text-sm font-bold uppercase tracking-wider text-slate-700 border-b border-slate-100 pb-2">
                1. Penetapan Pelanggan &amp; Ekspedisi
            </h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="customer_id" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        Akun Pelanggan (Consignee) <span class="text-rose-500">*</span>
                    </label>
                    <select id="customer_id" name="customer_id" required
                            class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27] text-sm text-slate-900 bg-white">
                        <option value="">-- Pilih Akun Pelanggan --</option>
                        @foreach($customers as $cust)
                            <option value="{{ $cust->id }}" {{ old('customer_id') == $cust->id ? 'selected' : '' }}>
                                {{ $cust->name }} ({{ $cust->email }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="carrier_id" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        Mitra Ekspedisi Logistik <span class="text-rose-500">*</span>
                    </label>
                    <select id="carrier_id" name="carrier_id" required
                            class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27] text-sm text-slate-900 bg-white">
                        <option value="">-- Pilih Ekspedisi Aktif --</option>
                        @foreach($carriers as $car)
                            <option value="{{ $car->id }}" {{ old('carrier_id') == $car->id ? 'selected' : '' }}>
                                {{ $car->name }} ({{ $car->code }} - {{ $car->type }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <!-- 2. Rute Perjalanan & Jadwal Keberangkatan -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 space-y-4">
            <h2 class="text-sm font-bold uppercase tracking-wider text-slate-700 border-b border-slate-100 pb-2">
                2. Rute Perjalanan &amp; Jadwal Transit
            </h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="origin_location_id" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        Hub Keberangkatan Asal <span class="text-rose-500">*</span>
                    </label>
                    <select id="origin_location_id" name="origin_location_id" required
                            class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27] text-sm text-slate-900 bg-white">
                        <option value="">-- Pilih Hub Asal --</option>
                        @foreach($locations as $loc)
                            <option value="{{ $loc->id }}" {{ old('origin_location_id') == $loc->id ? 'selected' : '' }}>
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
                        <option value="">-- Pilih Hub Tujuan --</option>
                        @foreach($locations as $loc)
                            <option value="{{ $loc->id }}" {{ old('destination_location_id') == $loc->id ? 'selected' : '' }}>
                                {{ $loc->city }}, {{ $loc->country }} - {{ $loc->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="expected_departure" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        Perkiraan Tanggal/Waktu Keberangkatan <span class="text-rose-500">*</span>
                    </label>
                    <input type="datetime-local" id="expected_departure" name="expected_departure"
                           value="{{ old('expected_departure', now()->format('Y-m-d\TH:i')) }}" required
                           class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27] text-sm text-slate-900">
                </div>

                <div>
                    <label for="expected_arrival" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        Perkiraan Tanggal/Waktu Kedatangan <span class="text-rose-500">*</span>
                    </label>
                    <input type="datetime-local" id="expected_arrival" name="expected_arrival"
                           value="{{ old('expected_arrival', now()->addDays(3)->format('Y-m-d\TH:i')) }}" required
                           class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27] text-sm text-slate-900">
                </div>
            </div>

            <div>
                <label for="cargo_category" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                    Klasifikasi / Kategori Utama Kargo <span class="text-rose-500">*</span>
                </label>
                <input type="text" id="cargo_category" name="cargo_category" list="cargoCategoriesList"
                       value="{{ old('cargo_category') }}" required
                       class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27] text-sm text-slate-900"
                       placeholder="Contoh: Elektronik / Farmasi / Mesin Industri">
                <datalist id="cargoCategoriesList">
                    @foreach($commonCategories as $cat)
                        <option value="{{ $cat }}"></option>
                    @endforeach
                </datalist>
            </div>
        </div>

        <!-- 3. Tabel Dinamis Barang Kargo -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                <div>
                    <h2 class="text-sm font-bold uppercase tracking-wider text-slate-700">
                        3. Rincian Item Kargo &amp; Perhitungan Berat
                    </h2>
                    <p class="text-xs text-slate-400">Total berat dihitung otomatis sebagai jumlah (kuantitas &times; berat satuan) di server.</p>
                </div>
                <button type="button" onclick="addItemRow()"
                        class="inline-flex items-center px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-[#0B1F3A] hover:text-white text-[#0B1F3A] border border-slate-300 text-xs font-semibold transition">
                    <svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    + Tambah Baris Barang
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs" id="itemsTable">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-slate-500 font-semibold uppercase tracking-wider">
                            <th class="py-2.5 px-3">Nama / Deskripsi Barang <span class="text-rose-500">*</span></th>
                            <th class="py-2.5 px-3">Kategori</th>
                            <th class="py-2.5 px-3 w-28">Jumlah <span class="text-rose-500">*</span></th>
                            <th class="py-2.5 px-3 w-32">Berat Satuan (kg) <span class="text-rose-500">*</span></th>
                            <th class="py-2.5 px-3 w-32 text-right">Subtotal Berat</th>
                            <th class="py-2.5 px-3 w-16 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700" id="itemsTableBody">
                        @php
                            $oldItems = old('items', [
                                ['item_name' => '', 'cargo_category' => '', 'quantity' => 1, 'weight' => 1.0]
                            ]);
                        @endphp

                        @foreach($oldItems as $index => $item)
                            <tr class="item-row hover:bg-slate-50/70 transition">
                                <td class="py-2 px-3">
                                    <input type="text" name="items[{{ $index }}][item_name]"
                                           value="{{ $item['item_name'] ?? '' }}" required
                                           class="w-full px-2.5 py-1.5 rounded border border-slate-300 text-xs focus:ring-1 focus:ring-[#C59B27] focus:border-[#C59B27]"
                                           placeholder="Contoh: Baterai Lithium 5000mAh">
                                </td>
                                <td class="py-2 px-3">
                                    <input type="text" name="items[{{ $index }}][cargo_category]"
                                           value="{{ $item['cargo_category'] ?? '' }}"
                                           class="w-full px-2.5 py-1.5 rounded border border-slate-300 text-xs focus:ring-1 focus:ring-[#C59B27] focus:border-[#C59B27]"
                                           placeholder="Elektronik">
                                </td>
                                <td class="py-2 px-3">
                                    <input type="number" name="items[{{ $index }}][quantity]" min="1"
                                           value="{{ $item['quantity'] ?? 1 }}" required oninput="recalcTotals()"
                                           class="item-qty w-full px-2.5 py-1.5 rounded border border-slate-300 text-xs font-mono focus:ring-1 focus:ring-[#C59B27] focus:border-[#C59B27]">
                                </td>
                                <td class="py-2 px-3">
                                    <input type="number" step="0.01" min="0.01" name="items[{{ $index }}][weight]"
                                           value="{{ $item['weight'] ?? 1.0 }}" required oninput="recalcTotals()"
                                           class="item-weight w-full px-2.5 py-1.5 rounded border border-slate-300 text-xs font-mono focus:ring-1 focus:ring-[#C59B27] focus:border-[#C59B27]">
                                </td>
                                <td class="py-2 px-3 text-right font-mono text-xs font-bold text-slate-800 item-subtotal">
                                    0.00 kg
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

            <!-- Indikator Total Berat Kargo Otomatis -->
            <div class="flex items-center justify-between p-3.5 rounded-lg bg-[#0B1F3A]/5 border border-[#0B1F3A]/15 text-xs">
                <span class="font-semibold text-[#0B1F3A]">Total Berat Konsinyasi Terhitung (Jumlah Seluruh Baris):</span>
                <span class="text-sm font-bold font-mono text-[#0B1F3A]" id="liveTotalWeight">0.00 kg</span>
            </div>
        </div>

        <div class="flex items-center justify-end space-x-3 pt-4 border-t border-slate-200">
            <a href="{{ route('shipments.index') }}"
               class="px-4 py-2.5 rounded-lg border border-slate-300 text-sm font-medium text-slate-700 hover:bg-slate-50 transition">Batal</a>
            <button type="submit"
                    class="px-6 py-2.5 rounded-lg bg-[#0B1F3A] hover:bg-[#122B4D] text-white text-sm font-bold shadow-xs transition">
                Daftarkan &amp; Kirim Kargo
            </button>
        </div>
    </form>
</div>

<script>
    let rowIndex = {{ count(old('items', [1])) }};

    function addItemRow() {
        const tbody = document.getElementById('itemsTableBody');
        const tr = document.createElement('tr');
        tr.className = 'item-row hover:bg-slate-50/70 transition';
        tr.innerHTML = `
            <td class="py-2 px-3">
                <input type="text" name="items[${rowIndex}][item_name]" required
                       class="w-full px-2.5 py-1.5 rounded border border-slate-300 text-xs focus:ring-1 focus:ring-[#C59B27] focus:border-[#C59B27]"
                       placeholder="Deskripsi barang...">
            </td>
            <td class="py-2 px-3">
                <input type="text" name="items[${rowIndex}][cargo_category]"
                       class="w-full px-2.5 py-1.5 rounded border border-slate-300 text-xs focus:ring-1 focus:ring-[#C59B27] focus:border-[#C59B27]"
                       placeholder="Kategori...">
            </td>
            <td class="py-2 px-3">
                <input type="number" name="items[${rowIndex}][quantity]" min="1" value="1" required oninput="recalcTotals()"
                       class="item-qty w-full px-2.5 py-1.5 rounded border border-slate-300 text-xs font-mono focus:ring-1 focus:ring-[#C59B27] focus:border-[#C59B27]">
            </td>
            <td class="py-2 px-3">
                <input type="number" step="0.01" min="0.01" name="items[${rowIndex}][weight]" value="1.0" required oninput="recalcTotals()"
                       class="item-weight w-full px-2.5 py-1.5 rounded border border-slate-300 text-xs font-mono focus:ring-1 focus:ring-[#C59B27] focus:border-[#C59B27]">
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
        document.getElementById('liveTotalWeight').textContent = grandTotal.toFixed(2) + ' kg';
    }

    // Perhitungan awal saat halaman dimuat
    document.addEventListener('DOMContentLoaded', recalcTotals);
</script>
@endsection
