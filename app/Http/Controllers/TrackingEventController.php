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
     * Menyimpan riwayat titik pantau (tracking event) baru pada kargo.
     * Dapat diakses oleh ADMIN dan OPERATOR melalui middleware dan pengecekan policy.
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
     * Memperbarui deskripsi pada titik pantau pelacakan tertentu.
     * Dibatasi ketat hanya untuk ADMIN untuk koreksi log tanpa mengubah kronologi atau status.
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
     * Pencarian cepat pengiriman berdasarkan nomor resi.
     * Menerapkan Isolasi Data Pelanggan: pelanggan hanya dapat menemukan kargo miliknya.
     * Admin dan Operator dapat mencari pengiriman kargo mana pun.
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
