<?php

namespace App\Services;

use App\Enums\ShipmentStatus;
use App\Models\Carrier;
use App\Models\Shipment;

class ShipmentMapService
{
    /**
     * Menyusun data geografis terstruktur dan tervalidasi untuk visualisasi peta Leaflet.
     *
     * @return array{
     *     has_map_data: bool,
     *     tracking_number: string,
     *     current_status: array{value: string, label: string},
     *     origin: array|null,
     *     destination: array|null,
     *     events: array<int, array>,
     *     latest_location: array|null,
     *     skipped_events_count: int,
     *     polyline_coordinates: array<int, array{0: float, 1: float}>,
     *     bounds_points: array<int, array{0: float, 1: float}>,
     *     carrier_mode: string,
     *     carrier_name: string|null,
     *     carrier_code: string|null,
     *     estimated_distance_km: int|null,
     *     progress_percentage: int,
     *     transit_route_coordinates: array<int, array{0: float, 1: float}>
     * }
     */
    public function buildMapData(Shipment $shipment): array
    {
        // Pastikan relasi yang diperlukan telah dimuat secara kronologis
        $shipment->loadMissing([
            'carrier',
            'originLocation',
            'destinationLocation',
            'trackingEvents' => fn ($query) => $query->orderBy('event_timestamp', 'asc')->orderBy('id', 'asc'),
        ]);

        // 1. Validasi koordinat Lokasi Asal (Origin)
        $origin = null;
        $originValid = false;
        if ($shipment->originLocation) {
            $originValid = $this->isValidCoordinate(
                $shipment->originLocation->latitude,
                $shipment->originLocation->longitude
            );

            $originFacility = $this->detectFacilityType($shipment->originLocation->name);

            $origin = [
                'name' => $shipment->originLocation->name,
                'city' => $shipment->originLocation->city,
                'country' => $shipment->originLocation->country,
                'latitude' => $originValid ? (float) $shipment->originLocation->latitude : null,
                'longitude' => $originValid ? (float) $shipment->originLocation->longitude : null,
                'facility_type' => $originFacility['type'],
                'facility_icon' => $originFacility['icon'],
                'is_valid' => $originValid,
            ];
        }

        // 2. Validasi koordinat Lokasi Tujuan (Destination)
        $destination = null;
        $destinationValid = false;
        if ($shipment->destinationLocation) {
            $destinationValid = $this->isValidCoordinate(
                $shipment->destinationLocation->latitude,
                $shipment->destinationLocation->longitude
            );

            $destFacility = $this->detectFacilityType($shipment->destinationLocation->name);

            $destination = [
                'name' => $shipment->destinationLocation->name,
                'city' => $shipment->destinationLocation->city,
                'country' => $shipment->destinationLocation->country,
                'latitude' => $destinationValid ? (float) $shipment->destinationLocation->latitude : null,
                'longitude' => $destinationValid ? (float) $shipment->destinationLocation->longitude : null,
                'facility_type' => $destFacility['type'],
                'facility_icon' => $destFacility['icon'],
                'is_valid' => $destinationValid,
            ];
        }

        // 3. Proses riwayat checkpoint pelacakan secara kronologis
        $events = $shipment->trackingEvents->sortBy([
            ['event_timestamp', 'asc'],
            ['id', 'asc'],
        ]);

        $validEvents = [];
        $skippedEventsCount = 0;

        foreach ($events as $event) {
            if ($this->isValidCoordinate($event->latitude, $event->longitude)) {
                $statusValue = $event->status instanceof ShipmentStatus
                    ? $event->status->value
                    : (string) $event->status;

                $statusLabel = $event->status instanceof ShipmentStatus
                    ? $event->status->label()
                    : (string) $event->status;

                $eventFacility = $this->detectFacilityType($event->location_name ?? '');

                $validEvents[] = [
                    'id' => $event->id,
                    'location_name' => $event->location_name ?? 'Checkpoint',
                    'status' => [
                        'value' => $statusValue,
                        'label' => $statusLabel,
                    ],
                    'event_timestamp' => $event->event_timestamp ? $event->event_timestamp->format('Y-m-d H:i') : null,
                    'description' => $event->description ?? '',
                    'latitude' => (float) $event->latitude,
                    'longitude' => (float) $event->longitude,
                    'facility_type' => $eventFacility['type'],
                    'facility_icon' => $eventFacility['icon'],
                ];
            } else {
                $skippedEventsCount++;
            }
        }

        // 4. Tentukan Lokasi Terkini / Posisi Terakhir Kargo
        $latestLocation = null;
        if (count($validEvents) > 0) {
            $latestEvent = end($validEvents);
            $latestLocation = [
                'type' => 'event',
                'title' => 'Last Known Location',
                'location_name' => $latestEvent['location_name'],
                'status' => $latestEvent['status'],
                'event_timestamp' => $latestEvent['event_timestamp'],
                'description' => $latestEvent['description'],
                'latitude' => $latestEvent['latitude'],
                'longitude' => $latestEvent['longitude'],
                'facility_type' => $latestEvent['facility_type'] ?? 'Transit Facility',
                'facility_icon' => $latestEvent['facility_icon'] ?? 'ship',
                'is_origin_fallback' => false,
            ];
        } elseif ($originValid) {
            // Gunakan hub asal sebagai cadangan jika belum ada koordinat checkpoint yang valid
            $latestLocation = [
                'type' => 'origin',
                'title' => 'Origin Hub (Awaiting Transit)',
                'location_name' => trim(($shipment->originLocation->city ? $shipment->originLocation->city . ' - ' : '') . $shipment->originLocation->name),
                'status' => [
                    'value' => $shipment->current_status->value,
                    'label' => $shipment->current_status->label(),
                ],
                'event_timestamp' => $shipment->expected_departure ? $shipment->expected_departure->format('Y-m-d H:i') : null,
                'description' => 'Consignment registered at origin facility. En-route tracking checkpoints pending.',
                'latitude' => (float) $shipment->originLocation->latitude,
                'longitude' => (float) $shipment->originLocation->longitude,
                'facility_type' => $origin['facility_type'] ?? 'Origin Terminal',
                'facility_icon' => $origin['facility_icon'] ?? 'anchor',
                'is_origin_fallback' => true,
            ];
        }

        // 5. Tandai apakah peta memiliki koordinat geografis yang valid
        $hasMapData = count($validEvents) > 0 || $originValid || $destinationValid;

        // 6. Koordinat Polyline: garis berurutan dari titik-titik checkpoint yang valid
        $polylineCoordinates = array_values(array_map(
            fn (array $e) => [$e['latitude'], $e['longitude']],
            $validEvents
        ));

        // 7. Koordinat Rute Transit: Jalur lengkap Asal -> Checkpoint -> Tujuan
        $transitRouteCoordinates = [];
        if ($originValid) {
            $transitRouteCoordinates[] = [$origin['latitude'], $origin['longitude']];
        }
        foreach ($validEvents as $e) {
            $coord = [$e['latitude'], $e['longitude']];
            // Hindari koordinat berturut-turut yang duplikat
            $last = end($transitRouteCoordinates);
            if (! $last || $last[0] !== $coord[0] || $last[1] !== $coord[1]) {
                $transitRouteCoordinates[] = $coord;
            }
        }
        if ($destinationValid) {
            $destCoord = [$destination['latitude'], $destination['longitude']];
            $last = end($transitRouteCoordinates);
            if (! $last || $last[0] !== $destCoord[0] || $last[1] !== $destCoord[1]) {
                $transitRouteCoordinates[] = $destCoord;
            }
        }

        // 8. Titik pembatas (bounds) untuk menyesuaikan fokus kamera peta
        $boundsPoints = [];
        if ($originValid) {
            $boundsPoints[] = [$origin['latitude'], $origin['longitude']];
        }
        foreach ($validEvents as $e) {
            $boundsPoints[] = [$e['latitude'], $e['longitude']];
        }
        if ($destinationValid) {
            $boundsPoints[] = [$destination['latitude'], $destination['longitude']];
        }

        // 9. Moda transportasi kurir dan estimasi jarak tempuh
        $carrierMode = $this->detectCarrierMode($shipment->carrier);
        $distanceKm = null;
        if ($originValid && $destinationValid) {
            $distanceKm = $this->calculateHaversineDistance(
                $origin['latitude'],
                $origin['longitude'],
                $destination['latitude'],
                $destination['longitude']
            );
        }

        // 10. Persentase progres operasional berdasarkan status dan milestone
        $progressPct = match ($shipment->current_status->value) {
            'DELIVERED' => 100,
            'IN_TRANSIT' => 65,
            'PICKED_UP' => 35,
            'BOOKED' => 15,
            default => 5,
        };

        $cartoKey = config('cargotrace.maps.carto_key');

        return [
            'has_map_data' => $hasMapData,
            'tracking_number' => $shipment->tracking_number,
            'current_status' => [
                'value' => $shipment->current_status->value,
                'label' => $shipment->current_status->label(),
            ],
            'origin' => $origin,
            'destination' => $destination,
            'events' => $validEvents,
            'latest_location' => $latestLocation,
            'skipped_events_count' => $skippedEventsCount,
            'polyline_coordinates' => $polylineCoordinates,
            'bounds_points' => array_values($boundsPoints),
            'carrier_mode' => $carrierMode,
            'carrier_name' => $shipment->carrier?->name,
            'carrier_code' => $shipment->carrier?->code,
            'estimated_distance_km' => $distanceKm,
            'progress_percentage' => $progressPct,
            'transit_route_coordinates' => $transitRouteCoordinates,
            'carto_key' => $cartoKey,
            'has_carto_key' => ! empty($cartoKey),
        ];
    }

