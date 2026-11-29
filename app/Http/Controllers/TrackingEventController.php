<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTrackingEventRequest;
use App\Http\Requests\UpdateTrackingEventDescriptionRequest;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Services\TrackingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TrackingEventController extends Controller
{
    public function __construct(
        protected TrackingService $trackingService
    ) {}

    /**
     * Store a newly created tracking event on a shipment.
     * Accessible by ADMIN and OPERATOR via route middleware and policy check.
     */
    public function store(StoreTrackingEventRequest $request, Shipment $shipment): RedirectResponse
    {
        $this->authorize('addTrackingEvent', $shipment);

        $event = $this->trackingService->addEvent(
            $shipment,
            $request->validated(),
            $request->user()
        );

        return redirect()->route('shipments.show', $shipment)
            ->with('success', "Tracking checkpoint recorded: {$event->status->label()} at {$event->location_name}.");
    }

    /**
     * Update the description of a specific tracking event.
     * Restricted strictly to ADMIN to correct logs without tampering with timeline or status.
     */
    public function update(UpdateTrackingEventDescriptionRequest $request, TrackingEvent $trackingEvent): RedirectResponse
    {
        $this->authorize('manageTrackingEvent', Shipment::class);

        $this->trackingService->updateDescription(
            $trackingEvent,
            $request->validated('description'),
            $request->user()
        );

        return redirect()->route('shipments.show', $trackingEvent->shipment_id)
            ->with('success', 'Tracking event remarks updated successfully.');
    }

    /**
     * Quick search for a shipment by tracking number.
     * Enforces Customer Data Isolation: customers can only locate their own shipments.
     * Admin and Operator can look up any consignment.
     */
    public function track(Request $request): RedirectResponse
    {
        $trackingNumber = trim((string) (
            $request->input('tracking_number')
            ?? $request->input('search')
            ?? $request->input('q')
            ?? ''
        ));

        if ($trackingNumber === '') {
            return redirect()->back()->with('error', 'Please enter a valid consignment tracking number.');
        }

        $user = Auth::user();
        $query = Shipment::where('tracking_number', $trackingNumber);

        if ($user && $user->isCustomer()) {
            $query->where('customer_id', $user->id);
        }

        $shipment = $query->first();

        if (! $shipment) {
            return redirect()->back()
                ->with('error', "No shipment found matching tracking number '{$trackingNumber}'. Please verify your consignment reference.");
        }

        return redirect()->route('shipments.show', $shipment);
    }
}
