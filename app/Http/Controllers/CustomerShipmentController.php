<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\Shipment;
use App\Services\EtaService;
use App\Services\ShipmentMapService;
use App\Services\WeatherService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerShipmentController extends Controller
{
    public function __construct(
        protected EtaService $etaService,
        protected ShipmentMapService $shipmentMapService,
        protected WeatherService $weatherService
    ) {}

    /**
     * Menampilkan pengiriman tertentu milik pelanggan yang sedang login.
     * Menerapkan isolasi data yang ketat melalui ShipmentPolicy.
     * Menggunakan tampilan detail kargo bertab terpadu.
     */
    public function show(Shipment $shipment): View
    {
        // Periksa kebijakan akses: hanya admin, operator, atau pelanggan pemilik kargo
        $this->authorize('view', $shipment);

        $this->etaService->syncShipmentDelay($shipment);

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

        // Ambil informasi cuaca terkini di lokasi terakhir yang diketahui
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
