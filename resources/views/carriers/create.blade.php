@extends('layouts.app')

@section('title', 'Tambah Ekspedisi Baru')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <a href="{{ route('admin.carriers.index') }}" class="text-xs font-semibold text-[#0B1F3A] hover:text-[#C59B27] transition">
                &larr; Kembali ke Daftar Ekspedisi
            </a>
            <h1 class="text-2xl font-bold text-slate-900 mt-1">Daftarkan Ekspedisi Logistik Baru</h1>
        </div>
    </div>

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

        <form action="{{ route('admin.carriers.store') }}" method="POST" class="space-y-5">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="sm:col-span-2">
                    <label for="name" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        Nama Ekspedisi (Carrier Name) <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}" required
                           class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27] text-sm text-slate-900"
                           placeholder="Contoh: Nippon Express Cargo">
                </div>

                <div>
                    <label for="code" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        Kode Ekspedisi <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" id="code" name="code" value="{{ old('code') }}" required maxlength="20"
                           class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27] font-mono text-sm text-slate-900 uppercase"
                           placeholder="Contoh: NEC">
                </div>
            </div>

            <div>
                <label for="type" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                    Jenis Layanan Ekspedisi <span class="text-rose-500">*</span>
                </label>
                <input type="text" id="type" name="type" value="{{ old('type') }}" required
                       class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27] text-sm text-slate-900"
                       placeholder="Contoh: Kargo Udara Ekspres / Kontainer Laut / Truk Darat Intermodal">
            </div>

            <div>
                <label for="description" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                    Deskripsi &amp; Cakupan Armada
                </label>
                <textarea id="description" name="description" rows="3"
                          class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27] text-sm text-slate-900"
                          placeholder="Kapabilitas operasional, rute wilayah, dan jenis armada...">{{ old('description') }}</textarea>
            </div>

            <div class="p-4 rounded-lg bg-slate-50 border border-slate-200">
                <label class="flex items-center space-x-3 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', true) ? 'checked' : '' }}
                           class="w-4 h-4 rounded border-slate-300 text-[#0B1F3A] focus:ring-[#C59B27]">
                    <div>
                        <span class="text-sm font-semibold text-slate-900 block">Status Aktif (Active)</span>
                        <span class="text-xs text-slate-500 block">Ekspedisi aktif dapat dipilih saat mendaftarkan pengiriman kargo baru.</span>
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
                    Simpan Ekspedisi
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
