@extends('layouts.app')

@section('title', 'Pemberitahuan Sistem (Notifications)')

@section('content')
<div class="space-y-6 max-w-5xl mx-auto">
    <!-- Header Halaman -->
    <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-3">
                <h1 class="text-2xl font-bold text-slate-900">Pemberitahuan Sistem</h1>
                @if($unreadCount > 0)
                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-rose-100 text-rose-700 border border-rose-200">
                        {{ $unreadCount }} Belum Dibaca
                    </span>
                @else
                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-slate-100 text-slate-600 border border-slate-200">
                        Semua Telah Dibaca
                    </span>
                @endif
            </div>
            <p class="text-xs text-slate-500 mt-1">
                Peringatan otomatis sistem untuk pengiriman kargo baru, checkpoint rute, peringatan keterlambatan, dan kendala operasional.
            </p>
        </div>

        @if($unreadCount > 0)
            <div>
                <form action="{{ route('notifications.read-all') }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <button type="submit"
                            class="inline-flex items-center px-3.5 py-2 rounded-lg bg-[#0B1F3A] hover:bg-[#122B4D] active:bg-[#08172C] text-white text-xs font-semibold shadow-xs border border-[#1E3A5F] transition">
                        <svg class="w-4 h-4 mr-1.5 text-[#C59B27]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        Tandai Semua Telah Dibaca
                    </button>
                </form>
            </div>
        @endif
    </div>

    <!-- Daftar Notifikasi -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="divide-y divide-slate-100">
            @forelse($notifications as $notification)
                <div class="p-5 transition flex flex-col sm:flex-row sm:items-start justify-between gap-4 {{ $notification->is_read ? 'bg-white hover:bg-slate-50/50' : 'bg-slate-50/90 hover:bg-slate-100/80 border-l-4 border-[#0B1F3A]' }}">
                    <div class="space-y-1.5 flex-1">
                        <div class="flex items-center space-x-2">
                            @if(! $notification->is_read)
                                <span class="w-2 h-2 rounded-full bg-[#C59B27] inline-block flex-shrink-0" title="Unread"></span>
                            @endif
                            <h3 class="text-sm font-bold text-slate-900 leading-snug">
                                {{ $notification->title }}
                            </h3>
                        </div>

                        <p class="text-xs text-slate-600 leading-relaxed">
                            {{ $notification->message }}
                        </p>

                        <div class="flex flex-wrap items-center gap-3 pt-1 text-[11px] text-slate-400">
                            <span class="font-mono">
                                {{ $notification->created_at ? $notification->created_at->format('M d, Y H:i') : '' }}
                            </span>
                            <span>&bull;</span>
                            <span>
                                {{ $notification->created_at ? $notification->created_at->diffForHumans() : '' }}
                            </span>

                            @if($notification->shipment_id)
                                <span>&bull;</span>
                                <a href="{{ route('shipments.show', $notification->shipment_id) }}"
                                   class="inline-flex items-center text-[#0B1F3A] hover:text-[#C59B27] font-semibold">
                                    <span>View Shipment {{ $notification->shipment?->tracking_number ?? '#'.$notification->shipment_id }}</span>
                                    <svg class="w-3 h-3 ml-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                    </svg>
                                </a>
                            @endif
                        </div>
                    </div>

                    <!-- Aksi Notifikasi -->
                    <div class="flex items-center space-x-2 self-start sm:self-center">
                        @if(! $notification->is_read)
                            <form action="{{ route('notifications.read', $notification) }}" method="POST">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                        class="inline-flex items-center px-2.5 py-1.5 rounded text-xs font-medium text-slate-600 bg-white hover:bg-slate-100 border border-slate-200 shadow-sm transition">
                                    Tandai Dibaca
                                </button>
                            </form>
                        @else
                            <span class="text-[11px] text-slate-400 font-medium px-2 py-1 bg-slate-50 rounded">
                                Read
                            </span>
                        @endif
                    </div>
                </div>
            @empty
                <div class="p-12 text-center space-y-3.5 max-w-md mx-auto">
                    <div class="mx-auto w-14 h-14 rounded-full bg-[#0B1F3A]/5 border border-[#0B1F3A]/15 flex items-center justify-center text-[#0B1F3A] shadow-xs">
                        <svg class="w-7 h-7 text-[#0B1F3A]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Belum Ada Notifikasi Baru</h3>
                        <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                            Anda tidak memiliki pemberitahuan baru saat ini. Semua pembaruan operasional penting akan ditampilkan di sini.
                        </p>
                    </div>
                    @if(request()->has('filter'))
                        <div>
                            <a href="{{ route('notifications.index') }}"
                               class="inline-flex items-center px-3.5 py-1.5 rounded-lg text-xs font-semibold text-[#0B1F3A] bg-slate-100 hover:bg-[#0B1F3A] hover:text-white border border-slate-300 shadow-xs transition">
                                Tampilkan Semua Notifikasi
                            </a>
                        </div>
                    @endif
                </div>
            @endforelse
        </div>

        @if($notifications->hasPages())
            <div class="p-4 border-t border-slate-100 bg-slate-50">
                {{ $notifications->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
