<?php

namespace App\Http\Controllers\Api;

use App\Enums\ExceptionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreShipmentExceptionRequest;
use App\Http\Requests\UpdateShipmentExceptionRequest;
use App\Http\Resources\ShipmentExceptionResource;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ExceptionController extends Controller
{
    public function __construct(
        protected ExceptionService $exceptionService
    ) {}

    /**
     * Menampilkan semua kendala kargo pada pengiriman (dapat dilihat oleh pengguna berwenang).
     */
    public function index(Shipment $shipment): AnonymousResourceCollection
    {
        $this->authorize('view', $shipment);

        $exceptions = $shipment->exceptions()
            ->with(['creator', 'resolver'])
            ->orderBy('created_at', 'desc')
            ->get();

        return ShipmentExceptionResource::collection($exceptions);
    }

    /**
     * Mencatat kendala kargo baru untuk pengiriman (khusus Admin & Operator).
     */
    public function store(StoreShipmentExceptionRequest $request, Shipment $shipment): JsonResponse
    {
        $this->authorize('create', ShipmentException::class);

        $exception = $this->exceptionService->createException(
            $shipment,
            $request->validated(),
            $request->user()
        );

        $exception->load(['creator']);

        return (new ShipmentExceptionResource($exception))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Memperbarui status siklus penanganan kendala kargo (khusus Admin & Operator).
     */
    public function update(UpdateShipmentExceptionRequest $request, ShipmentException $exception): ShipmentExceptionResource
    {
        $this->authorize('update', $exception);

        $validated = $request->validated();
        $newStatus = ExceptionStatus::from($validated['status']);
        $notes = $validated['notes'] ?? null;

        $updated = $this->exceptionService->updateStatus(
            $exception,
            $newStatus,
            $notes,
            $request->user()
        );

        $updated->load(['creator', 'resolver']);

        return new ShipmentExceptionResource($updated);
    }
}
