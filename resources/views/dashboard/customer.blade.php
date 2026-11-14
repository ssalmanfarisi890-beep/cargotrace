@extends('layouts.app')

@section('title', 'Customer Portal - My Shipments')

@section('content')
<div class="space-y-6">
    <!-- Header banner with Customer Info -->
    <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-3">
                <h1 class="text-2xl font-bold text-slate-900">Customer Cargo Portal</h1>
                <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-emerald-100 text-emerald-700 border border-emerald-200">
                    Isolated Customer Workspace
                </span>
            </div>
            <p class="text-sm text-slate-500 mt-1">Real-time tracking and consignment status for your organization's bookings.</p>
        </div>
        <div class="text-xs text-slate-500 bg-slate-50 border border-slate-200 rounded-lg p-3">
            <span class="font-semibold text-slate-700 block">Customer Account:</span>
            <span class="text-slate-900 font-medium">{{ $user->name }}</span>
            <span class="block text-slate-400">{{ $user->email }}</span>
        </div>
    </div>

    <!-- Customer Statistics Cards -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Your Total Shipments</span>
            <div class="mt-2 flex items-baseline">
                <span class="text-3xl font-extrabold text-slate-900">{{ $stats['total_shipments'] }}</span>
                <span class="ml-2 text-xs text-slate-400">consignments</span>
            </div>
        </div>

        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Active En Route</span>
            <div class="mt-2 flex items-baseline">
                <span class="text-3xl font-extrabold text-blue-600">{{ $stats['active_shipments'] }}</span>
                <span class="ml-2 text-xs text-slate-400">in transit / booked</span>
            </div>
        </div>

        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Delivered</span>
            <div class="mt-2 flex items-baseline">
                <span class="text-3xl font-extrabold text-emerald-600">{{ $stats['delivered_shipments'] }}</span>
                <span class="ml-2 text-xs text-slate-400">completed</span>
            </div>
        </div>

        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Delayed Alerts</span>
            <div class="mt-2 flex items-baseline">
                <span class="text-3xl font-extrabold {{ $stats['delayed_shipments'] > 0 ? 'text-rose-600' : 'text-slate-900' }}">
                    {{ $stats['delayed_shipments'] }}
                </span>
                <span class="ml-2 text-xs text-slate-400">flagged</span>
            </div>
        </div>
    </div>

    <!-- Customer Shipments Table (Strictly isolated by customer_id) -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-base font-bold text-slate-900">Your Consignment Portfolio</h2>
            <span class="text-xs text-slate-500">Filtered strictly by account ID: {{ $user->id }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <th class="py-3 px-6">Tracking Number</th>
                        <th class="py-3 px-6">Carrier</th>
                        <th class="py-3 px-6">Route</th>
                        <th class="py-3 px-6">Status</th>
                        <th class="py-3 px-6">Delay Condition</th>
                        <th class="py-3 px-6">Estimated Arrival</th>
                        <th class="py-3 px-6 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 text-slate-700">
                    @forelse($shipments as $shipment)
                        <tr class="hover:bg-slate-50/50 transition">
                            <td class="py-3.5 px-6 font-mono font-bold text-indigo-700">
                                <a href="{{ route('customer.shipments.show', $shipment) }}" class="hover:underline">
                                    {{ $shipment->tracking_number }}
                                </a>
                            </td>
                            <td class="py-3.5 px-6">
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-800 text-xs font-semibold border border-slate-200">
                                    {{ $shipment->carrier->name }} ({{ $shipment->carrier->code }})
                                </span>
                            </td>
                            <td class="py-3.5 px-6 text-xs text-slate-600">
                                <span class="font-medium text-slate-800">{{ $shipment->originLocation->city }}</span>
                                &rarr;
                                <span class="font-medium text-slate-800">{{ $shipment->destinationLocation->city }}</span>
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
                            <td class="py-3.5 px-6 text-xs font-mono">
                                {{ $shipment->current_eta ? $shipment->current_eta->format('M d, Y H:i') : '-' }}
                            </td>
                            <td class="py-3.5 px-6 text-right">
                                <a href="{{ route('customer.shipments.show', $shipment) }}"
                                    class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-semibold text-indigo-600 bg-indigo-50 hover:bg-indigo-100 transition">
                                    View Details &rarr;
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-slate-500">
                                You currently have no shipments booked under this account.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
