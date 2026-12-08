<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreShipmentRequest;
use App\Http\Requests\UpdateShipmentRequest;
use App\Http\Resources\ShipmentResource;
use App\Models\Shipment;
use App\Services\EtaService;
use App\Services\ShipmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ShipmentController extends Controller
{
    public function __construct(
        protected ShipmentService $shipmentService,
        protected EtaService $etaService
    ) {}

    /**
     * Menampilkan daftar pengiriman kargo berpaginasi dengan pencarian, filter, dan isolasi data Pelanggan.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Shipment::class);

        $this->etaService->syncOverdueShipments();

        $user = $request->user();

        // 1. Query utama dengan eager loading relasi
        $query = Shipment::with([
            'customer',
            'carrier',
            'originLocation',
            'destinationLocation',
            'items',
        ]);

        // 2. Isolasi Data Pelanggan yang ketat
        if ($user->isCustomer()) {
            $query->where('customer_id', $user->id);
        }

        // 3. Pencarian berdasarkan nomor resi (tracking_number)
        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where('tracking_number', 'like', "%{$search}%");
        }

        // 4. Filter berdasarkan berbagai kriteria
        if ($request->filled('status')) {
            $query->where('current_status', $request->input('status'));
        }

        if ($request->filled('carrier_id')) {
            $query->where('carrier_id', $request->input('carrier_id'));
        }

        if ($request->filled('origin_location_id')) {
            $query->where('origin_location_id', $request->input('origin_location_id'));
        }

        if ($request->filled('destination_location_id')) {
            $query->where('destination_location_id', $request->input('destination_location_id'));
        }

        if ($request->filled('is_delayed')) {
            $query->where('is_delayed', filter_var($request->input('is_delayed'), FILTER_VALIDATE_BOOLEAN));
        }

        // 5. Pengurutan data (sorting)
        $sortOrder = $request->input('sort') === 'oldest' ? 'asc' : 'desc';
        $query->orderBy('created_at', $sortOrder);

        // 6. Pembagian halaman (pagination)
        $perPage = min(50, max(5, (int) $request->input('per_page', 10)));
        $shipments = $query->paginate($perPage);

        return ShipmentResource::collection($shipments);
    }

    /**
     * Menyimpan pengiriman kargo baru melalui API (khusus Admin & Operator).
     */
    public function store(StoreShipmentRequest $request): JsonResponse
    {
        $this->authorize('create', Shipment::class);

        $validated = $request->validated();
        $items = $validated['items'];
        unset($validated['items']);

        $shipment = $this->shipmentService->createShipment($validated, $items);

        $shipment->load([
            'customer',
            'carrier',
            'originLocation',
            'destinationLocation',
            'items',
        ]);

        return (new ShipmentResource($shipment))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Menampilkan detail pengiriman tertentu (diatur oleh policy pengiriman).
     */
    public function show(Shipment $shipment): ShipmentResource
    {
        $this->authorize('view', $shipment);

        $this->etaService->syncShipmentDelay($shipment);

        $shipment->load([
            'customer',
            'carrier',
            'originLocation',
            'destinationLocation',
            'items',
            'trackingEvents' => fn ($q) => $q->orderBy('event_timestamp', 'asc')->orderBy('id', 'asc'),
            'trackingEvents.location',
            'trackingEvents.creator',
            'exceptions.creator',
            'exceptions.resolver',
        ]);

        return new ShipmentResource($shipment);
    }

    /**
     * Memperbarui data pengiriman (khusus Admin & Operator; ditolak jika sudah DELIVERED).
     */
    public function update(UpdateShipmentRequest $request, Shipment $shipment): ShipmentResource
    {
        $this->authorize('update', $shipment);

        $validated = $request->validated();
        $items = $validated['items'] ?? null;
        unset($validated['items']);

        $updated = $this->shipmentService->updateShipment($shipment, $validated, $items);

        $updated->load([
            'customer',
            'carrier',
            'originLocation',
            'destinationLocation',
            'items',
        ]);

        return new ShipmentResource($updated);
    }

    /**
     * Menghapus data pengiriman (khusus Admin & Operator; hanya jika berstatus CREATED).
     */
    public function destroy(Shipment $shipment): JsonResponse
    {
        $this->authorize('delete', $shipment);

        $trackingNumber = $shipment->tracking_number;
        $this->shipmentService->deleteShipment($shipment);

        return response()->json([
            'message' => "Shipment {$trackingNumber} deleted successfully.",
        ]);
    }
}
