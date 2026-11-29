<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLocationRequest;
use App\Http\Requests\UpdateLocationRequest;
use App\Models\Location;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function __construct(
        protected AuditLogService $auditLogService
    ) {}

    /**
     * Display a listing of locations.
     */
    public function index(): View
    {
        $locations = Location::withCount([
            'originShipments',
            'destinationShipments',
            'trackingEvents',
        ])
        ->orderBy('country')
        ->orderBy('city')
        ->paginate(15);

        return view('locations.index', compact('locations'));
    }

    /**
     * Show the form for creating a new location.
     */
    public function create(): View
    {
        return view('locations.create');
    }

    /**
     * Store a newly created location in storage.
     */
    public function store(StoreLocationRequest $request): RedirectResponse
    {
        $location = Location::create($request->validated());

        $this->auditLogService->record(
            'location.created',
            $location,
            null,
            $location->only(['name', 'city', 'country', 'latitude', 'longitude'])
        );

        return redirect()->route('admin.locations.index')
            ->with('success', "Location '{$location->name}' ({$location->city}, {$location->country}) created successfully.");
    }

    /**
     * Show the form for editing the specified location.
     */
    public function edit(Location $location): View
    {
        $location->loadCount(['originShipments', 'destinationShipments', 'trackingEvents']);

        return view('locations.edit', compact('location'));
    }

    /**
     * Update the specified location in storage.
     */
    public function update(UpdateLocationRequest $request, Location $location): RedirectResponse
    {
        $oldValues = $location->only(['name', 'city', 'country', 'latitude', 'longitude']);

        $location->update($request->validated());

        $newValues = $location->only(['name', 'city', 'country', 'latitude', 'longitude']);

        $this->auditLogService->record(
            'location.updated',
            $location,
            $oldValues,
            $newValues
        );

        return redirect()->route('admin.locations.index')
            ->with('success', "Location '{$location->name}' updated successfully.");
    }

    /**
     * Remove the specified location from storage (Safe Delete).
     */
    public function destroy(Location $location): RedirectResponse
    {
        $usedInOrigin = $location->originShipments()->exists();
        $usedInDestination = $location->destinationShipments()->exists();
        $usedInTracking = $location->trackingEvents()->exists();

        // Safe Delete: reject if used in shipments (origin/destination) or tracking_events
        if ($usedInOrigin || $usedInDestination || $usedInTracking) {
            $reasons = [];
            if ($usedInOrigin) {
                $reasons[] = 'origin for ' . $location->originShipments()->count() . ' shipment(s)';
            }
            if ($usedInDestination) {
                $reasons[] = 'destination for ' . $location->destinationShipments()->count() . ' shipment(s)';
            }
            if ($usedInTracking) {
                $reasons[] = 'recorded checkpoint for ' . $location->trackingEvents()->count() . ' event(s)';
            }

            return redirect()->route('admin.locations.index')->with(
                'error',
                "Safe Delete Blocked: Cannot delete location '{$location->name}' ({$location->city}) because it is actively used as: " . implode(', ', $reasons) . "."
            );
        }

        $oldValues = $location->only(['name', 'city', 'country', 'latitude', 'longitude']);
        $locationName = $location->name;
        $locationCity = $location->city;

        $location->delete();

        $this->auditLogService->record(
            'location.deleted',
            $location,
            $oldValues,
            null
        );

        return redirect()->route('admin.locations.index')
            ->with('success', "Location '{$locationName}' ({$locationCity}) has been safely removed.");
    }
}
