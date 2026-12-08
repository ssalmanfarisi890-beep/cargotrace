@extends('layouts.app')

@section('title', 'Detail Pengguna: ' . $user->name)

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Navigasi Breadcrumb & Judul Halaman -->
    <div>
        <nav class="flex text-xs text-slate-500 mb-2">
            <a href="{{ route('admin.dashboard') }}" class="hover:text-[#0B1F3A]">Dashboard</a>
            <span class="mx-2">/</span>
            <a href="{{ route('admin.users.index') }}" class="hover:text-[#0B1F3A]">Pengguna</a>
            <span class="mx-2">/</span>
            <span class="text-slate-700 font-semibold">{{ $user->name }}</span>
        </nav>
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">{{ $user->name }}</h1>
                <p class="text-sm text-slate-500 font-mono">{{ $user->email }}</p>
            </div>
            <div class="flex items-center space-x-2">
                <a href="{{ route('admin.users.edit', $user) }}"
                   class="px-3.5 py-2 text-xs font-semibold rounded-lg bg-[#0B1F3A] hover:bg-[#122B4D] active:bg-[#08172C] text-white shadow-xs border border-[#1E3A5F] transition">
                    Edit Pengguna
                </a>
                <a href="{{ route('admin.users.index') }}"
                   class="px-3.5 py-2 text-xs font-semibold rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 transition">
                    Kembali
                </a>
            </div>
        </div>
    </div>

    <!-- Grid Informasi Profil Pengguna -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <!-- Informasi Utama Akun -->
        <div class="md:col-span-1 bg-white p-6 rounded-xl border border-slate-200 shadow-sm space-y-4">
            <div class="flex flex-col items-center text-center pb-4 border-b border-slate-100">
                <div class="w-16 h-16 rounded-full bg-slate-100 border-2 border-[#C59B27]/40 flex items-center justify-center font-bold text-[#0B1F3A] text-2xl mb-2">
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                </div>
                <h2 class="font-bold text-slate-900 text-base leading-tight">{{ $user->name }}</h2>
                <span class="mt-2 inline-flex items-center px-3 py-1 rounded-full text-xs font-bold
                    @if($user->role->value === 'ADMIN') bg-[#0B1F3A]/10 text-[#0B1F3A] border border-[#0B1F3A]/20
                    @elseif($user->role->value === 'OPERATOR') bg-blue-100 text-blue-800 border border-blue-200
                    @else bg-emerald-100 text-emerald-800 border border-emerald-200 @endif">
                    {{ $user->role->label() }}
                </span>
            </div>

            <div class="space-y-3 text-xs">
                <div>
                    <span class="text-slate-400 block uppercase tracking-wider font-semibold">User ID</span>
                    <span class="font-mono text-slate-700 font-bold">#{{ $user->id }}</span>
                </div>
                <div>
                    <span class="text-slate-400 block uppercase tracking-wider font-semibold">Email</span>
                    <span class="text-slate-700 font-medium">{{ $user->email }}</span>
                </div>
                <div>
                    <span class="text-slate-400 block uppercase tracking-wider font-semibold">Status Email</span>
                    @if($user->email_verified_at)
                        <span class="text-emerald-700 font-semibold flex items-center mt-0.5">
                            <svg class="w-3.5 h-3.5 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                            </svg>
                            Terverifikasi ({{ $user->email_verified_at->format('d/m/Y') }})
                        </span>
                    @else
                        <span class="text-amber-600 font-semibold">Belum Verifikasi</span>
                    @endif
                </div>
                <div>
                    <span class="text-slate-400 block uppercase tracking-wider font-semibold">Tanggal Registrasi</span>
                    <span class="text-slate-700">{{ $user->created_at->format('d F Y, H:i') }}</span>
                    <span class="text-slate-400 block text-[11px] font-mono">({{ $user->created_at->diffForHumans() }})</span>
                </div>
                <div>
                    <span class="text-slate-400 block uppercase tracking-wider font-semibold">Pembaruan Terakhir</span>
                    <span class="text-slate-700">{{ $user->updated_at->format('d F Y, H:i') }}</span>
                </div>
            </div>
        </div>

        <!-- Data Kargo Terkait Pengguna -->
        <div class="md:col-span-2 space-y-6">
            <!-- Metrik Ringkasan Pengguna -->
            <div class="grid grid-cols-2 gap-4">
                <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Pengiriman Dimiliki</span>
                    <span class="text-3xl font-extrabold text-slate-900 mt-2 block">{{ $user->shipments_count }}</span>
                    <span class="text-xs text-slate-400">Total resi kargo terdaftar atas nama pengguna ini</span>
                </div>
                <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Akses Dashboard</span>
                    <span class="text-sm font-bold text-[#0B1F3A] mt-2 block">{{ $user->dashboardUrl() }}</span>
                    <span class="text-xs text-slate-400">Alamat pengalihan otomatis saat masuk sistem</span>
                </div>
            </div>

            <!-- Tabel Pengiriman Kargo Terbaru (jika ada) -->
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
                    <h3 class="text-xs font-bold text-slate-700 uppercase tracking-wider">
                        Pengiriman Terbaru Pengguna
                    </h3>
                    <span class="text-xs text-slate-500">{{ $recentShipments->count() }} dari {{ $user->shipments_count }} paket</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50/50 text-slate-500 font-semibold uppercase">
                                <th class="py-2.5 px-4">No. Resi</th>
                                <th class="py-2.5 px-4">Rute</th>
                                <th class="py-2.5 px-4">Status</th>
                                <th class="py-2.5 px-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($recentShipments as $shipment)
                                <tr class="hover:bg-slate-50/75">
                                    <td class="py-2.5 px-4 font-mono font-bold text-slate-900">
                                        {{ $shipment->tracking_number }}
                                    </td>
                                    <td class="py-2.5 px-4 text-slate-600">
                                        {{ $shipment->originLocation?->city ?? 'N/A' }} &rarr; {{ $shipment->destinationLocation?->city ?? 'N/A' }}
                                    </td>
                                    <td class="py-2.5 px-4">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold text-white
                                            @if($shipment->current_status->value === 'DELIVERED') bg-emerald-600
                                            @elseif($shipment->current_status->value === 'IN_TRANSIT') bg-blue-600
                                            @else bg-slate-600 @endif">
                                            {{ $shipment->current_status->value }}
                                        </span>
                                    </td>
                                    <td class="py-2.5 px-4 text-right">
                                        <a href="{{ route('shipments.show', $shipment) }}" class="text-[#0B1F3A] hover:text-[#C59B27] font-semibold">
                                            Lihat Resi &rarr;
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-4 px-4 text-center text-slate-400">
                                        Pengguna ini belum memiliki riwayat pengiriman kargo.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
