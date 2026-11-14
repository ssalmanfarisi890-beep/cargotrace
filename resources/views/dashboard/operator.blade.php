@extends('layouts.app')

@section('title', 'Logistics Operator Dashboard')

@section('content')
<div class="space-y-6">
    <!-- Header banner -->
    <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-3">
                <h1 class="text-2xl font-bold text-slate-900">Logistics Operations Center</h1>
                <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-blue-100 text-blue-700 border border-blue-200">
                    Dispatch &amp; Operations
                </span>
            </div>
            <p class="text-sm text-slate-500 mt-1">Operational cargo dispatch, tracking status monitoring, and active exception oversight.</p>
        </div>
        <div class="text-xs text-slate-500 bg-slate-50 border border-slate-200 rounded-lg p-3">
            <span class="font-semibold text-slate-700 block">Logged-in Operator:</span>
            <span>{{ Auth::user()->name }} ({{ Auth::user()->email }})</span>
        </div>
    </div>

    <!-- Operational Statistics Grid -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <!-- Total Shipments -->
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Shipments</span>
            <div class="mt-2 flex items-baseline">
                <span class="text-3xl font-extrabold text-slate-900">{{ $stats['total_shipments'] }}</span>
                <span class="ml-2 text-xs text-slate-400">managed</span>
            </div>
        </div>

        <!-- In Transit -->
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">In Transit</span>
            <div class="mt-2 flex items-baseline">
                <span class="text-3xl font-extrabold text-blue-600">{{ $stats['in_transit'] }}</span>
                <span class="ml-2 text-xs text-slate-400">on route</span>
            </div>
        </div>

        <!-- Picked Up -->
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Picked Up</span>
            <div class="mt-2 flex items-baseline">
                <span class="text-3xl font-extrabold text-amber-600">{{ $stats['picked_up'] }}</span>
                <span class="ml-2 text-xs text-slate-400">at terminal</span>
            </div>
        </div>

        <!-- Open Exceptions -->
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Open Exceptions</span>
            <div class="mt-2 flex items-baseline">
                <span class="text-3xl font-extrabold {{ $stats['open_exceptions'] > 0 ? 'text-rose-600' : 'text-slate-900' }}">
                    {{ $stats['open_exceptions'] }}
                </span>
                <span class="ml-2 text-xs text-slate-400">requiring action</span>
            </div>
        </div>
    </div>

    <!-- Active Operational Shipments Table -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-base font-bold text-slate-900">Active Operational Cargo Lane</h2>
            <span class="text-xs text-slate-500">Live consignments (Booked, Picked Up, In Transit)</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <th class="py-3 px-6">Tracking #</th>
                        <th class="py-3 px-6">Customer</th>
                        <th class="py-3 px-6">Carrier</th>
                        <th class="py-3 px-6">Cargo Category</th>
                        <th class="py-3 px-6">Status</th>
                        <th class="py-3 px-6">Exceptions</th>
                        <th class="py-3 px-6">Current ETA</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 text-slate-700">
                    @forelse($operationalShipments as $shipment)
                        <tr class="hover:bg-slate-50/50 transition">
                            <td class="py-3.5 px-6 font-mono font-bold text-indigo-700">
                                {{ $shipment->tracking_number }}
                            </td>
                            <td class="py-3.5 px-6 font-medium text-slate-900">
                                {{ $shipment->customer->name }}
                            </td>
                            <td class="py-3.5 px-6">
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-800 text-xs font-semibold border border-slate-200">
                                    {{ $shipment->carrier->code }}
                                </span>
                            </td>
                            <td class="py-3.5 px-6 text-xs text-slate-600">
                                {{ $shipment->cargo_category }} ({{ number_format($shipment->total_weight, 2) }} kg)
                            </td>
                            <td class="py-3.5 px-6">
                                @php
                                    $statusBadge = match($shipment->current_status->value) {
                                        'IN_TRANSIT' => 'bg-blue-50 text-blue-700 border-blue-200',
                                        'PICKED_UP' => 'bg-amber-50 text-amber-700 border-amber-200',
                                        'BOOKED' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                                        default => 'bg-slate-50 text-slate-700 border-slate-200',
                                    };
                                @endphp
                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $statusBadge }}">
                                    {{ $shipment->current_status->label() }}
                                </span>
                            </td>
                            <td class="py-3.5 px-6 text-xs">
                                @if($shipment->exceptions->count() > 0)
                                    @php $firstEx = $shipment->exceptions->first(); @endphp
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold {{ $firstEx->status->value === 'OPEN' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800' }}">
                                        {{ $firstEx->exception_type->label() }} ({{ $firstEx->status->value }})
                                    </span>
                                @else
                                    <span class="text-slate-400">Clear</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-6 text-xs font-mono">
                                {{ $shipment->current_eta ? $shipment->current_eta->format('Y-m-d H:i') : '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-slate-500">
                                No active operational shipments at the moment.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
