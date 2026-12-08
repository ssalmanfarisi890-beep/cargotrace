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
     * Menampilkan daftar semua kendala dan insiden kargo.
     * Dibatasi hanya untuk Administrator dan Operator Logistik.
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

        // Pencarian berdasarkan nomor resi pengiriman
        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->whereHas('shipment', function ($q) use ($search) {
                $q->where('tracking_number', 'like', "%{$search}%");
            });
        }

        // Filter berdasarkan jenis kendala
        if ($request->filled('exception_type')) {
            $query->where('exception_type', $request->input('exception_type'));
        }

        // Filter berdasarkan status penanganan
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        // Filter berdasarkan tingkat keparahan
        if ($request->filled('severity')) {
            $query->where('severity', $request->input('severity'));
        }

        // Pengurutan data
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
     * Menampilkan berkas kendala kargo yang dipilih.
     * Diotorisasi untuk Admin/Operator, atau pelanggan pemilik kargo terkait.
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
     * Mencatat kendala kargo baru pada suatu pengiriman.
     * Dibatasi untuk Administrator dan Operator Logistik.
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
     * Memperbarui status dan menambahkan catatan pada kendala kargo.
     * Dibatasi untuk Administrator dan Operator, ditolak jika sudah berstatus RESOLVED.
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
