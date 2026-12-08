@extends('layouts.app')

@section('title', 'Manajemen Lokasi & Hub')

@section('content')
<div class="space-y-6">
    <!-- Header Halaman -->
    <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-3">
                <h1 class="text-2xl font-bold text-slate-900">Master Data Lokasi &amp; Hub Transit</h1>
                <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-slate-100 text-[#0B1F3A] border border-slate-200">
                    Khusus Admin
                </span>
            </div>
            <p class="text-sm text-slate-500 mt-1">Kelola pelabuhan logistik internasional dan domestik, pusat transshipment, serta bandara kargo.</p>
        </div>
        <div>
            <a href="{{ route('admin.locations.create') }}"
               class="inline-flex items-center px-4 py-2.5 rounded-lg bg-[#0B1F3A] hover:bg-[#122B4D] active:bg-[#08172C] text-white text-sm font-semibold shadow-xs border border-[#1E3A5F] transition">
                <svg class="w-4 h-4 mr-1.5 text-[#C59B27]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                + Tambah Lokasi Baru
            </a>
        </div>
    </div>

    <!-- Tabel Lokasi & Pelabuhan/Hub -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-base font-bold text-slate-900">Hub Transit Terdaftar</h2>
            <span class="text-xs text-slate-500">Total: {{ $locations->total() }} hub</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <th class="py-3 px-6">Nama Hub / Pelabuhan</th>
                        <th class="py-3 px-6">Kota &amp; Negara</th>
                        <th class="py-3 px-6">Koordinat GPS</th>
                        <th class="py-3 px-6 text-center">Penggunaan Rute</th>
                        <th class="py-3 px-6 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 text-slate-700">
                    @forelse($locations as $location)
                        <tr class="hover:bg-slate-50/50 transition">
                            <td class="py-3.5 px-6 font-medium text-slate-900">
                                {{ $location->name }}
                            </td>
                            <td class="py-3.5 px-6">
                                <span class="font-bold text-slate-800">{{ $location->city }}</span>,
                                <span class="text-slate-500">{{ $location->country }}</span>
                            </td>
                            <td class="py-3.5 px-6 font-mono text-xs text-slate-600">
                                Lintang: {{ number_format($location->latitude, 4) }},
                                Bujur: {{ number_format($location->longitude, 4) }}
                            </td>
                            <td class="py-3.5 px-6 text-center text-xs">
                                <div class="inline-flex space-x-1.5">
                                    <span class="px-2 py-0.5 rounded bg-blue-50 text-blue-700 border border-blue-200" title="Pengiriman asal (Origin)">
                                        Asal: {{ $location->origin_shipments_count }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200" title="Pengiriman tujuan (Destination)">
                                        Tujuan: {{ $location->destination_shipments_count }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 border border-slate-200" title="Titik pantau pelacakan">
                                        Titik: {{ $location->tracking_events_count }}
                                    </span>
                                </div>
                            </td>
                            <td class="py-3.5 px-6 text-right space-x-2">
                                <a href="{{ route('admin.locations.edit', $location) }}"
                                   class="inline-flex items-center px-2.5 py-1.5 rounded-md text-xs font-medium text-slate-700 bg-slate-100 hover:bg-slate-200 transition">
                                    Ubah
                                </a>

                                <form action="{{ route('admin.locations.destroy', $location) }}" method="POST" class="inline"
                                      onsubmit="return confirm('Apakah Anda yakin ingin menghapus {{ $location->name }}? Jika pengiriman atau riwayat pelacakan menggunakan hub ini, Penghapusan Aman (Safe Delete) akan memblokirnya.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="inline-flex items-center px-2.5 py-1.5 rounded-md text-xs font-medium text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 transition">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 px-6">
                                <div class="max-w-md mx-auto text-center space-y-3.5">
                                    <div class="mx-auto w-14 h-14 rounded-full bg-[#0B1F3A]/5 border border-[#0B1F3A]/15 flex items-center justify-center text-[#0B1F3A] shadow-xs">
                                        <svg class="w-7 h-7 text-[#0B1F3A]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                        </svg>
                                    </div>
                                    <div>
                                        <h3 class="text-sm font-bold text-slate-900">Belum Ada Lokasi &amp; Hub Transit</h3>
                                        <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                                            No locations found in the database. Tambahkan lokasi pergudangan, pelabuhan kargo, atau bandara transit internasional untuk memetakan koordinat pelacakan.
                                        </p>
                                    </div>
                                    <div>
                                        <a href="{{ route('admin.locations.create') }}"
                                           class="inline-flex items-center px-4 py-2 rounded-lg text-xs font-bold text-white bg-[#0B1F3A] hover:bg-[#122B4D] shadow-sm transition">
                                            <svg class="w-3.5 h-3.5 mr-1.5 text-[#C59B27]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" />
                                            </svg>
                                            Tambah Lokasi Hub Pertama
                                        </a>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($locations->hasPages())
            <div class="px-6 py-4 border-t border-slate-200 bg-slate-50">
                {{ $locations->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
