<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTrackingEventRequest;
use App\Http\Resources\TrackingEventResource;
use App\Models\Shipment;
use App\Services\TrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TrackingController extends Controller
{
    public function __construct(
        protected TrackingService $trackingService
    ) {}

    /**
     * Menampilkan semua riwayat pelacakan pengiriman secara berurutan waktu (kronologis).
     */
    public function index(Shipment $shipment): AnonymousResourceCollection
    {
        $this->authorize('view', $shipment);

        $events = $shipment->trackingEvents()
            ->with(['location', 'creator'])
            ->orderBy('event_timestamp', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        return TrackingEventResource::collection($events);
    }

    /**
     * Mencatat titik pantau (checkpoint) pelacakan baru pada pengiriman (khusus Admin & Operator).
     */
    public function store(StoreTrackingEventRequest $request, Shipment $shipment): JsonResponse
    {
        $this->authorize('addTrackingEvent', $shipment);

        $event = $this->trackingService->addEvent(
            $shipment,
            $request->validated(),
            $request->user()
        );

        $event->load(['location', 'creator']);

        return (new TrackingEventResource($event))
            ->response()
            ->setStatusCode(201);
    }
}
