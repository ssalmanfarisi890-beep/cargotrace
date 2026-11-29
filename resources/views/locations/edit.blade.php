@extends('layouts.app')

@section('title', 'Ubah Lokasi Hub - ' . $location->name)

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <a href="{{ route('admin.locations.index') }}" class="text-xs font-semibold text-[#0B1F3A] hover:text-[#C59B27] transition">
                &larr; Kembali ke Lokasi
            </a>
            <h1 class="text-2xl font-bold text-slate-900 mt-1">Ubah Lokasi: {{ $location->name }}</h1>
        </div>
        <span class="text-xs font-semibold px-3 py-1 bg-slate-100 rounded-lg text-slate-700">
            {{ $location->city }}, {{ $location->country }}
        </span>
    </div>

    @php
        $usageCount = $location->origin_shipments_count + $location->destination_shipments_count + $location->tracking_events_count;
    @endphp

    @if($usageCount > 0)
        <div class="p-4 rounded-xl bg-blue-50 border border-blue-200 text-blue-900 text-xs flex items-start space-x-3">
            <svg class="w-5 h-5 text-blue-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <div>
                <span class="font-bold block">Pemberitahuan Referensi Penggunaan:</span>
                Hub ini sedang dirujuk oleh <strong>{{ $location->origin_shipments_count }} pengiriman asal</strong>, <strong>{{ $location->destination_shipments_count }} pengiriman tujuan</strong>, dan <strong>{{ $location->tracking_events_count }} titik pantau pelacakan</strong>.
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

        <form action="{{ route('admin.locations.update', $location) }}" method="POST" class="space-y-5">
            @csrf
            @method('PUT')

            <div>
                <label for="name" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                    Nama Fasilitas Hub / Pelabuhan <span class="text-rose-500">*</span>
                </label>
                <input type="text" id="name" name="name" value="{{ old('name', $location->name) }}" required
                       class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27] text-sm text-slate-900">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="city" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        Kota <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" id="city" name="city" value="{{ old('city', $location->city) }}" required
                           class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27] text-sm text-slate-900">
                </div>

                <div>
                    <label for="country" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        Negara <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" id="country" name="country" value="{{ old('country', $location->country) }}" required
                           class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27] text-sm text-slate-900">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="latitude" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        Garis Lintang / Latitude (-90 s/d +90) <span class="text-rose-500">*</span>
                    </label>
                    <input type="number" step="0.0000001" id="latitude" name="latitude" value="{{ old('latitude', $location->latitude) }}" required
                           class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27] font-mono text-sm text-slate-900">
                </div>

                <div>
                    <label for="longitude" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        Garis Bujur / Longitude (-180 s/d +180) <span class="text-rose-500">*</span>
                    </label>
                    <input type="number" step="0.0000001" id="longitude" name="longitude" value="{{ old('longitude', $location->longitude) }}" required
                           class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27] font-mono text-sm text-slate-900">
                </div>
            </div>

            <div class="flex items-center justify-end space-x-3 pt-4 border-t border-slate-200">
                <a href="{{ route('admin.locations.index') }}"
                   class="px-4 py-2.5 rounded-lg border border-slate-300 text-sm font-medium text-slate-700 hover:bg-slate-50 transition">
                    Batal
                </a>
                <button type="submit"
                        class="px-5 py-2.5 rounded-lg bg-[#0B1F3A] hover:bg-[#122B4D] text-white text-sm font-bold shadow-xs transition">
                    Perbarui Lokasi
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
