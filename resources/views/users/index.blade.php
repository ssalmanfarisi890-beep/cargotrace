@extends('layouts.app')

@section('title', 'Manajemen Pengguna')

@section('content')
<div class="space-y-6">
    <!-- Banner Header Halaman -->
    <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-3">
                <h1 class="text-2xl font-bold text-slate-900">Manajemen Pengguna</h1>
                <span class="px-2.5 py-0.5 text-xs font-bold rounded-full bg-[#0B1F3A]/10 text-[#0B1F3A] border border-[#0B1F3A]/20">
                    Khusus Admin
                </span>
            </div>
            <p class="text-sm text-slate-500 mt-1">Kelola data akun pengguna sistem, pembagian hak akses (role), dan status pendaftaran.</p>
        </div>
        <div>
            <a href="{{ route('admin.users.create') }}"
               class="inline-flex items-center px-4 py-2.5 rounded-lg bg-[#0B1F3A] hover:bg-[#122B4D] active:bg-[#08172C] text-white text-sm font-semibold shadow-xs border border-[#1E3A5F] transition">
                <svg class="w-4 h-4 mr-1.5 text-[#C59B27]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Tambah Pengguna Baru
            </a>
        </div>
    </div>

    <!-- Statistik Ringkas -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Pengguna</span>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-2xl font-extrabold text-slate-900">{{ $stats['total'] }}</span>
                <span class="text-xs text-slate-400">Akun Terdaftar</span>
            </div>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Administrator</span>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-2xl font-extrabold text-[#0B1F3A]">{{ $stats['admins'] }}</span>
                <span class="text-xs text-slate-400">Sistem Utama</span>
            </div>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Operator Logistik</span>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-2xl font-extrabold text-blue-700">{{ $stats['operators'] }}</span>
                <span class="text-xs text-slate-400">Dispatcher</span>
            </div>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Pelanggan (Customer)</span>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-2xl font-extrabold text-emerald-600">{{ $stats['customers'] }}</span>
                <span class="text-xs text-emerald-400">Consignee</span>
            </div>
        </div>
    </div>

    <!-- Filter & Pencarian -->
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-col sm:flex-row items-center gap-3">
            <div class="relative flex-1 w-full">
                <input type="text" name="search" value="{{ request('search') }}"
                       placeholder="Cari berdasarkan nama lengkap atau alamat email..."
                       class="w-full pl-9 pr-4 py-2 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27]">
                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
            </div>
            <div class="w-full sm:w-56">
                <select name="role" class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27]">
                    <option value="">Semua Peran (Role)</option>
                    @foreach($roles as $role)
                        <option value="{{ $role->value }}" {{ request('role') === $role->value ? 'selected' : '' }}>
                            {{ $role->label() }} ({{ $role->value }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-center space-x-2 w-full sm:w-auto">
                <button type="submit" class="px-4 py-2 bg-[#0B1F3A] hover:bg-[#122B4D] text-white text-sm font-semibold rounded-lg transition shadow-xs w-full sm:w-auto">
                    Terapkan Filter
                </button>
                @if(request()->hasAny(['search', 'role']))
                    <a href="{{ route('admin.users.index') }}" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-medium rounded-lg transition">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Tabel Daftar Pengguna -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <th class="py-3.5 px-4">Pengguna</th>
                        <th class="py-3.5 px-4">Peran (Role)</th>
                        <th class="py-3.5 px-4">Pengiriman Terkait</th>
                        <th class="py-3.5 px-4">Tanggal Bergabung</th>
                        <th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse($users as $user)
                        <tr class="hover:bg-slate-50/75 transition">
                            <td class="py-3.5 px-4">
                                <div class="flex items-center space-x-3">
                                    <div class="w-9 h-9 rounded-full bg-slate-100 border border-slate-200 flex items-center justify-center font-bold text-slate-600 text-sm">
                                        {{ strtoupper(substr($user->name, 0, 1)) }}
                                    </div>
                                    <div>
                                        <a href="{{ route('admin.users.show', $user) }}" class="font-bold text-slate-900 hover:text-[#0B1F3A] hover:underline">
                                            {{ $user->name }}
                                        </a>
                                        @if($user->id === Auth::id())
                                            <span class="ml-1.5 px-1.5 py-0.5 text-[10px] font-bold bg-[#0B1F3A]/10 text-[#0B1F3A] rounded border border-[#0B1F3A]/20">Anda</span>
                                        @endif
                                        <p class="text-xs text-slate-500 font-mono">{{ $user->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                @if($user->role->value === 'ADMIN')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#0B1F3A]/10 text-[#0B1F3A] border border-[#0B1F3A]/20">
                                        {{ $user->role->label() }}
                                    </span>
                                @elseif($user->role->value === 'OPERATOR')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-100 text-blue-800 border border-blue-200">
                                        {{ $user->role->label() }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                        {{ $user->role->label() }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-slate-600">
                                <span class="font-semibold text-slate-800">{{ $user->shipments_count }}</span>
                                <span class="text-xs text-slate-400">paket</span>
                            </td>
                            <td class="py-3.5 px-4 text-slate-500 text-xs">
                                {{ $user->created_at->format('d M Y, H:i') }}
                                <span class="block text-[11px] text-slate-400">{{ $user->created_at->diffForHumans() }}</span>
                            </td>
                            <td class="py-3.5 px-4 text-right space-x-1">
                                <a href="{{ route('admin.users.show', $user) }}"
                                   class="inline-flex items-center px-2.5 py-1.5 rounded-md text-xs font-medium text-slate-700 hover:bg-slate-100 border border-slate-200 transition">
                                    Detail
                                </a>
                                <a href="{{ route('admin.users.edit', $user) }}"
                                   class="inline-flex items-center px-2.5 py-1.5 rounded-md text-xs font-semibold text-[#0B1F3A] bg-slate-100 hover:bg-[#0B1F3A] hover:text-white border border-slate-200 transition">
                                    Edit
                                </a>
                                @if($user->id !== Auth::id())
                                    <form action="{{ route('admin.users.destroy', $user) }}" method="POST" class="inline"
                                          onsubmit="return confirm('Apakah Anda yakin ingin menghapus akun pengguna ini? Tindakan ini tidak dapat dibatalkan.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex items-center px-2.5 py-1.5 rounded-md text-xs font-medium text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 transition">
                                            Hapus
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 px-6">
                                <div class="max-w-md mx-auto text-center space-y-3.5">
                                    @if(request()->hasAny(['search', 'role']))
                                        <div class="mx-auto w-12 h-12 rounded-full bg-amber-50 border border-amber-200 flex items-center justify-center text-amber-600 shadow-xs">
                                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                            </svg>
                                        </div>
                                        <div>
                                            <h3 class="text-sm font-bold text-slate-900">Pengguna Tidak Ditemukan</h3>
                                            <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                                                Tidak ada data pengguna yang sesuai dengan kriteria pencarian atau filter. Periksa kembali ejaan nama, alamat email, atau role yang dipilih.
                                            </p>
                                        </div>
                                        <div>
                                            <a href="{{ route('admin.users.index') }}"
                                               class="inline-flex items-center px-3.5 py-1.5 rounded-lg text-xs font-semibold text-[#0B1F3A] bg-slate-100 hover:bg-[#0B1F3A] hover:text-white border border-slate-300 shadow-xs transition">
                                                <svg class="w-3.5 h-3.5 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                                </svg>
                                                Reset Filter Pengguna
                                            </a>
                                        </div>
                                    @else
                                        <div class="mx-auto w-14 h-14 rounded-full bg-[#0B1F3A]/5 border border-[#0B1F3A]/15 flex items-center justify-center text-[#0B1F3A] shadow-xs">
                                            <svg class="w-7 h-7 text-[#0B1F3A]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                                            </svg>
                                        </div>
                                        <div>
                                            <h3 class="text-sm font-bold text-slate-900">Belum Ada Pengguna Terdaftar</h3>
                                            <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                                                Daftarkan akun staf administrasi, operator logistik, atau pelanggan baru untuk memberikan akses ke platform CargoTrace.
                                            </p>
                                        </div>
                                        <div>
                                            <a href="{{ route('admin.users.create') }}"
                                               class="inline-flex items-center px-4 py-2 rounded-lg text-xs font-bold text-white bg-[#0B1F3A] hover:bg-[#122B4D] shadow-sm transition">
                                                <svg class="w-3.5 h-3.5 mr-1.5 text-[#C59B27]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" />
                                                </svg>
                                                Tambah Pengguna Baru
                                            </a>
                                        </div>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($users->hasPages())
            <div class="px-6 py-4 border-t border-slate-200 bg-slate-50">
                {{ $users->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
