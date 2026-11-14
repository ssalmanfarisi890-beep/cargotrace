@extends('layouts.app')

@section('title', 'Admin Dashboard')

@section('content')
<div class="space-y-6">
    <!-- Header banner -->
    <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-3">
                <h1 class="text-2xl font-bold text-slate-900">Administrator Console</h1>
                <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-purple-100 text-purple-700 border border-purple-200">
                    System Control
                </span>
            </div>
            <p class="text-sm text-slate-500 mt-1">Platform overview, database metrics, and cross-carrier statistics.</p>
        </div>
        <div class="text-xs text-slate-500 bg-slate-50 border border-slate-200 rounded-lg p-3">
            <span class="font-semibold text-slate-700 block">Logged-in Administrator:</span>
            <span>{{ Auth::user()->name }} ({{ Auth::user()->email }})</span>
        </div>
    </div>

    <!-- Real Statistics Grid -->
    <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
        <!-- Total Shipments -->
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Shipments</span>
            <div class="mt-2 flex items-baseline">
                <span class="text-3xl font-extrabold text-slate-900">{{ $stats['total_shipments'] }}</span>
                <span class="ml-2 text-xs text-slate-400">consignments</span>
            </div>
        </div>

        <!-- Total Carriers -->
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Active Carriers</span>
            <div class="mt-2 flex items-baseline">
                <span class="text-3xl font-extrabold text-indigo-600">{{ $stats['total_carriers'] }}</span>
                <span class="ml-2 text-xs text-slate-400">companies</span>
            </div>
        </div>

        <!-- Total Locations -->
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Global Hubs</span>
            <div class="mt-2 flex items-baseline">
                <span class="text-3xl font-extrabold text-blue-600">{{ $stats['total_locations'] }}</span>
                <span class="ml-2 text-xs text-slate-400">ports &amp; cities</span>
            </div>
        </div>

        <!-- Total Users -->
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Registered Users</span>
            <div class="mt-2 flex items-baseline">
                <span class="text-3xl font-extrabold text-emerald-600">{{ $stats['total_users'] }}</span>
                <span class="ml-2 text-xs text-slate-400">accounts</span>
            </div>
        </div>

        <!-- Open Exceptions -->
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm col-span-2 md:col-span-1">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Open Exceptions</span>
            <div class="mt-2 flex items-baseline">
                <span class="text-3xl font-extrabold {{ $stats['open_exceptions'] > 0 ? 'text-rose-600' : 'text-slate-900' }}">
                    {{ $stats['open_exceptions'] }}
                </span>
                <span class="ml-2 text-xs text-slate-400">incidents</span>
            </div>
        </div>
    </div>

    <!-- Recent System-Wide Shipments Table -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-base font-bold text-slate-900">Recent Global Shipments</h2>
            <span class="text-xs text-slate-500">Live platform consignments</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <th class="py-3 px-6">Tracking Number</th>
                        <th class="py-3 px-6">Customer</th>
                        <th class="py-3 px-6">Carrier</th>
                        <th class="py-3 px-6">Route</th>
                        <th class="py-3 px-6">Status</th>
                        <th class="py-3 px-6">Delay Metrics</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 text-slate-700">
                    @forelse($recentShipments as $shipment)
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
                                {{ $shipment->originLocation->city }} &rarr; {{ $shipment->destinationLocation->city }}
                            </td>
                            <td class="py-3.5 px-6">
                                @php
                                    $statusBadge = match($shipment->current_status->value) {
                                        'DELIVERED' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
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
                                @if($shipment->is_delayed)
                                    <span class="inline-flex items-center text-rose-700 font-semibold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500 mr-1.5"></span>
                                        +{{ $shipment->delay_hours }}h ({{ $shipment->delay_severity->label() }})
                                    </span>
                                @else
                                    <span class="inline-flex items-center text-emerald-700 font-medium">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5"></span>
                                        On Schedule
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-500">
                                No shipments found in database.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
