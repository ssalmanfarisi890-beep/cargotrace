<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCarrierRequest;
use App\Http\Resources\CarrierResource;
use App\Models\Carrier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CarrierController extends Controller
{
    /**
     * Menampilkan daftar mitra ekspedisi (carrier).
     */
    public function index(): AnonymousResourceCollection
    {
        $carriers = Carrier::orderBy('name')->get();

        return CarrierResource::collection($carriers);
    }

    /**
     * Menyimpan data ekspedisi baru (khusus Admin).
     */
    public function store(StoreCarrierRequest $request): JsonResponse
    {
        $carrier = Carrier::create($request->validated());

        return (new CarrierResource($carrier))
            ->response()
            ->setStatusCode(201);
    }
}
