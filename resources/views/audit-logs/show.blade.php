@extends('layouts.app')

@section('title', 'Rincian Log Audit #' . $auditLog->id)

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Navigasi Breadcrumb & Header -->
    <div>
        <nav class="flex text-xs text-slate-500 mb-2">
            <a href="{{ route('admin.dashboard') }}" class="hover:text-[#0B1F3A]">Dashboard</a>
            <span class="mx-2">/</span>
            <a href="{{ route('admin.audit-logs.index') }}" class="hover:text-[#0B1F3A]">Riwayat Aktivitas</a>
            <span class="mx-2">/</span>
            <span class="text-slate-700 font-semibold">Log #{{ $auditLog->id }}</span>
        </nav>
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center space-x-2">
                    <h1 class="text-2xl font-bold text-slate-900">Rincian Aktivitas Audit</h1>
                    <span class="font-mono text-xs px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-bold border border-slate-200">
                        #{{ $auditLog->id }}
                    </span>
                </div>
                <p class="text-sm text-slate-500 mt-1">Snapshot riwayat perubahan sistem yang bersifat permanen dan tidak dapat diedit.</p>
            </div>
            <div>
                <a href="{{ route('admin.audit-logs.index') }}"
                   class="px-3.5 py-2 text-xs font-semibold rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 transition">
                    &larr; Kembali ke Daftar
                </a>
            </div>
        </div>
    </div>

    <!-- Kartu Metadata Log -->
    <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm">
        <h2 class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-4 pb-2 border-b border-slate-100">
            Informasi Metrik Aktivitas
        </h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
            <div>
                <span class="text-slate-400 block font-semibold mb-0.5">Aksi / Tindakan (Action)</span>
                <span class="font-mono font-bold text-sm text-[#0B1F3A] bg-[#0B1F3A]/5 px-2 py-1 rounded border border-[#0B1F3A]/15 inline-block">
                    {{ $auditLog->action }}
                </span>
            </div>
            <div>
                <span class="text-slate-400 block font-semibold mb-0.5">Waktu Pencatatan</span>
                <span class="font-bold text-slate-800 text-sm block">{{ $auditLog->created_at->format('d F Y, H:i:s') }}</span>
                <span class="text-slate-400 font-mono text-[11px]">({{ $auditLog->created_at->diffForHumans() }})</span>
            </div>
            <div>
                <span class="text-slate-400 block font-semibold mb-0.5">Pengguna Pelaksana (Aktor)</span>
                @if($auditLog->user)
                    <div class="flex items-center space-x-2 mt-1">
                        <div class="w-6 h-6 rounded-full bg-slate-200 flex items-center justify-center font-bold text-slate-700 text-xs">
                            {{ strtoupper(substr($auditLog->user->name, 0, 1)) }}
                        </div>
                        <span class="font-bold text-slate-800">{{ $auditLog->user->name }}</span>
                        <span class="text-slate-500 font-mono">({{ $auditLog->user->email }})</span>
                        <span class="px-1.5 py-0.2 rounded text-[10px] font-semibold bg-slate-100 text-slate-700 border">
                            {{ $auditLog->user->role->value }}
                        </span>
                    </div>
                @else
                    <span class="text-slate-400 italic">Sistem / Anonymous</span>
                @endif
            </div>
            <div>
                <span class="text-slate-400 block font-semibold mb-0.5">Objek Model Terkait</span>
                <span class="font-mono font-bold text-slate-800 text-sm block">{{ $auditLog->auditable_type }}</span>
                <span class="text-slate-500 font-mono">Primary Key (ID): #{{ $auditLog->auditable_id }}</span>
            </div>
            @if($auditLog->ip_address)
                <div>
                    <span class="text-slate-400 block font-semibold mb-0.5">Alamat IP Klien</span>
                    <span class="font-mono text-slate-700">{{ $auditLog->ip_address }}</span>
                </div>
            @endif
            @if($auditLog->user_agent)
                <div>
                    <span class="text-slate-400 block font-semibold mb-0.5">User-Agent / Peramban</span>
                    <span class="text-slate-600 truncate block text-[11px]" title="{{ $auditLog->user_agent }}">{{ $auditLog->user_agent }}</span>
                </div>
            @endif
        </div>
    </div>

    <!-- Perbandingan Snapshot Nilai (Diff) -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
            <h2 class="text-xs font-bold text-slate-700 uppercase tracking-wider">
                Komparasi Perubahan Nilai (Old vs New Snapshot)
            </h2>
            <span class="text-xs text-slate-400">JSON Attributes</span>
        </div>

        @php
            $old = $auditLog->old_values ?? [];
            $new = $auditLog->new_values ?? [];
            $allKeys = array_unique(array_merge(array_keys($old), array_keys($new)));
        @endphp

        @if(count($allKeys) > 0)
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 bg-slate-100/75 text-slate-600 font-semibold uppercase">
                            <th class="py-2.5 px-4 w-1/4">Nama Atribut / Kolom</th>
                            <th class="py-2.5 px-4 w-3/8 text-rose-800 bg-rose-50/50">Nilai Sebelum (Old Value)</th>
                            <th class="py-2.5 px-4 w-3/8 text-emerald-800 bg-emerald-50/50">Nilai Sesudah (New Value)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-mono">
                        @foreach($allKeys as $key)
                            @php
                                $valOld = $old[$key] ?? null;
                                $valNew = $new[$key] ?? null;
                                $isChanged = $valOld !== $valNew;
                            @endphp
                            <tr class="{{ $isChanged ? 'bg-amber-50/20' : '' }} hover:bg-slate-50/75 transition">
                                <td class="py-2.5 px-4 font-bold text-slate-800 font-sans">
                                    {{ $key }}
                                    @if($isChanged)
                                        <span class="ml-1 text-[10px] text-amber-600 font-mono font-bold">&#9679; diubah</span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-4 text-slate-600 bg-rose-50/25">
                                    @if(is_null($valOld))
                                        <span class="text-slate-300 italic">null</span>
                                    @elseif(is_array($valOld))
                                        <pre class="text-[11px] leading-tight text-slate-600">{{ json_encode($valOld, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                                    @elseif(is_bool($valOld))
                                        <span class="font-bold {{ $valOld ? 'text-emerald-600' : 'text-rose-600' }}">{{ $valOld ? 'true' : 'false' }}</span>
                                    @else
                                        {{ (string) $valOld }}
                                    @endif
                                </td>
                                <td class="py-2.5 px-4 text-slate-800 bg-emerald-50/25 font-semibold">
                                    @if(is_null($valNew))
                                        <span class="text-slate-300 italic">null</span>
                                    @elseif(is_array($valNew))
                                        <pre class="text-[11px] leading-tight text-slate-800">{{ json_encode($valNew, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                                    @elseif(is_bool($valNew))
                                        <span class="font-bold {{ $valNew ? 'text-emerald-600' : 'text-rose-600' }}">{{ $valNew ? 'true' : 'false' }}</span>
                                    @else
                                        {{ (string) $valNew }}
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="p-8 text-center text-slate-400 text-xs">
                Tidak ada data perubahan atribut tersimpan untuk entri log ini.
            </div>
        @endif
    </div>
</div>
@endsection
