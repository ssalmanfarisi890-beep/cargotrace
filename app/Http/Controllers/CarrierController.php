<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCarrierRequest;
use App\Http\Requests\UpdateCarrierRequest;
use App\Models\Carrier;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CarrierController extends Controller
{
    public function __construct(
        protected AuditLogService $auditLogService
    ) {}

    /**
     * Display a listing of carriers.
     */
    public function index(): View
    {
        $carriers = Carrier::withCount('shipments')
            ->orderBy('name')
            ->paginate(15);

        return view('carriers.index', compact('carriers'));
    }

    /**
     * Show the form for creating a new carrier.
     */
    public function create(): View
    {
        return view('carriers.create');
    }

    /**
     * Store a newly created carrier in storage.
     */
    public function store(StoreCarrierRequest $request): RedirectResponse
    {
        $carrier = Carrier::create($request->validated());

        $this->auditLogService->record(
            'carrier.created',
            $carrier,
            null,
            $carrier->only(['name', 'code', 'type', 'description', 'is_active'])
        );

        return redirect()->route('admin.carriers.index')
            ->with('success', "Carrier '{$carrier->name}' ({$carrier->code}) created successfully.");
    }

    /**
     * Show the form for editing the specified carrier.
     */
    public function edit(Carrier $carrier): View
    {
        $carrier->loadCount('shipments');

        return view('carriers.edit', compact('carrier'));
    }

    /**
     * Update the specified carrier in storage.
     */
    public function update(UpdateCarrierRequest $request, Carrier $carrier): RedirectResponse
    {
        $oldValues = $carrier->only(['name', 'code', 'type', 'description', 'is_active']);

        $carrier->update($request->validated());

        $newValues = $carrier->only(['name', 'code', 'type', 'description', 'is_active']);

        $this->auditLogService->record(
            'carrier.updated',
            $carrier,
            $oldValues,
            $newValues
        );

        return redirect()->route('admin.carriers.index')
            ->with('success', "Carrier '{$carrier->name}' ({$carrier->code}) updated successfully.");
    }

    /**
     * Remove the specified carrier from storage (Safe Delete).
     */
    public function destroy(Carrier $carrier): RedirectResponse
    {
        // Safe Delete: reject if carrier is still used in any shipments
        if ($carrier->shipments()->exists()) {
            $count = $carrier->shipments()->count();

            return redirect()->route('admin.carriers.index')->with(
                'error',
                "Safe Delete Blocked: Cannot delete carrier '{$carrier->name}' ({$carrier->code}) because it is referenced by {$count} shipment(s). Consider setting 'Active Status' to Inactive instead."
            );
        }

        $oldValues = $carrier->only(['name', 'code', 'type', 'description', 'is_active']);

        $carrierName = $carrier->name;
        $carrierCode = $carrier->code;

        $carrier->delete();

        $this->auditLogService->record(
            'carrier.deleted',
            $carrier,
            $oldValues,
            null
        );

        return redirect()->route('admin.carriers.index')
            ->with('success', "Carrier '{$carrierName}' ({$carrierCode}) has been safely removed.");
    }
}
