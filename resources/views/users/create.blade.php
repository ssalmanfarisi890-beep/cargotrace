@extends('layouts.app')

@section('title', 'Tambah Pengguna Baru')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <!-- Navigasi Breadcrumb & Judul Halaman -->
    <div>
        <nav class="flex text-xs text-slate-500 mb-2">
            <a href="{{ route('admin.dashboard') }}" class="hover:text-[#0B1F3A]">Dashboard</a>
            <span class="mx-2">/</span>
            <a href="{{ route('admin.users.index') }}" class="hover:text-[#0B1F3A]">Pengguna</a>
            <span class="mx-2">/</span>
            <span class="text-slate-700 font-semibold">Tambah Akun</span>
        </nav>
        <h1 class="text-2xl font-bold text-slate-900">Tambah Akun Pengguna Baru</h1>
        <p class="text-sm text-slate-500 mt-1">Daftarkan pengguna baru ke platform dengan hak akses (role) yang sesuai.</p>
    </div>

    <!-- Kartu Formulir Pengguna -->
    <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm">
        <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-5">
            @csrf

            <!-- Nama Lengkap -->
            <div>
                <label for="name" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                    Nama Lengkap <span class="text-rose-500">*</span>
                </label>
                <input type="text" name="name" id="name" value="{{ old('name') }}" required
                       placeholder="Contoh: Budi Santoso / PT Mitra Logistik"
                       class="w-full px-3.5 py-2 text-sm rounded-lg border @error('name') border-rose-300 bg-rose-50 @else border-slate-300 @enderror focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27]">
                @error('name')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Email -->
            <div>
                <label for="email" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                    Alamat Email <span class="text-rose-500">*</span>
                </label>
                <input type="email" name="email" id="email" value="{{ old('email') }}" required
                       placeholder="nama@perusahaan.com"
                       class="w-full px-3.5 py-2 text-sm rounded-lg border @error('email') border-rose-300 bg-rose-50 @else border-slate-300 @enderror focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27]">
                @error('email')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Role (Hak Akses) -->
            <div>
                <label for="role" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                    Peran Pengguna (Role) <span class="text-rose-500">*</span>
                </label>
                <select name="role" id="role" required
                        class="w-full px-3.5 py-2 text-sm rounded-lg border @error('role') border-rose-300 bg-rose-50 @else border-slate-300 @enderror focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27]">
                    <option value="">-- Pilih Peran Hak Akses --</option>
                    @foreach($roles as $role)
                        <option value="{{ $role->value }}" {{ old('role') === $role->value ? 'selected' : '' }}>
                            {{ $role->label() }} ({{ $role->value }})
                        </option>
                    @endforeach
                </select>
                @error('role')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
                <p class="text-xs text-slate-400 mt-1">
                    ADMIN: Kontrol sistem penuh. OPERATOR: Kelola manifes & tracking. CUSTOMER: Pemilik kargo (data terisolasi).
                </p>
            </div>

            <!-- Password -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="password" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Kata Sandi <span class="text-rose-500">*</span>
                    </label>
                    <input type="password" name="password" id="password" required
                           placeholder="Minimal 8 karakter"
                           class="w-full px-3.5 py-2 text-sm rounded-lg border @error('password') border-rose-300 bg-rose-50 @else border-slate-300 @enderror focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27]">
                    @error('password')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="password_confirmation" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Ulangi Kata Sandi <span class="text-rose-500">*</span>
                    </label>
                    <input type="password" name="password_confirmation" id="password_confirmation" required
                           placeholder="Ketik ulang kata sandi"
                           class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27]">
                </div>
            </div>

            <!-- Tombol Tindakan Formulir -->
            <div class="pt-4 border-t border-slate-100 flex items-center justify-end space-x-3">
                <a href="{{ route('admin.users.index') }}"
                   class="px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 rounded-lg transition border border-slate-200">
                    Batal
                </a>
                <button type="submit"
                        class="px-5 py-2 text-sm font-bold text-white bg-[#0B1F3A] hover:bg-[#122B4D] rounded-lg shadow-xs transition">
                    Simpan Pengguna
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
