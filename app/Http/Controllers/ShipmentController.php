<?php

namespace App\Http\Controllers;

use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Http\Requests\StoreShipmentRequest;
use App\Http\Requests\UpdateShipmentEtaRequest;
use App\Http\Requests\UpdateShipmentRequest;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Services\EtaService;
use App\Services\ShipmentMapService;
use App\Services\ShipmentService;
use App\Services\WeatherService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ShipmentController extends Controller
{
    public function __construct(
        protected ShipmentService $shipmentService,
        protected EtaService $etaService,
        protected ShipmentMapService $shipmentMapService,
        protected WeatherService $weatherService
    ) {}

    /**
     * Menampilkan daftar pengiriman kargo dengan pencarian, filter, pengurutan, dan pagination.
     * Menerapkan Isolasi Data Pelanggan secara ketat pada kueri utama.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Shipment::class);

        $this->etaService->syncOverdueShipments();

        $user = Auth::user();

        // 1. Kueri Utama & Isolasi Data Pelanggan yang Ketat
        $query = Shipment::with([
            'customer',
            'carrier',
            'originLocation',
            'destinationLocation',
            'items',
            'exceptions',
        ]);

        if ($user->isCustomer()) {
            // Pelanggan TIDAK DAPAT melihat atau mencari kargo milik pengguna lain
            $query->where('customer_id', $user->id);
        }

        // 2. Pencarian berdasarkan nomor resi (tracking_number)
        if ($request->filled('search')) {
            $searchTerm = trim($request->input('search'));
            $query->where('tracking_number', 'like', "%{$searchTerm}%");
        }

        // 3. Filter data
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
            $isDelayed = (bool) $request->input('is_delayed');
            $query->where('is_delayed', $isDelayed);
        }

        // 4. Pengurutan (sorting)
        if ($request->input('sort') === 'oldest') {
            $query->orderBy('created_at', 'asc');
        } else {
            // Standar: data terbaru lebih dahulu
            $query->orderBy('created_at', 'desc');
        }

        // 5. Paginasi halaman
        $shipments = $query->paginate(10)->withQueryString();

        // Metadata untuk menu dropdown filter dan filter cepat status
        $carriers = Carrier::orderBy('name')->get();
        $locations = Location::orderBy('city')->get();
        $statuses = ShipmentStatus::cases();

        // Menghitung jumlah kargo dinamis per status untuk tombol filter cepat
        $countQuery = Shipment::query();
        if ($user->isCustomer()) {
            $countQuery->where('customer_id', $user->id);
        }

        $rawCounts = (clone $countQuery)
            ->selectRaw('current_status, count(*) as total')
            ->groupBy('current_status')
            ->pluck('total', 'current_status')
            ->all();

        $statusCounts = [];
        foreach ($statuses as $st) {
            $statusCounts[$st->value] = (int) ($rawCounts[$st->value] ?? 0);
        }
        $totalShipmentsCount = (int) (clone $countQuery)->count();

        return view('shipments.index', compact(
            'shipments',
            'carriers',
            'locations',
            'statuses',
            'user',
            'statusCounts',
            'totalShipmentsCount'
        ));
    }

    /**
     * Menampilkan formulir pendaftaran pengiriman kargo baru.
     */
    public function create(): View
    {
        $this->authorize('create', Shipment::class);

        $carriers = Carrier::where('is_active', true)->orderBy('name')->get();
        $locations = Location::orderBy('city')->get();
        $customers = User::where('role', UserRole::CUSTOMER)->orderBy('name')->get();

        $commonCategories = [
            'Consumer Electronics',
            'Pharmaceuticals & Medical',
            'Industrial Machinery',
            'Automotive & Batteries',
            'Textiles & Apparel',
            'Agricultural Commodities',
            'General Cargo',
        ];

        return view('shipments.create', compact(
            'carriers',
            'locations',
            'customers',
            'commonCategories'
        ));
    }

    /**
     * Menyimpan pengiriman kargo baru ke database.
     */
    public function store(StoreShipmentRequest $request): RedirectResponse
    {
        $this->authorize('create', Shipment::class);

        $validated = $request->validated();
        $items = $validated['items'];
        unset($validated['items']);

        $shipment = $this->shipmentService->createShipment($validated, $items);

        return redirect()->route('shipments.show', $shipment)
            ->with('success', "Shipment {$shipment->tracking_number} successfully registered with {$shipment->items()->count()} cargo items ({$shipment->total_weight} kg).");
    }

    /**
     * Menampilkan rincian data pengiriman kargo tertentu.
     */
    public function show(Shipment $shipment): View
    {
        $this->authorize('view', $shipment);

        $this->etaService->syncShipmentDelay($shipment);

        $shipment->load([
            'customer',
            'carrier',
            'originLocation',
            'destinationLocation',
            'items',
            'trackingEvents' => fn ($query) => $query->orderBy('event_timestamp', 'asc')->orderBy('id', 'asc'),
            'trackingEvents.location',
            'trackingEvents.creator',
            'exceptions.creator',
            'exceptions.resolver',
        ]);

        $locations = Location::orderBy('city')->get();
        $mapData = $this->shipmentMapService->buildMapData($shipment);

        // Ambil informasi cuaca terkini di lokasi titik pantau terakhir
        $weatherLat = $mapData['latest_location']['latitude'] ?? null;
        $weatherLng = $mapData['latest_location']['longitude'] ?? null;
        $weatherLocationName = $mapData['latest_location']['location_name'] ?? null;

        $weather = $this->weatherService->getWeatherForCoordinates(
            $weatherLat,
            $weatherLng,
            $weatherLocationName
        );

        return view('shipments.show', compact('shipment', 'locations', 'mapData', 'weather'));
    }

    /**
     * Menampilkan formulir pengeditan data kargo.
     */
    public function edit(Shipment $shipment): View
    {
        $this->authorize('update', $shipment);

        $shipment->load([
            'customer',
            'carrier',
            'originLocation',
            'destinationLocation',
            'items',
        ]);

        $carriers = Carrier::where('is_active', true)->orderBy('name')->get();
        $locations = Location::orderBy('city')->get();
        $customers = User::where('role', UserRole::CUSTOMER)->orderBy('name')->get();
        $statuses = ShipmentStatus::cases();

        $commonCategories = [
            'Consumer Electronics',
            'Pharmaceuticals & Medical',
            'Industrial Machinery',
            'Automotive & Batteries',
            'Textiles & Apparel',
            'Agricultural Commodities',
            'General Cargo',
        ];

        return view('shipments.edit', compact(
            'shipment',
            'carriers',
            'locations',
            'customers',
            'statuses',
            'commonCategories'
        ));
    }

    /**
     * Memperbarui data pengiriman kargo di database.
     */
    public function update(UpdateShipmentRequest $request, Shipment $shipment): RedirectResponse
    {
        $this->authorize('update', $shipment);

        $validated = $request->validated();
        $items = $validated['items'] ?? null;
        unset($validated['items']);

        $updated = $this->shipmentService->updateShipment($shipment, $validated, $items);

        return redirect()->route('shipments.show', $updated)
            ->with('success', "Shipment {$updated->tracking_number} updated successfully.");
    }

    /**
     * Menghapus pengiriman kargo dari database.
     */
    public function destroy(Shipment $shipment): RedirectResponse
    {
        $this->authorize('delete', $shipment);

        $tracking = $shipment->tracking_number;
        $this->shipmentService->deleteShipment($shipment);

        return redirect()->route('shipments.index')
            ->with('success', "Shipment {$tracking} was deleted successfully.");
    }

    /**
     * Memperbarui estimasi waktu tiba (ETA) pengiriman.
     * Diizinkan untuk ADMIN dan OPERATOR, menghitung ulang metrik keterlambatan secara otomatis.
     */
    public function updateEta(UpdateShipmentEtaRequest $request, Shipment $shipment): RedirectResponse
    {
        $this->authorize('updateEta', $shipment);

        $newEta = Carbon::parse($request->validated('current_eta'));
        $reason = $request->validated('reason');

        $this->etaService->updateEta($shipment, $newEta, $reason, $request->user());

        return redirect()->route('shipments.show', $shipment)
            ->with('success', "Shipment ETA updated to {$newEta->format('Y-m-d H:i')}. Delay metrics recalculated successfully.");
    }
}
