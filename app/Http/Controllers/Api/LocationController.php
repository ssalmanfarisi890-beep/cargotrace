<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLocationRequest;
use App\Http\Resources\LocationResource;
use App\Models\Location;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class LocationController extends Controller
{
    /**
     * Menampilkan daftar lokasi/hub yang terdaftar.
     */
    public function index(): AnonymousResourceCollection
    {
        $locations = Location::orderBy('city')->get();

        return LocationResource::collection($locations);
    }

    /**
     * Menyimpan data lokasi/hub baru (khusus Admin).
     */
    public function store(StoreLocationRequest $request): JsonResponse
    {
        $location = Location::create($request->validated());

        return (new LocationResource($location))
            ->response()
            ->setStatusCode(201);
    }
}
