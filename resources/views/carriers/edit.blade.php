@extends('layouts.app')

@section('title', 'Ubah Ekspedisi - ' . $carrier->name)

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <a href="{{ route('admin.carriers.index') }}" class="text-xs font-semibold text-[#0B1F3A] hover:text-[#C59B27] transition">
                &larr; Kembali ke Daftar Ekspedisi
            </a>
            <h1 class="text-2xl font-bold text-slate-900 mt-1">Ubah Ekspedisi: {{ $carrier->name }}</h1>
        </div>
        <span class="font-mono text-sm font-bold px-3 py-1 bg-slate-100 rounded-lg text-slate-700">
            {{ $carrier->code }}
        </span>
    </div>

    @if($carrier->shipments_count > 0)
        <div class="p-4 rounded-xl bg-blue-50 border border-blue-200 text-blue-900 text-xs flex items-start space-x-3">
            <svg class="w-5 h-5 text-blue-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <div>
                <span class="font-bold block">Pemberitahuan Referensi Aktif:</span>
                Ekspedisi ini terhubung ke <strong>{{ $carrier->shipments_count }} pengiriman</strong>. Perubahan nama atau kode akan tercermin pada seluruh data riwayat dan pengiriman aktif.
            </div>
        </div>
    @endif

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 sm:p-8">
        @if ($errors->any())
            <div class="mb-6 p-4 bg-rose-50 border border-rose-200 rounded-lg text-sm text-rose-700">
                <span class="font-bold block mb-1">Mohon perbaiki kesalahan validasi berikut:</span>
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('admin.carriers.update', $carrier) }}" method="POST" class="space-y-5">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="sm:col-span-2">
                    <label for="name" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        Nama Ekspedisi (Carrier Name) <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" id="name" name="name" value="{{ old('name', $carrier->name) }}" required
                           class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27] text-sm text-slate-900">
                </div>

                <div>
                    <label for="code" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        Kode Ekspedisi <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" id="code" name="code" value="{{ old('code', $carrier->code) }}" required maxlength="20"
                           class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27] font-mono text-sm text-slate-900 uppercase">
                </div>
            </div>

            <div>
                <label for="type" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                    Jenis Layanan Ekspedisi <span class="text-rose-500">*</span>
                </label>
                <input type="text" id="type" name="type" value="{{ old('type', $carrier->type) }}" required
                       class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27] text-sm text-slate-900">
            </div>

            <div>
                <label for="description" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                    Deskripsi &amp; Cakupan Armada
                </label>
                <textarea id="description" name="description" rows="3"
                          class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27] text-sm text-slate-900">{{ old('description', $carrier->description) }}</textarea>
            </div>

            <div class="p-4 rounded-lg bg-slate-50 border border-slate-200">
                <label class="flex items-center space-x-3 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', $carrier->is_active) ? 'checked' : '' }}
                           class="w-4 h-4 rounded border-slate-300 text-[#0B1F3A] focus:ring-[#C59B27]">
                    <div>
                        <span class="text-sm font-semibold text-slate-900 block">Status Aktif (Active)</span>
                        <span class="text-xs text-slate-500 block">Menonaktifkan opsi ini membuat ekspedisi tidak dapat dipilih untuk pengiriman baru tanpa menghapus data riwayat.</span>
                    </div>
                </label>
            </div>

            <div class="flex items-center justify-end space-x-3 pt-4 border-t border-slate-200">
                <a href="{{ route('admin.carriers.index') }}"
                   class="px-4 py-2.5 rounded-lg border border-slate-300 text-sm font-medium text-slate-700 hover:bg-slate-50 transition">
                    Batal
                </a>
                <button type="submit"
                        class="px-5 py-2.5 rounded-lg bg-[#0B1F3A] hover:bg-[#122B4D] text-white text-sm font-bold shadow-xs transition">
                    Perbarui Ekspedisi
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