    /**
     * Memvalidasi apakah nilai koordinat berada dalam batas bola bumi standar GPS.
     */
    public function isValidCoordinate(mixed $latitude, mixed $longitude): bool
    {
        if ($latitude === null || $longitude === null) {
            return false;
        }

        if (! is_numeric($latitude) || ! is_numeric($longitude)) {
            return false;
        }

        $lat = (float) $latitude;
        $lng = (float) $longitude;

        return $lat >= -90.0 && $lat <= 90.0 && $lng >= -180.0 && $lng <= 180.0;
    }

    /**
     * Mengklasifikasikan jenis fasilitas logistik dan menentukan ikon UI yang sesuai.
     */
    public function detectFacilityType(string $name): array
    {
        $lower = strtolower($name);

        if (str_contains($lower, 'port') || str_contains($lower, 'pelabuhan') || str_contains($lower, 'tanjung') ||
            str_contains($lower, 'berth') || str_contains($lower, 'anchorage') || str_contains($lower, 'wharf') ||
            str_contains($lower, 'strait') || str_contains($lower, 'sea') || str_contains($lower, 'maritime') ||
            str_contains($lower, 'laem chabang') || str_contains($lower, 'klang')) {
            return [
                'type' => 'Seaport / Marine Terminal',
                'category' => 'seaport',
                'icon' => 'ship',
            ];
        }

        if (str_contains($lower, 'air') || str_contains($lower, 'changi') || str_contains($lower, 'soekarno') ||
            str_contains($lower, 'airport') || str_contains($lower, 'bandara') || str_contains($lower, 'flight') ||
            str_contains($lower, 'apron')) {
            return [
                'type' => 'Air Freight & Cargo Terminal',
                'category' => 'airport',
                'icon' => 'plane',
            ];
        }

        if (str_contains($lower, 'yard') || str_contains($lower, 'depo') || str_contains($lower, 'warehouse') ||
            str_contains($lower, 'gudang') || str_contains($lower, 'distribution') || str_contains($lower, 'hub') ||
            str_contains($lower, 'logistics')) {
            return [
                'type' => 'Logistics Hub & Depo',
                'category' => 'hub',
                'icon' => 'truck',
            ];
        }

        return [
            'type' => 'Logistics Facility',
            'category' => 'facility',
            'icon' => 'building',
        ];
    }

    /**
     * Mendeteksi moda transportasi utama kurir ekspedisi.
     */
    public function detectCarrierMode(?Carrier $carrier): string
    {
        if (! $carrier) {
            return 'MULTIMODAL';
        }

        $text = strtolower($carrier->type . ' ' . $carrier->name);

        if (str_contains($text, 'ocean') || str_contains($text, 'sea') || str_contains($text, 'maritime')) {
            return 'SEA';
        }

        if (str_contains($text, 'air') || str_contains($text, 'flight') || str_contains($text, 'express air')) {
            return 'AIR';
        }

        if (str_contains($text, 'truck') || str_contains($text, 'land') || str_contains($text, 'rail')) {
            return 'LAND';
        }

        return 'MULTIMODAL';
    }

    /**
     * Menghitung jarak lingkaran besar antara dua koordinat GPS dengan rumus Haversine (km).
     */
    public function calculateHaversineDistance(float $lat1, float $lon1, float $lat2, float $lon2): int
    {
        $earthRadiusKm = 6371.0;

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2) +
            cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
            sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return (int) round($earthRadiusKm * $c);
    }
}
