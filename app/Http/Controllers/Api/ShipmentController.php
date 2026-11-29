<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreShipmentRequest;
use App\Http\Requests\UpdateShipmentRequest;
use App\Http\Resources\ShipmentResource;
use App\Models\Shipment;
use App\Services\ShipmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ShipmentController extends Controller
{
    public function __construct(
        protected ShipmentService $shipmentService
    ) {}

    /**
     * Display a paginated listing of shipments with search, filtering, and Customer isolation.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Shipment::class);

        $user = $request->user();

        // 1. Root query with eager loads
        $query = Shipment::with([
            'customer',
            'carrier',
            'originLocation',
            'destinationLocation',
            'items',
        ]);

        // 2. Strict Customer Data Isolation
        if ($user->isCustomer()) {
            $query->where('customer_id', $user->id);
        }

        // 3. Search tracking_number
        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where('tracking_number', 'like', "%{$search}%");
        }

        // 4. Multi-criteria filters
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

        // 5. Sorting
        $sortOrder = $request->input('sort') === 'oldest' ? 'asc' : 'desc';
        $query->orderBy('created_at', $sortOrder);

        // 6. Pagination
        $perPage = min(50, max(5, (int) $request->input('per_page', 10)));
        $shipments = $query->paginate($perPage);

        return ShipmentResource::collection($shipments);
    }

    /**
     * Store a newly created shipment via API (Admin & Operator only).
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
     * Display the specified shipment (governed by ShipmentPolicy view).
     */
    public function show(Shipment $shipment): ShipmentResource
    {
        $this->authorize('view', $shipment);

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
     * Update the specified shipment (Admin & Operator only; denied if DELIVERED).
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
     * Delete the specified shipment (Admin & Operator only; only if CREATED).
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
