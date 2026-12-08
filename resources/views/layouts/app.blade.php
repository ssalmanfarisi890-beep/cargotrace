<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'CargoTrace') }} - @yield('title', 'Platform')</title>

    <!-- Tailwind CSS Play CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        navy: {
                            700: '#1E3A5F',
                            800: '#152E52',
                            900: '#122B4D',
                            950: '#0B1F3A',
                        },
                        gold: {
                            400: '#D8B143',
                            500: '#C59B27',
                            600: '#B0881E',
                        }
                    },
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                    }
                }
            }
        }
    </script>

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        body { font-family: 'Inter', sans-serif; }
        /* Scrollbar kustom untuk bilah sisi (sidebar) */
        .custom-scrollbar::-webkit-scrollbar { width: 4px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: #0B1F3A; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #1E3A5F; border-radius: 4px; }
    </style>

    @stack('styles')
</head>
<body class="bg-[#F8FAFC] text-[#0F172A] min-h-screen antialiased flex flex-col">

@auth
    <!-- Lapisan Latar Belakang Gelap (Backdrop) Seluler -->
    <div id="mobile-backdrop" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-40 hidden transition-opacity md:hidden"></div>

    <!-- Laci Menu Navigasi Seluler -->
    <aside id="mobile-drawer" class="fixed inset-y-0 left-0 z-50 w-72 bg-[#0B1F3A] text-white transform -translate-x-full transition-transform duration-300 ease-in-out md:hidden flex flex-col shadow-2xl">
        <!-- Header Laci Navigasi -->
        <div class="h-16 px-5 flex items-center justify-between border-b border-[#1E3A5F]">
            <a href="{{ url('/') }}" class="flex items-center space-x-3">
                <span class="w-9 h-9 rounded-lg bg-[#122B4D] border border-[#C59B27] text-[#C59B27] font-bold text-sm flex items-center justify-center shadow-sm">CT</span>
                <div class="flex flex-col">
                    <span class="text-base font-bold tracking-tight text-white leading-tight">CargoTrace</span>
                    <span class="text-[10px] text-slate-400 font-medium tracking-wide">Visibilitas Pengiriman Global</span>
                </div>
            </a>
            <button type="button" id="mobile-drawer-close" class="p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-[#122B4D] transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <!-- Item Menu Navigasi Seluler -->
        <div class="flex-1 overflow-y-auto custom-scrollbar py-4 px-3 space-y-6">
            <!-- Nav Section: Menu Utama -->
            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 px-3 block mb-2">Menu Utama</span>
                <nav class="space-y-1">
                    @if(Auth::user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}"
                           class="flex items-center space-x-3 px-3.5 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.dashboard') ? 'bg-[#122B4D] text-white border-l-4 border-[#C59B27] font-semibold' : 'text-slate-300 hover:text-white hover:bg-[#122B4D]/70' }}">
                            <svg class="w-5 h-5 text-[#C59B27]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z"/>
                            </svg>
                            <span>Dasbor Sistem</span>
                        </a>
                    @elseif(Auth::user()->isOperator())
                        <a href="{{ route('operator.dashboard') }}"
                           class="flex items-center space-x-3 px-3.5 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('operator.dashboard') ? 'bg-[#122B4D] text-white border-l-4 border-[#C59B27] font-semibold' : 'text-slate-300 hover:text-white hover:bg-[#122B4D]/70' }}">
                            <svg class="w-5 h-5 text-[#C59B27]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                            </svg>
                            <span>Dasbor Operasional</span>
                        </a>
                    @elseif(Auth::user()->isCustomer())
                        <a href="{{ route('customer.dashboard') }}"
                           class="flex items-center space-x-3 px-3.5 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('customer.dashboard') ? 'bg-[#122B4D] text-white border-l-4 border-[#C59B27] font-semibold' : 'text-slate-300 hover:text-white hover:bg-[#122B4D]/70' }}">
                            <svg class="w-5 h-5 text-[#C59B27]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                            </svg>
                            <span>Dasbor Pelanggan</span>
                        </a>
                    @endif
                </nav>
            </div>

            <!-- Nav Section: Logistik & Operasional -->
            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 px-3 block mb-2">Logistik &amp; Kargo</span>
                <nav class="space-y-1">
                    <a href="{{ route('shipments.index') }}"
                       class="flex items-center space-x-3 px-3.5 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('shipments.*') ? 'bg-[#122B4D] text-white border-l-4 border-[#C59B27] font-semibold' : 'text-slate-300 hover:text-white hover:bg-[#122B4D]/70' }}">
                        <svg class="w-5 h-5 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 4H6a2 2 0 00-2 2v12a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-2m-4-1v8m0 0l3-3m-3 3L9 8m-5 5h2.586a1 1 0 01.707.293l2.414 2.414a1 1 0 00.707.293h3.172a1 1 0 00.707-.293l2.414-2.414a1 1 0 01.707-.293H20"/>
                        </svg>
                        <span>{{ Auth::user()->isCustomer() ? 'Pengiriman Saya' : 'Pengiriman Kargo' }}</span>
                    </a>

                    @if(Auth::user()->isAdmin() || Auth::user()->isOperator())
                        <a href="{{ route('exceptions.index') }}"
                           class="flex items-center space-x-3 px-3.5 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('exceptions.*') ? 'bg-[#122B4D] text-white border-l-4 border-[#C59B27] font-semibold' : 'text-slate-300 hover:text-white hover:bg-[#122B4D]/70' }}">
                            <svg class="w-5 h-5 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                            </svg>
                            <span>Kendala &amp; Insiden</span>
                        </a>
                    @endif
                </nav>
            </div>

            @if(Auth::user()->isAdmin())
                <!-- Nav Section: Data Master (Admin Only) -->
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 px-3 block mb-2">Data Master</span>
                    <nav class="space-y-1">
                        <a href="{{ route('admin.carriers.index') }}"
                           class="flex items-center space-x-3 px-3.5 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.carriers.*') ? 'bg-[#122B4D] text-white border-l-4 border-[#C59B27] font-semibold' : 'text-slate-300 hover:text-white hover:bg-[#122B4D]/70' }}">
                            <svg class="w-5 h-5 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"/>
                            </svg>
                            <span>Mitra Kurir</span>
                        </a>

                        <a href="{{ route('admin.locations.index') }}"
                           class="flex items-center space-x-3 px-3.5 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.locations.*') ? 'bg-[#122B4D] text-white border-l-4 border-[#C59B27] font-semibold' : 'text-slate-300 hover:text-white hover:bg-[#122B4D]/70' }}">
                            <svg class="w-5 h-5 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                            <span>Hub Pelabuhan</span>
                        </a>
                    </nav>
                </div>

                <!-- Nav Section: Administrasi Sistem (Admin Only) -->
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 px-3 block mb-2">Administrasi</span>
                    <nav class="space-y-1">
                        <a href="{{ route('admin.users.index') }}"
                           class="flex items-center space-x-3 px-3.5 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.users.*') ? 'bg-[#122B4D] text-white border-l-4 border-[#C59B27] font-semibold' : 'text-slate-300 hover:text-white hover:bg-[#122B4D]/70' }}">
                            <svg class="w-5 h-5 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                            </svg>
                            <span>Manajemen Pengguna</span>
                        </a>

                        <a href="{{ route('admin.audit-logs.index') }}"
                           class="flex items-center space-x-3 px-3.5 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.audit-logs.*') ? 'bg-[#122B4D] text-white border-l-4 border-[#C59B27] font-semibold' : 'text-slate-300 hover:text-white hover:bg-[#122B4D]/70' }}">
                            <svg class="w-5 h-5 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            <span>Riwayat Aktivitas</span>
                        </a>
                    </nav>
                </div>
            @endif
        </div>

        <!-- Footer Laci: Profil Pengguna -->
        <div class="p-4 border-t border-[#1E3A5F] bg-[#08172C]">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-2.5 min-w-0">
                    <div class="w-8 h-8 rounded-full bg-[#122B4D] border border-[#C59B27] text-white text-xs font-bold flex items-center justify-center shrink-0">
                        {{ strtoupper(substr(Auth::user()->name, 0, 2)) }}
                    </div>
                    <div class="min-w-0">
                        <p class="text-xs font-semibold text-white truncate">{{ Auth::user()->name }}</p>
                        <p class="text-[10px] text-slate-400 truncate">{{ Auth::user()->role->label() }}</p>
                    </div>
                </div>
                <form action="{{ route('logout') }}" method="POST" class="inline shrink-0">
                    @csrf
                    <button type="submit" title="Keluar dari sistem" class="p-1.5 rounded-lg text-rose-400 hover:text-rose-200 hover:bg-[#122B4D] transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                        </svg>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <div class="flex min-h-screen">
        <!-- Bilah Sisi Kiri Desktop (Sidebar) -->
        <aside id="desktop-sidebar" class="hidden md:flex flex-col w-64 bg-[#0B1F3A] text-white border-r border-[#1E3A5F] shrink-0 sticky top-0 h-screen transition-all duration-300 ease-in-out custom-scrollbar overflow-y-auto">
            <!-- Area Logo & Identitas Sistem -->
            <div class="h-16 px-5 flex items-center justify-between border-b border-[#1E3A5F]">
                <a href="{{ url('/') }}" class="flex items-center space-x-3 group">
                    <span class="w-9 h-9 rounded-lg bg-[#122B4D] border border-[#C59B27] text-[#C59B27] font-bold text-sm flex items-center justify-center shadow-sm group-hover:scale-105 transition">CT</span>
                    <div class="flex flex-col sidebar-label-text">
                        <span class="text-base font-bold tracking-tight text-white leading-tight">CargoTrace</span>
                        <span class="text-[10px] text-slate-400 font-medium tracking-wide">Visibilitas Pengiriman Global</span>
                    </div>
                </a>
            </div>

            <!-- Tautan Menu Navigasi -->
            <div class="flex-1 py-4 px-3 space-y-6">
                <!-- Nav Section: Menu Utama -->
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 px-3 block mb-2 sidebar-label-text">Menu Utama</span>
                    <nav class="space-y-1">
                        @if(Auth::user()->isAdmin())
                            <a href="{{ route('admin.dashboard') }}"
                               class="flex items-center space-x-3 px-3.5 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.dashboard') ? 'bg-[#122B4D] text-white border-l-4 border-[#C59B27] font-semibold shadow-xs' : 'text-slate-300 hover:text-white hover:bg-[#122B4D]/70' }}">
                                <svg class="w-5 h-5 text-[#C59B27] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z"/>
                                </svg>
                                <span class="sidebar-label-text">Dasbor Sistem</span>
                            </a>
                        @elseif(Auth::user()->isOperator())
                            <a href="{{ route('operator.dashboard') }}"
                               class="flex items-center space-x-3 px-3.5 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('operator.dashboard') ? 'bg-[#122B4D] text-white border-l-4 border-[#C59B27] font-semibold shadow-xs' : 'text-slate-300 hover:text-white hover:bg-[#122B4D]/70' }}">
                                <svg class="w-5 h-5 text-[#C59B27] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                                </svg>
                                <span class="sidebar-label-text">Dasbor Operasional</span>
                            </a>
                        @elseif(Auth::user()->isCustomer())
                            <a href="{{ route('customer.dashboard') }}"
                               class="flex items-center space-x-3 px-3.5 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('customer.dashboard') ? 'bg-[#122B4D] text-white border-l-4 border-[#C59B27] font-semibold shadow-xs' : 'text-slate-300 hover:text-white hover:bg-[#122B4D]/70' }}">
                                <svg class="w-5 h-5 text-[#C59B27] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                                </svg>
                                <span class="sidebar-label-text">Dasbor Pelanggan</span>
                            </a>
                        @endif
                    </nav>
                </div>

                <!-- Nav Section: Logistik & Kargo -->
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 px-3 block mb-2 sidebar-label-text">Logistik &amp; Kargo</span>
                    <nav class="space-y-1">
                        <a href="{{ route('shipments.index') }}"
                           class="flex items-center space-x-3 px-3.5 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('shipments.*') ? 'bg-[#122B4D] text-white border-l-4 border-[#C59B27] font-semibold shadow-xs' : 'text-slate-300 hover:text-white hover:bg-[#122B4D]/70' }}">
                            <svg class="w-5 h-5 text-slate-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 4H6a2 2 0 00-2 2v12a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-2m-4-1v8m0 0l3-3m-3 3L9 8m-5 5h2.586a1 1 0 01.707.293l2.414 2.414a1 1 0 00.707.293h3.172a1 1 0 00.707-.293l2.414-2.414a1 1 0 01.707-.293H20"/>
                            </svg>
                            <span class="sidebar-label-text">{{ Auth::user()->isCustomer() ? 'Pengiriman Saya' : 'Pengiriman Kargo' }}</span>
                        </a>

                        @if(Auth::user()->isAdmin() || Auth::user()->isOperator())
                            <a href="{{ route('exceptions.index') }}"
                               class="flex items-center space-x-3 px-3.5 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('exceptions.*') ? 'bg-[#122B4D] text-white border-l-4 border-[#C59B27] font-semibold shadow-xs' : 'text-slate-300 hover:text-white hover:bg-[#122B4D]/70' }}">
                                <svg class="w-5 h-5 text-slate-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                </svg>
                                <span class="sidebar-label-text">Kendala &amp; Insiden</span>
                            </a>
                        @endif
                    </nav>
                </div>

                @if(Auth::user()->isAdmin())
                    <!-- Nav Section: Data Master (Admin Only) -->
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 px-3 block mb-2 sidebar-label-text">Data Master</span>
                        <nav class="space-y-1">
                            <a href="{{ route('admin.carriers.index') }}"
                               class="flex items-center space-x-3 px-3.5 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.carriers.*') ? 'bg-[#122B4D] text-white border-l-4 border-[#C59B27] font-semibold shadow-xs' : 'text-slate-300 hover:text-white hover:bg-[#122B4D]/70' }}">
                                <svg class="w-5 h-5 text-slate-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"/>
                                </svg>
                                <span class="sidebar-label-text">Mitra Kurir</span>
                            </a>

                            <a href="{{ route('admin.locations.index') }}"
                               class="flex items-center space-x-3 px-3.5 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.locations.*') ? 'bg-[#122B4D] text-white border-l-4 border-[#C59B27] font-semibold shadow-xs' : 'text-slate-300 hover:text-white hover:bg-[#122B4D]/70' }}">
                                <svg class="w-5 h-5 text-slate-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                                <span class="sidebar-label-text">Hub Pelabuhan</span>
                            </a>
                        </nav>
                    </div>

                    <!-- Nav Section: Administrasi Sistem (Admin Only) -->
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 px-3 block mb-2 sidebar-label-text">Administrasi</span>
                        <nav class="space-y-1">
                            <a href="{{ route('admin.users.index') }}"
                               class="flex items-center space-x-3 px-3.5 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.users.*') ? 'bg-[#122B4D] text-white border-l-4 border-[#C59B27] font-semibold shadow-xs' : 'text-slate-300 hover:text-white hover:bg-[#122B4D]/70' }}">
                                <svg class="w-5 h-5 text-slate-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                                </svg>
                                <span class="sidebar-label-text">Manajemen Pengguna</span>
                            </a>

                            <a href="{{ route('admin.audit-logs.index') }}"
                               class="flex items-center space-x-3 px-3.5 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.audit-logs.*') ? 'bg-[#122B4D] text-white border-l-4 border-[#C59B27] font-semibold shadow-xs' : 'text-slate-300 hover:text-white hover:bg-[#122B4D]/70' }}">
                                <svg class="w-5 h-5 text-slate-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                                <span class="sidebar-label-text">Riwayat Aktivitas</span>
                            </a>
                        </nav>
                    </div>
                @endif
            </div>

            <!-- Footer Bilah Sisi Desktop -->
            <div class="p-3.5 border-t border-[#1E3A5F] bg-[#08172C]">
                <div class="flex items-center space-x-2.5 min-w-0">
                    <div class="w-8 h-8 rounded-full bg-[#122B4D] border border-[#C59B27] text-white text-xs font-bold flex items-center justify-center shrink-0">
                        {{ strtoupper(substr(Auth::user()->name, 0, 2)) }}
                    </div>
                    <div class="min-w-0 flex-1 sidebar-label-text">
                        <p class="text-xs font-semibold text-white truncate">{{ Auth::user()->name }}</p>
                        <p class="text-[10px] text-slate-400 truncate">
                            @if(Auth::user()->isAdmin())
                                Administrator
                            @elseif(Auth::user()->isOperator())
                                Operator Logistik
                            @else
                                Pelanggan
                            @endif
                        </p>
                    </div>
                </div>
            </div>
        </aside>

        <!-- Area Konten Utama -->
        <div class="flex-1 flex flex-col min-w-0">
            <!-- Bilah Header Atas -->
            <header class="bg-white border-b border-slate-200 sticky top-0 z-30 shadow-xs h-16 flex items-center justify-between px-4 sm:px-6 lg:px-8">
                <!-- Kiri: Tombol Pengalih & Judul -->
                <div class="flex items-center space-x-3">
                    <!-- Tombol Menu Hamburger Seluler -->
                    <button type="button" id="mobile-drawer-open" class="md:hidden p-2 rounded-lg text-slate-600 hover:text-slate-900 hover:bg-slate-100 transition focus:outline-none" title="Buka Menu">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>

                    <!-- Tombol Perkecil/Perluas Sidebar Desktop -->
                    <button type="button" id="desktop-sidebar-toggle" class="hidden md:inline-flex p-1.5 rounded-lg text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition focus:outline-none" title="Ciutkan / Lebarkan Sidebar">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h8m-8 6h16"/>
                        </svg>
                    </button>

                    <!-- Breadcrumb & Judul Halaman -->
                    <div class="hidden sm:flex items-center space-x-2 text-xs">
                        <span class="font-bold text-[#0B1F3A]">CargoTrace</span>
                        <span class="text-slate-300">/</span>
                        <span class="font-semibold text-slate-600 truncate max-w-xs">@yield('title', 'Dasbor')</span>
                    </div>
                </div>

                <!-- Tengah: Pencarian Cepat Resi Kargo -->
                <div class="hidden lg:flex items-center flex-1 max-w-sm mx-4">
                    <form action="{{ route('track') }}" method="GET" class="w-full">
                        <div class="relative">
                            <input type="text" name="tracking_number" placeholder="Lacak nomor resi pengiriman..."
                                   value="{{ request('tracking_number') }}"
                                   class="w-full pl-9 pr-3.5 py-1.5 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27] placeholder-slate-400 bg-slate-50 focus:bg-white transition font-mono"
                                   required>
                            <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none">
                                <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Kanan: Notifikasi, Profil, dan Tombol Keluar -->
                <div class="flex items-center space-x-3">
                    <!-- Ikon Lonceng Notifikasi -->
                    @php
                        $navbarUnreadCount = \App\Models\Notification::where('user_id', Auth::id())
                            ->where('is_read', false)
                            ->count();
                    @endphp
                    <a href="{{ route('notifications.index') }}"
                       class="relative p-2 rounded-lg text-slate-500 hover:text-[#0B1F3A] hover:bg-slate-100 transition"
                       title="Lihat Pemberitahuan">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                        @if($navbarUnreadCount > 0)
                            <span class="absolute top-1 right-1 flex h-4 w-4 items-center justify-center rounded-full bg-rose-600 text-[9px] font-bold text-white shadow">
                                {{ $navbarUnreadCount > 9 ? '9+' : $navbarUnreadCount }}
                            </span>
                        @endif
                    </a>

                    <!-- Profil & Lencana Peran Pengguna -->
                    <div class="hidden sm:flex items-center space-x-2.5 border-l border-slate-200 pl-3">
                        <div class="text-right">
                            <p class="text-xs font-bold text-slate-900 leading-tight">{{ Auth::user()->name }}</p>
                            <p class="text-[10px] text-slate-500">{{ Auth::user()->email }}</p>
                        </div>
                        @php
                            $roleLabel = match(Auth::user()->role->value) {
                                'ADMIN' => 'Administrator',
                                'OPERATOR' => 'Operator Logistik',
                                'CUSTOMER' => 'Pelanggan',
                                default => Auth::user()->role->value,
                            };
                            $roleClasses = match(Auth::user()->role->value) {
                                'ADMIN' => 'bg-purple-100 text-purple-700 border-purple-200',
                                'OPERATOR' => 'bg-blue-100 text-blue-700 border-blue-200',
                                'CUSTOMER' => 'bg-emerald-100 text-emerald-700 border-emerald-200',
                                default => 'bg-slate-100 text-slate-700 border-slate-200',
                            };
                        @endphp
                        <span class="px-2.5 py-0.5 text-[11px] font-bold rounded-full border {{ $roleClasses }}">
                            {{ $roleLabel }}
                        </span>
                    </div>

                    <!-- Tombol Keluar (Logout) -->
                    <form action="{{ route('logout') }}" method="POST" class="inline">
                        @csrf
                        <button type="submit"
                                class="inline-flex items-center px-3 py-1.5 text-xs font-semibold rounded-lg text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 transition focus:outline-none focus:ring-2 focus:ring-rose-500">
                            Keluar
                        </button>
                    </form>
                </div>
            </header>

            <!-- Notifikasi Pesan Flash (Alert) -->
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 w-full mt-4">
                @if(session('success'))
                    <div class="mb-4 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs sm:text-sm flex items-center justify-between shadow-xs">
                        <div class="flex items-center space-x-2.5">
                            <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                            </svg>
                            <span class="font-medium">{{ session('success') }}</span>
                        </div>
                        <button type="button" onclick="this.parentElement.remove()" class="text-emerald-700 hover:text-emerald-950 font-bold ml-4 text-base">&times;</button>
                    </div>
                @endif

                @if(session('status'))
                    <div class="mb-4 p-4 rounded-xl bg-blue-50 border border-blue-200 text-blue-900 text-xs sm:text-sm flex items-center justify-between shadow-xs">
                        <div class="flex items-center space-x-2.5">
                            <svg class="w-5 h-5 text-blue-600 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                            </svg>
                            <span class="font-medium">{{ session('status') }}</span>
                        </div>
                        <button type="button" onclick="this.parentElement.remove()" class="text-blue-700 hover:text-blue-950 font-bold ml-4 text-base">&times;</button>
                    </div>
                @endif

                @if(session('error'))
                    <div class="mb-4 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-900 text-xs sm:text-sm flex items-center justify-between shadow-xs">
                        <div class="flex items-center space-x-2.5">
                            <svg class="w-5 h-5 text-rose-600 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                            </svg>
                            <span class="font-medium">{{ session('error') }}</span>
                        </div>
                        <button type="button" onclick="this.parentElement.remove()" class="text-rose-700 hover:text-rose-950 font-bold ml-4 text-base">&times;</button>
                    </div>
                @endif
            </div>

            <!-- Konten Utama Halaman -->
            <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6">
                @yield('content')
            </main>

            <!-- Footer Resmi Platform -->
            <footer class="bg-white border-t border-slate-200 py-4 px-4 sm:px-6 lg:px-8 mt-auto">
                <div class="max-w-7xl mx-auto flex flex-col sm:flex-row justify-between items-center text-xs text-slate-500 gap-2">
                    <p>&copy; {{ date('Y') }} CargoTrace — Sistem Visibilitas &amp; Pelacakan Pengiriman Global. Seluruh hak cipta dilindungi.</p>
                    <p class="font-medium text-slate-600">Platform Logistik Terintegrasi</p>
                </div>
            </footer>
        </div>
    </div>
@else
    <!-- Tata Letak Tamu (Login & Register) -->
    <div class="min-h-screen bg-[#F8FAFC] flex flex-col justify-between">
        <!-- Bilah Navigasi Atas Tamu -->
        <header class="bg-white border-b border-slate-200 sticky top-0 z-30 shadow-2xs">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex justify-between h-16 items-center">
                    <a href="{{ url('/') }}" class="flex items-center space-x-3">
                        <span class="w-9 h-9 rounded-lg bg-[#0B1F3A] border border-[#C59B27] text-[#C59B27] font-bold text-sm flex items-center justify-center shadow-sm">CT</span>
                        <div class="flex flex-col">
                            <span class="text-base font-bold tracking-tight text-[#0B1F3A] leading-tight">CargoTrace</span>
                            <span class="text-[10px] text-slate-500 font-medium tracking-wide">Visibilitas Pengiriman Global</span>
                        </div>
                    </a>

                    <div class="flex items-center space-x-2">
                        @if(Route::currentRouteName() === 'login')
                            <span class="text-xs text-slate-500 hidden sm:inline">Belum memiliki akun?</span>
                            <a href="{{ route('register') }}" class="inline-flex items-center px-3.5 py-1.5 text-xs font-semibold rounded-lg text-[#0B1F3A] bg-slate-100 hover:bg-slate-200 border border-slate-300 transition">
                                Daftar Pelanggan
                            </a>
                        @else
                            <span class="text-xs text-slate-500 hidden sm:inline">Sudah memiliki akun?</span>
                            <a href="{{ route('login') }}" class="inline-flex items-center px-3.5 py-1.5 text-xs font-semibold rounded-lg text-white bg-[#0B1F3A] hover:bg-[#122B4D] transition shadow-xs">
                                Masuk ke Sistem
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </header>

        <!-- Pesan Flash untuk Pengguna Tamu -->
        <div class="max-w-4xl mx-auto px-4 sm:px-6 w-full mt-4">
            @if(session('success'))
                <div class="mb-4 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-sm flex items-center justify-between shadow-xs">
                    <div class="flex items-center space-x-2">
                        <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                        </svg>
                        <span>{{ session('success') }}</span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" class="text-emerald-700 hover:text-emerald-950 font-bold ml-4">&times;</button>
                </div>
            @endif

            @if(session('status'))
                <div class="mb-4 p-4 rounded-xl bg-blue-50 border border-blue-200 text-blue-900 text-sm flex items-center justify-between shadow-xs">
                    <div class="flex items-center space-x-2">
                        <svg class="w-5 h-5 text-blue-600 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                        </svg>
                        <span>{{ session('status') }}</span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" class="text-blue-700 hover:text-blue-950 font-bold ml-4">&times;</button>
                </div>
            @endif

            @if(session('error'))
                <div class="mb-4 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-900 text-sm flex items-center justify-between shadow-xs">
                    <div class="flex items-center space-x-2">
                        <svg class="w-5 h-5 text-rose-600 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                        </svg>
                        <span>{{ session('error') }}</span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" class="text-rose-700 hover:text-rose-950 font-bold ml-4">&times;</button>
                </div>
            @endif
        </div>

        <!-- Area Konten Utama Tamu -->
        <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 flex items-center justify-center">
            @yield('content')
        </main>

        <!-- Footer Resmi Platform untuk Tamu -->
        <footer class="bg-white border-t border-slate-200 py-4 px-4 sm:px-6 lg:px-8 text-center text-xs text-slate-500">
            <p>&copy; {{ date('Y') }} CargoTrace — Sistem Visibilitas &amp; Pelacakan Pengiriman Global. Seluruh hak cipta dilindungi.</p>
        </footer>
    </div>
@endauth

<!-- Skrip Interaktif Sisi Klien (Sidebar Kolaps Desktop & Laci Seluler) -->
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Elemen Laci Navigasi Seluler
        const mobileDrawer = document.getElementById('mobile-drawer');
        const mobileBackdrop = document.getElementById('mobile-backdrop');
        const openDrawerBtn = document.getElementById('mobile-drawer-open');
        const closeDrawerBtn = document.getElementById('mobile-drawer-close');

        function openDrawer() {
            if (mobileDrawer && mobileBackdrop) {
                mobileDrawer.classList.remove('-translate-x-full');
                mobileDrawer.classList.add('translate-x-0');
                mobileBackdrop.classList.remove('hidden');
                document.body.classList.add('overflow-hidden');
                document.documentElement.classList.add('overflow-hidden');
            }
        }

        function closeDrawer() {
            if (mobileDrawer && mobileBackdrop) {
                mobileDrawer.classList.remove('translate-x-0');
                mobileDrawer.classList.add('-translate-x-full');
                mobileBackdrop.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
                document.documentElement.classList.remove('overflow-hidden');
            }
        }

        if (openDrawerBtn) openDrawerBtn.addEventListener('click', openDrawer);
        if (closeDrawerBtn) closeDrawerBtn.addEventListener('click', closeDrawer);
        if (mobileBackdrop) mobileBackdrop.addEventListener('click', closeDrawer);

        // Tutup laci navigasi saat tombol Escape ditekan
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') closeDrawer();
        });

        // Pengaturan Kolaps/Perluas Sidebar Desktop
        const desktopSidebar = document.getElementById('desktop-sidebar');
        const desktopToggleBtn = document.getElementById('desktop-sidebar-toggle');
        const labelTexts = document.querySelectorAll('.sidebar-label-text');

        if (desktopSidebar && desktopToggleBtn) {
            desktopToggleBtn.addEventListener('click', function () {
                const isCollapsed = desktopSidebar.classList.contains('w-20');
                if (isCollapsed) {
                    desktopSidebar.classList.remove('w-20');
                    desktopSidebar.classList.add('w-64');
                    labelTexts.forEach(el => el.classList.remove('hidden'));
                } else {
                    desktopSidebar.classList.remove('w-64');
                    desktopSidebar.classList.add('w-20');
                    labelTexts.forEach(el => el.classList.add('hidden'));
                }
            });
        }
    });
</script>

@stack('scripts')
</body>
</html>
