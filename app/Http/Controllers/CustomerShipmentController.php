<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\Shipment;
use App\Services\ShipmentMapService;
use App\Services\WeatherService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerShipmentController extends Controller
{
    public function __construct(
        protected ShipmentMapService $shipmentMapService,
        protected WeatherService $weatherService
    ) {}

    /**
     * Display a specific shipment for the authenticated customer.
     * Enforces strict data isolation via ShipmentPolicy.
     * Uses the unified modern tabbed shipment detail view.
     */
    public function show(Shipment $shipment): View
    {
        // Enforce policy check: only admin, operator, or the owning customer
        $this->authorize('view', $shipment);

        $shipment->load([
            'customer',
            'carrier',
            'originLocation',
            'destinationLocation',
            'items',
            'trackingEvents' => fn ($query) => $query->orderBy('event_timestamp', 'asc')->orderBy('id', 'asc'),
            'trackingEvents.location',
            'trackingEvents.creator',
            'exceptions.creator',
            'exceptions.resolver',
        ]);

        $locations = Location::orderBy('city')->get();
        $mapData = $this->shipmentMapService->buildMapData($shipment);

        // Fetch real-time weather at latest known location
        $weatherLat = $mapData['latest_location']['latitude'] ?? null;
        $weatherLng = $mapData['latest_location']['longitude'] ?? null;
        $weatherLocationName = $mapData['latest_location']['location_name'] ?? null;

        $weather = $this->weatherService->getWeatherForCoordinates(
            $weatherLat,
            $weatherLng,
            $weatherLocationName
        );

        return view('shipments.show', compact('shipment', 'locations', 'mapData', 'weather'));
    }
}
