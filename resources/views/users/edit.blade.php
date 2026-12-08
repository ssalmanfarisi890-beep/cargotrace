@extends('layouts.app')

@section('title', 'Edit Pengguna: ' . $user->name)

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <!-- Navigasi Breadcrumb & Judul Halaman -->
    <div>
        <nav class="flex text-xs text-slate-500 mb-2">
            <a href="{{ route('admin.dashboard') }}" class="hover:text-[#0B1F3A]">Dashboard</a>
            <span class="mx-2">/</span>
            <a href="{{ route('admin.users.index') }}" class="hover:text-[#0B1F3A]">Pengguna</a>
            <span class="mx-2">/</span>
            <span class="text-slate-700 font-semibold">Edit: {{ $user->name }}</span>
        </nav>
        <h1 class="text-2xl font-bold text-slate-900">Perbarui Informasi Pengguna</h1>
        <p class="text-sm text-slate-500 mt-1">Ubah nama, alamat email, peran hak akses, atau atur ulang kata sandi.</p>
    </div>

    <!-- Kartu Formulir Pengguna -->
    <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm">
        <form method="POST" action="{{ route('admin.users.update', $user) }}" class="space-y-5">
            @csrf
            @method('PUT')

            <!-- Nama Lengkap -->
            <div>
                <label for="name" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                    Nama Lengkap <span class="text-rose-500">*</span>
                </label>
                <input type="text" name="name" id="name" value="{{ old('name', $user->name) }}" required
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
                <input type="email" name="email" id="email" value="{{ old('email', $user->email) }}" required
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
                    @foreach($roles as $role)
                        <option value="{{ $role->value }}" {{ old('role', $user->role->value) === $role->value ? 'selected' : '' }}>
                            {{ $role->label() }} ({{ $role->value }})
                        </option>
                    @endforeach
                </select>
                @error('role')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
                @if($user->id === Auth::id())
                    <p class="text-xs text-amber-600 bg-amber-50 p-2 rounded border border-amber-200 mt-1.5">
                        Perhatian: Anda sedang mengedit akun Anda sendiri. Jika Anda adalah satu-satunya Administrator, Anda tidak dapat menurunkan peran ini.
                    </p>
                @endif
            </div>

            <!-- Ubah Password (Opsional) -->
            <div class="pt-4 border-t border-slate-100">
                <h3 class="text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Ubah Kata Sandi (Opsional)</h3>
                <p class="text-xs text-slate-400 mb-3">Biarkan kedua bidang di bawah ini kosong jika Anda tidak ingin mengubah kata sandi pengguna saat ini.</p>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="password" class="block text-xs font-semibold text-slate-600 mb-1">
                            Kata Sandi Baru
                        </label>
                        <input type="password" name="password" id="password"
                               placeholder="Minimal 8 karakter"
                               class="w-full px-3.5 py-2 text-sm rounded-lg border @error('password') border-rose-300 bg-rose-50 @else border-slate-300 @enderror focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27]">
                        @error('password')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="password_confirmation" class="block text-xs font-semibold text-slate-600 mb-1">
                            Ulangi Kata Sandi Baru
                        </label>
                        <input type="password" name="password_confirmation" id="password_confirmation"
                               placeholder="Konfirmasi sandi baru"
                               class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27]">
                    </div>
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
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
