@extends('layouts.app')

@section('title', 'Masuk ke Sistem')

@section('content')
<div class="w-full max-w-5xl mx-auto my-4 lg:my-8">
    <div class="bg-white rounded-2xl shadow-xl border border-slate-200 overflow-hidden grid grid-cols-1 lg:grid-cols-12 min-h-[560px]">

        <!-- Sisi Kiri: Panel Branding Perusahaan Dark Navy -->
        <div class="lg:col-span-5 bg-[#0B1F3A] p-8 lg:p-10 flex flex-col justify-between text-white relative">
            <!-- Ornamen Aksen Latar Belakang -->
            <div class="absolute top-0 right-0 w-48 h-48 bg-[#122B4D] rounded-full blur-3xl opacity-40 pointer-events-none"></div>
            <div class="absolute bottom-0 left-0 w-48 h-48 bg-[#C59B27] rounded-full blur-3xl opacity-10 pointer-events-none"></div>

            <!-- Header Atas & Logo Brand -->
            <div class="relative z-10">
                <div class="flex items-center space-x-3 mb-6">
                    <span class="w-10 h-10 rounded-xl bg-[#122B4D] border border-[#C59B27] text-[#C59B27] font-bold text-base flex items-center justify-center shadow-md">
                        CT
                    </span>
                    <div>
                        <h1 class="text-xl font-bold tracking-tight text-white leading-tight">CargoTrace</h1>
                        <p class="text-xs text-slate-300 font-medium">Visibilitas Pengiriman Global</p>
                    </div>
                </div>

                <div class="space-y-2 mt-6">
                    <span class="inline-flex items-center px-2.5 py-1 rounded-md text-[11px] font-semibold bg-[#122B4D] text-[#C59B27] border border-[#1E3A5F]">
                        Platform Logistik Terpadu
                    </span>
                    <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight text-white leading-snug">
                        Sistem Pemantauan Rute &amp; Visibilitas Kargo Real-Time
                    </h2>
                    <p class="text-xs text-slate-300 leading-relaxed pt-1">
                        Akses konsol operasional pelacakan multi-kota, analisis estimasi waktu tiba (ETA), serta manajemen terpusat insiden pengiriman internasional.
                    </p>
                </div>
            </div>

            <!-- Poin Keunggulan Utama Sistem -->
            <div class="py-6 space-y-3.5 relative z-10 border-t border-b border-[#1E3A5F]/70 my-6">
                <div class="flex items-start space-x-3 text-xs text-slate-200">
                    <div class="p-1 rounded bg-[#122B4D] text-[#C59B27] shrink-0 mt-0.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <span><strong>Pelacakan Kronologis:</strong> Pantau riwayat rute kontainer secara real-time.</span>
                </div>
                <div class="flex items-start space-x-3 text-xs text-slate-200">
                    <div class="p-1 rounded bg-[#122B4D] text-[#C59B27] shrink-0 mt-0.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <span><strong>Deteksi Keterlambatan:</strong> Rekalkulasi ETA deterministik dengan klasifikasi 3-tier.</span>
                </div>
                <div class="flex items-start space-x-3 text-xs text-slate-200">
                    <div class="p-1 rounded bg-[#122B4D] text-[#C59B27] shrink-0 mt-0.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <span><strong>Keamanan RBAC &amp; Audit:</strong> Isolasi ketat data kargo pelanggan dan jejak audit aktivitas.</span>
                </div>
            </div>

            <!-- Informasi Keamanan Sistem -->
            <div class="relative z-10 flex items-center justify-between text-[11px] text-slate-400">
                <span>Standar Logistik Global</span>
                <span class="flex items-center space-x-1 font-mono text-[#C59B27]">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                    <span>Terenkripsi SSL</span>
                </span>
            </div>
        </div>

        <!-- Sisi Kanan: Kartu Formulir Masuk -->
        <div class="lg:col-span-7 p-6 sm:p-8 lg:p-10 flex flex-col justify-between bg-white">
            <div>
                <!-- Header Formulir -->
                <div class="mb-6">
                    <h2 class="text-2xl font-extrabold text-[#0B1F3A] tracking-tight">Masuk ke CargoTrace</h2>
                    <p class="text-xs text-slate-500 mt-1 font-medium">
                        Portal Resmi Akses Pengguna &bull; Sign In to CargoTrace
                    </p>
                </div>

                <!-- Tampilan Pesan Kesalahan Validasi -->
                @if ($errors->any())
                    <div class="mb-5 p-3.5 bg-rose-50 border border-rose-200 rounded-xl text-xs text-rose-800">
                        <div class="flex items-center space-x-2 font-semibold mb-1">
                            <svg class="w-4 h-4 text-rose-600 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                            </svg>
                            <span>Terjadi kendala saat proses autentikasi:</span>
                        </div>
                        <ul class="list-disc list-inside space-y-0.5 pl-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <!-- Formulir Masuk (Login) -->
                <form action="{{ route('login') }}" method="POST" class="space-y-4">
                    @csrf

                    <div>
                        <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                            Alamat Email Pengguna <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus
                                   class="w-full pl-9 pr-3.5 py-2.5 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27] text-sm text-slate-900 bg-white placeholder-slate-400 transition"
                                   placeholder="admin@cargotrace.com">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207" />
                                </svg>
                            </div>
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="password" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                                Kata Sandi <span class="text-rose-500">*</span>
                            </label>
                        </div>
                        <div class="relative">
                            <input type="password" id="password" name="password" required
                                   class="w-full pl-9 pr-3.5 py-2.5 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27] text-sm text-slate-900 bg-white placeholder-slate-400 transition"
                                   placeholder="••••••••">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                </svg>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-between pt-1">
                        <label class="flex items-center space-x-2 text-xs text-slate-600 cursor-pointer select-none">
                            <input type="checkbox" name="remember" id="remember" class="w-4 h-4 rounded border-slate-300 text-[#0B1F3A] focus:ring-[#C59B27]">
                            <span>Ingat saya di perangkat ini</span>
                        </label>
                    </div>

                    <button type="submit"
                            class="w-full py-2.5 px-4 bg-[#0B1F3A] hover:bg-[#122B4D] active:bg-[#1E3A5F] text-white font-bold text-sm rounded-lg shadow-sm transition duration-150 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#C59B27] flex items-center justify-center space-x-2">
                        <span>Masuk ke Sistem</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                        </svg>
                    </button>
                </form>

                <div class="mt-4 text-center text-xs text-slate-500">
                    Belum memiliki akun pelanggan?
                    <a href="{{ route('register') }}" class="font-bold text-[#0B1F3A] hover:text-[#C59B27] ml-1 transition underline">
                        Daftar Akun Pelanggan Baru
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
