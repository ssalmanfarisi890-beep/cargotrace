@extends('layouts.app')

@section('title', 'Manajemen Mitra Ekspedisi')

@section('content')
<div class="space-y-6">
    <!-- Header Halaman -->
    <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-3">
                <h1 class="text-2xl font-bold text-slate-900">Data Master Mitra Ekspedisi</h1>
                <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-purple-100 text-purple-700 border border-purple-200">
                    Khusus Administrator
                </span>
            </div>
            <p class="text-sm text-slate-500 mt-1">Kelola mitra ekspedisi kargo udara, pelayaran laut, dan armada logistik darat internasional.</p>
        </div>
        <div>
            <a href="{{ route('admin.carriers.create') }}"
               class="inline-flex items-center px-4 py-2.5 rounded-lg bg-[#0B1F3A] hover:bg-[#122B4D] active:bg-[#08172C] text-white text-sm font-semibold shadow-xs border border-[#1E3A5F] transition">
                <svg class="w-4 h-4 mr-1.5 text-[#C59B27]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                + Tambah Mitra Ekspedisi
            </a>
        </div>
    </div>

    <!-- Tabel Mitra Ekspedisi -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-base font-bold text-slate-900">Daftar Mitra Ekspedisi Terdaftar</h2>
            <span class="text-xs text-slate-500">Total: {{ $carriers->total() }} ekspedisi</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <th class="py-3 px-6">Kode</th>
                        <th class="py-3 px-6">Nama Ekspedisi</th>
                        <th class="py-3 px-6">Tipe Layanan</th>
                        <th class="py-3 px-6">Status</th>
                        <th class="py-3 px-6 text-center">Jumlah Pengiriman</th>
                        <th class="py-3 px-6 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 text-slate-700">
                    @forelse($carriers as $carrier)
                        <tr class="hover:bg-slate-50/50 transition">
                            <td class="py-3.5 px-6 font-mono font-bold text-[#0B1F3A]">
                                <span class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 text-xs text-slate-800">
                                    {{ $carrier->code }}
                                </span>
                            </td>
                            <td class="py-3.5 px-6">
                                <span class="font-bold text-slate-900 block">{{ $carrier->name }}</span>
                                <span class="text-xs text-slate-400 block line-clamp-1">{{ $carrier->description ?? 'Belum ada deskripsi yang ditambahkan.' }}</span>
                            </td>
                            <td class="py-3.5 px-6 text-xs text-slate-600">
                                {{ $carrier->type }}
                            </td>
                            <td class="py-3.5 px-6">
                                @if($carrier->is_active)
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                                        Nonaktif
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-6 text-center font-mono text-xs">
                                <span class="px-2.5 py-1 rounded-md bg-slate-100 font-semibold text-slate-800">
                                    {{ $carrier->shipments_count }}
                                </span>
                            </td>
                            <td class="py-3.5 px-6 text-right space-x-2">
                                <a href="{{ route('admin.carriers.edit', $carrier) }}"
                                   class="inline-flex items-center px-2.5 py-1.5 rounded-md text-xs font-medium text-slate-700 bg-slate-100 hover:bg-slate-200 transition">
                                    Edit
                                </a>

                                <form action="{{ route('admin.carriers.destroy', $carrier) }}" method="POST" class="inline"
                                      onsubmit="return confirm('Apakah Anda yakin ingin menghapus mitra ekspedisi {{ $carrier->name }}? Jika terdapat data pengiriman terkait, Safe Delete akan melindunginya.');">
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
                            <td colspan="6" class="py-12 px-6">
                                <div class="max-w-md mx-auto text-center space-y-3.5">
                                    <div class="mx-auto w-14 h-14 rounded-full bg-[#0B1F3A]/5 border border-[#0B1F3A]/15 flex items-center justify-center text-[#0B1F3A] shadow-xs">
                                        <svg class="w-7 h-7 text-[#0B1F3A]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                                        </svg>
                                    </div>
                                    <div>
                                        <h3 class="text-sm font-bold text-slate-900">Belum Ada Mitra Ekspedisi Terdaftar</h3>
                                        <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                                            Daftarkan mitra maskapai kargo, pelayaran laut, atau armada darat untuk menghubungkan rute operasional pengiriman.
                                        </p>
                                    </div>
                                    <div>
                                        <a href="{{ route('admin.carriers.create') }}"
                                           class="inline-flex items-center px-4 py-2 rounded-lg text-xs font-bold text-white bg-[#0B1F3A] hover:bg-[#122B4D] shadow-sm transition">
                                            <svg class="w-3.5 h-3.5 mr-1.5 text-[#C59B27]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" />
                                            </svg>
                                            Tambah Ekspedisi Pertama
                                        </a>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($carriers->hasPages())
            <div class="px-6 py-4 border-t border-slate-200 bg-slate-50">
                {{ $carriers->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
