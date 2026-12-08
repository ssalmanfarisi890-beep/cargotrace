@extends('layouts.app')

@section('title', 'Exception File - #EX-' . str_pad($exception->id, 4, '0', STR_PAD_LEFT))

@section('content')
<div class="space-y-6 max-w-4xl mx-auto">
    <!-- Tombol Kembali & Judul Halaman -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            @if(Auth::user()->isAdmin() || Auth::user()->isOperator())
                <a href="{{ route('exceptions.index') }}" class="inline-flex items-center text-xs font-semibold text-[#0B1F3A] hover:text-[#C59B27] transition mb-2">
                    &larr; Kembali ke Direktori Kendala
                </a>
            @else
                <a href="{{ route('shipments.show', $exception->shipment_id) }}" class="inline-flex items-center text-xs font-semibold text-[#0B1F3A] hover:text-[#C59B27] transition mb-2">
                    &larr; Kembali ke Pengiriman {{ $exception->shipment->tracking_number }}
                </a>
            @endif

            <div class="flex items-center space-x-3">
                <h1 class="text-2xl font-extrabold text-slate-900 font-mono tracking-tight">
                    #EX-{{ str_pad($exception->id, 4, '0', STR_PAD_LEFT) }}
                </h1>
                @php
                    $statusBadge = match($exception->status->value) {
                        'OPEN' => 'bg-rose-100 text-rose-800 border-rose-200',
                        'INVESTIGATING' => 'bg-amber-100 text-amber-800 border-amber-200',
                        'RESOLVED' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                        default => 'bg-slate-100 text-slate-800 border-slate-200',
                    };

                    $sevBadge = match($exception->severity->value) {
                        'HIGH' => 'bg-rose-50 text-rose-700 border-rose-200',
                        'MEDIUM' => 'bg-orange-50 text-orange-700 border-orange-200',
                        'LOW' => 'bg-amber-50 text-amber-700 border-amber-200',
                        default => 'bg-slate-50 text-slate-700 border-slate-200',
                    };
                @endphp
                <span class="inline-flex px-3 py-1 rounded-full text-xs font-bold border {{ $statusBadge }}">
                    {{ $exception->status->label() }}
                </span>
                <span class="inline-flex px-2.5 py-1 rounded-md text-xs font-semibold border {{ $sevBadge }}">
                    Severity: {{ $exception->severity->label() }}
                </span>
            </div>
            <p class="text-xs text-slate-500 mt-1">
                Kategori Insiden: <strong class="text-slate-800">{{ $exception->exception_type->label() }}</strong> &bull;
                Dilaporkan: <span class="font-mono">{{ $exception->created_at ? $exception->created_at->format('M d, Y H:i') : '-' }}</span>
            </p>
        </div>

        <div class="flex items-center space-x-2">
            <a href="{{ route('shipments.show', $exception->shipment_id) }}"
               class="inline-flex items-center px-3.5 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold shadow-sm transition">
                Buka Konsinyasi &rarr;
            </a>
        </div>
    </div>

    <!-- Kartu Ringkasan Pengiriman Terkait -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 space-y-4">
        <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500">Konteks Konsinyasi Terkait</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4 text-xs">
            <div>
                <span class="text-slate-400 block text-[10px] font-semibold uppercase">Nomor Resi Pelacakan</span>
                <a href="{{ route('shipments.show', $exception->shipment_id) }}" class="text-sm font-bold font-mono text-[#0B1F3A] hover:text-[#C59B27] hover:underline">
                    {{ $exception->shipment->tracking_number }}
                </a>
            </div>
            <div>
                <span class="text-slate-400 block text-[10px] font-semibold uppercase">Pelanggan</span>
                <span class="text-sm font-semibold text-slate-800 block">{{ $exception->shipment->customer->name }}</span>
                <span class="text-[11px] text-slate-400">{{ $exception->shipment->customer->email }}</span>
            </div>
            <div>
                <span class="text-slate-400 block text-[10px] font-semibold uppercase">Jalur Transit</span>
                <span class="font-medium text-slate-800 block">
                    {{ $exception->shipment->originLocation->city }} &rarr; {{ $exception->shipment->destinationLocation->city }}
                </span>
                <span class="text-[11px] text-slate-400">{{ $exception->shipment->carrier->name }}</span>
            </div>
            <div>
                <span class="text-slate-400 block text-[10px] font-semibold uppercase">Kondisi Jadwal Terkini</span>
                @if($exception->shipment->is_delayed)
                    <span class="font-bold text-rose-700 block">
                        Delayed (+{{ $exception->shipment->delay_hours }}h)
                    </span>
                    <span class="text-[11px] text-slate-500">ETA: {{ $exception->shipment->current_eta ? $exception->shipment->current_eta->format('M d, H:i') : '-' }}</span>
                @else
                    <span class="font-bold text-emerald-700 block">On Schedule</span>
                    <span class="text-[11px] text-slate-500">ETA: {{ $exception->shipment->current_eta ? $exception->shipment->current_eta->format('M d, H:i') : '-' }}</span>
                @endif
            </div>
        </div>
    </div>

    <!-- Berkas Dokumen Insiden Kargo -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 space-y-4">
        <h2 class="text-sm font-bold text-slate-900 border-b border-slate-100 pb-3">Catatan Pengamatan Insiden &amp; Log Peristiwa</h2>

        <!-- Deskripsi & Catatan Penanganan -->
        <div class="bg-slate-50 p-4 rounded-lg border border-slate-200 text-xs text-slate-800 font-sans whitespace-pre-line leading-relaxed">
            {{ $exception->description }}
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 text-xs border-t border-slate-100">
            <div>
                <span class="text-slate-400 text-[10px] uppercase font-semibold block">Logged By</span>
                <span class="font-medium text-slate-800">{{ $exception->creator?->name ?? 'System' }}</span>
                <span class="text-slate-400 block text-[11px]">{{ $exception->created_at ? $exception->created_at->format('Y-m-d H:i:s') : '-' }}</span>
            </div>

            <div>
                <span class="text-slate-400 text-[10px] uppercase font-semibold block">Resolution Status</span>
                @if($exception->status->value === 'RESOLVED')
                    <span class="font-bold text-emerald-700">Resolved by {{ $exception->resolver?->name ?? 'Operator' }}</span>
                    <span class="text-slate-400 block text-[11px]">{{ $exception->resolved_at ? $exception->resolved_at->format('Y-m-d H:i:s') : '-' }}</span>
                @else
                    <span class="font-semibold text-rose-700">Incident Active &bull; Awaiting Resolution</span>
                @endif
            </div>
        </div>
    </div>

    <!-- Formulir Pembaruan Status & Resolusi Kendala (Khusus Admin & Operator, selama belum RESOLVED) -->
    @can('update', $exception)
        @php
            $allowedNext = $exception->status->allowedTransitions();
        @endphp

        @if(count($allowedNext) > 0)
            <div class="bg-[#0B1F3A]/5 rounded-xl border border-[#0B1F3A]/15 p-6 space-y-4">
                <div class="flex items-center space-x-2">
                    <span class="w-2 h-2 rounded-full bg-[#C59B27]"></span>
                    <h3 class="text-sm font-bold text-slate-900">Advance Exception Lifecycle</h3>
                </div>
                <p class="text-xs text-slate-500">
                    Current Status: <strong class="text-slate-800">{{ $exception->status->label() }}</strong>.
                    Transition status and append operational resolution findings.
                </p>

                <form action="{{ route('exceptions.update', $exception) }}" method="POST" class="space-y-4">
                    @csrf
                    @method('PATCH')

                    <div>
                        <label for="status" class="block text-xs font-semibold text-slate-700 mb-1">
                            Next Lifecycle Status <span class="text-rose-500">*</span>
                        </label>
                        <select name="status" id="status" required
                                class="w-full text-xs rounded-lg border border-slate-300 py-2 px-3 bg-white focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27] @error('status') border-rose-400 @enderror">
                            @foreach($allowedNext as $nextStatus)
                                <option value="{{ $nextStatus->value }}" {{ old('status') === $nextStatus->value ? 'selected' : '' }}>
                                    {{ $nextStatus->label() }}
                                </option>
                            @endforeach
                        </select>
                        @error('status')
                            <p class="text-rose-600 text-[11px] mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="notes" class="block text-xs font-semibold text-slate-700 mb-1">
                            Operational Notes / Resolution Summary
                        </label>
                        <textarea name="notes" id="notes" rows="3" maxlength="1000"
                                  placeholder="Document inspection outcome, customs release clearance number, corrective action taken, or root cause analysis..."
                                  class="w-full text-xs rounded-lg border border-slate-300 p-2.5 bg-white focus:ring-2 focus:ring-[#C59B27] focus:border-[#C59B27] @error('notes') border-rose-400 @enderror">{{ old('notes') }}</textarea>
                        <p class="text-[11px] text-slate-400 mt-1">Notes will be chronologically stamped into the incident dossier.</p>
                        @error('notes')
                            <p class="text-rose-600 text-[11px] mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex justify-end pt-2">
                        <button type="submit"
                                class="inline-flex items-center px-4 py-2 rounded-lg bg-[#0B1F3A] hover:bg-[#122B4D] active:bg-[#08172C] text-white text-xs font-semibold shadow-xs border border-[#1E3A5F] transition">
                            Update Exception Lifecycle
                        </button>
                    </div>
                </form>
            </div>
        @endif
    @else
        @if($exception->status->value === 'RESOLVED')
            <div class="p-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-center space-x-2">
                <svg class="w-4 h-4 text-emerald-600 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                </svg>
                <span><strong>Incident Resolved:</strong> This exception was finalized and closed on {{ $exception->resolved_at ? $exception->resolved_at->format('M d, Y H:i') : '' }} by {{ $exception->resolver?->name ?? 'Authorized Personnel' }}. Incident history is locked for audit integrity.</span>
            </div>
        @endif
    @endcan
</div>
@endsection
