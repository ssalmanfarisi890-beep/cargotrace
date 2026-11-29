<?php

namespace App\Http\Controllers;

use App\Enums\DelaySeverity;
use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use App\Http\Requests\StoreShipmentExceptionRequest;
use App\Http\Requests\UpdateShipmentExceptionRequest;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShipmentExceptionController extends Controller
{
    public function __construct(
        protected ExceptionService $exceptionService
    ) {}

    /**
     * Display a listing of all cargo exceptions.
     * Restricted to Administrators and Logistics Operators.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', ShipmentException::class);

        $query = ShipmentException::with([
            'shipment.customer',
            'shipment.carrier',
            'shipment.originLocation',
            'shipment.destinationLocation',
            'creator',
            'resolver',
        ]);

        // Search by tracking number
        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->whereHas('shipment', function ($q) use ($search) {
                $q->where('tracking_number', 'like', "%{$search}%");
            });
        }

        // Filter by exception type
        if ($request->filled('exception_type')) {
            $query->where('exception_type', $request->input('exception_type'));
        }

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        // Filter by severity
        if ($request->filled('severity')) {
            $query->where('severity', $request->input('severity'));
        }

        // Sorting
        if ($request->input('sort') === 'oldest') {
            $query->orderBy('created_at', 'asc');
        } else {
            $query->orderBy('created_at', 'desc');
        }

        $exceptions = $query->paginate(10)->withQueryString();

        $exceptionTypes = ExceptionType::cases();
        $exceptionStatuses = ExceptionStatus::cases();
        $delaySeverities = DelaySeverity::cases();

        return view('exceptions.index', compact(
            'exceptions',
            'exceptionTypes',
            'exceptionStatuses',
            'delaySeverities'
        ));
    }

    /**
     * Display the specified cargo exception file.
     * Authorized for Admin/Operator, or the customer who owns the affected shipment.
     */
    public function show(ShipmentException $exception): View
    {
        $this->authorize('view', $exception);

        $exception->load([
            'shipment.customer',
            'shipment.carrier',
            'shipment.originLocation',
            'shipment.destinationLocation',
            'creator',
            'resolver',
        ]);

        return view('exceptions.show', compact('exception'));
    }

    /**
     * Log a new cargo exception on a shipment.
     * Restricted to Administrators and Logistics Operators.
     */
    public function store(StoreShipmentExceptionRequest $request, Shipment $shipment): RedirectResponse
    {
        $this->authorize('create', ShipmentException::class);

        $exception = $this->exceptionService->createException(
            $shipment,
            $request->validated(),
            $request->user()
        );

        return redirect()->route('shipments.show', $shipment)
            ->with('success', "Exception reported for {$shipment->tracking_number}: {$exception->exception_type->label()} logged in OPEN status.");
    }

    /**
     * Update the status and append notes to an existing cargo exception.
     * Restricted to Administrators and Logistics Operators, rejected if already RESOLVED.
     */
    public function update(UpdateShipmentExceptionRequest $request, ShipmentException $exception): RedirectResponse
    {
        $this->authorize('update', $exception);

        $newStatus = ExceptionStatus::from($request->validated('status'));
        $notes = $request->validated('notes');

        $this->exceptionService->updateStatus(
            $exception,
            $newStatus,
            $notes,
            $request->user()
        );

        return redirect()->route('exceptions.show', $exception)
            ->with('success', "Exception status successfully transitioned to {$newStatus->label()}.");
    }
}
