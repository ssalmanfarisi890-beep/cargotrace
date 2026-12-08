<?php

namespace App\Http\Controllers;

use App\Enums\DelaySeverity;
use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use App\Enums\ShipmentStatus;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use App\Services\EtaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        protected EtaService $etaService
    ) {}

    /**
     * Menampilkan Dasbor Admin dengan analitik menyeluruh sistem dan grafik visual.
     */
    public function admin(): View
    {
        $this->etaService->syncOverdueShipments();

        $stats = [
            'total_shipments' => Shipment::count(),
            'total_carriers' => Carrier::count(),
            'total_locations' => Location::count(),
            'total_users' => User::count(),
            'delayed_shipments' => Shipment::where('is_delayed', true)->count(),
            'open_exceptions' => ShipmentException::whereIn('status', [ExceptionStatus::OPEN, ExceptionStatus::INVESTIGATING])->count(),
        ];

        $recentShipments = Shipment::with([
            'customer',
            'carrier',
            'originLocation',
            'destinationLocation',
        ])->latest()->take(6)->get();

        // 1. Data Grafik: Distribusi Status Pengiriman (Donut Chart)
        $statusChart = [
            'labels' => ['Created (Dibuat)', 'Booked (Dipesan)', 'Picked Up (Dijemput)', 'In Transit (Perjalanan)', 'Delivered (Terkirim)'],
            'data' => [
                Shipment::where('current_status', ShipmentStatus::CREATED)->count(),
                Shipment::where('current_status', ShipmentStatus::BOOKED)->count(),
                Shipment::where('current_status', ShipmentStatus::PICKED_UP)->count(),
                Shipment::where('current_status', ShipmentStatus::IN_TRANSIT)->count(),
                Shipment::where('current_status', ShipmentStatus::DELIVERED)->count(),
            ],
            'colors' => ['#64748b', '#6366f1', '#f59e0b', '#3b82f6', '#10b981'],
        ];

        // 2. Data Grafik: Analisis Tingkat Keterlambatan & Tingkat Keparahan (Bar Chart)
        $delayChart = [
            'labels' => ['Tepat Waktu (NONE)', 'Keterlambatan Rendah (LOW)', 'Keterlambatan Sedang (MEDIUM)', 'Keterlambatan Kritis (HIGH)'],
            'data' => [
                Shipment::where('delay_severity', DelaySeverity::NONE)->count(),
                Shipment::where('delay_severity', DelaySeverity::LOW)->count(),
                Shipment::where('delay_severity', DelaySeverity::MEDIUM)->count(),
                Shipment::where('delay_severity', DelaySeverity::HIGH)->count(),
            ],
            'colors' => ['#10b981', '#f59e0b', '#f97316', '#ef4444'],
        ];

        // 3. Data Grafik: Aktivitas Pengiriman Berdasarkan Waktu (Periode / Bulan)
        $activityGroup = Shipment::orderBy('expected_departure')
            ->get(['id', 'expected_departure', 'created_at'])
            ->groupBy(function ($item) {
                return $item->expected_departure ? $item->expected_departure->format('M Y') : $item->created_at->format('M Y');
            });
        $activityChart = [
            'labels' => $activityGroup->keys()->values()->toArray(),
            'data' => $activityGroup->map->count()->values()->toArray(),
        ];

        // 4. Data Grafik: Ringkasan Operasional (Terkirim, Dalam Perjalanan, Mengalami Kendala)
        $deliveredCount = Shipment::where('current_status', ShipmentStatus::DELIVERED)->count();
        $inTransitCount = Shipment::whereIn('current_status', [
            ShipmentStatus::BOOKED,
            ShipmentStatus::PICKED_UP,
            ShipmentStatus::IN_TRANSIT,
        ])->count();
        $troubledCount = Shipment::where('is_delayed', true)
            ->orWhereHas('exceptions', fn($q) => $q->whereIn('status', [ExceptionStatus::OPEN, ExceptionStatus::INVESTIGATING]))
            ->count();

        $operationalChart = [
            'labels' => ['Terkirim (Delivered)', 'Dalam Perjalanan (In Transit / Aktif)', 'Mengalami Kendala (Delayed / Hold)'],
            'data' => [$deliveredCount, $inTransitCount, $troubledCount],
            'colors' => ['#10b981', '#3b82f6', '#ef4444'],
        ];

        // 5. Data Grafik: Beban Kargo Berdasarkan Mitra Ekspedisi (Carrier)
        $carriers = Carrier::withCount('shipments')->get();
        $carrierChart = [
            'labels' => $carriers->pluck('name')->toArray(),
            'data' => $carriers->pluck('shipments_count')->toArray(),
        ];

        return view('dashboard.admin', compact(
            'stats',
            'recentShipments',
            'statusChart',
            'activityChart',
            'operationalChart',
            'delayChart',
            'carrierChart'
        ));
    }

    /**
     * Menampilkan Dasbor Operator dengan metrik operasional logistik.
     */
    public function operator(): View
    {
        $this->etaService->syncOverdueShipments();

        $stats = [
            'total_shipments' => Shipment::count(),
            'in_transit' => Shipment::where('current_status', ShipmentStatus::IN_TRANSIT)->count(),
            'picked_up' => Shipment::where('current_status', ShipmentStatus::PICKED_UP)->count(),
            'delayed_shipments' => Shipment::where('is_delayed', true)->count(),
            'open_exceptions' => ShipmentException::whereIn('status', [ExceptionStatus::OPEN, ExceptionStatus::INVESTIGATING])->count(),
        ];

        $operationalShipments = Shipment::with([
            'customer',
            'carrier',
            'originLocation',
            'destinationLocation',
            'exceptions',
        ])->whereIn('current_status', [
            ShipmentStatus::BOOKED,
            ShipmentStatus::PICKED_UP,
            ShipmentStatus::IN_TRANSIT,
        ])->latest()->get();

        return view('dashboard.operator', compact('stats', 'operationalShipments'));
    }

    /**
     * Menampilkan Dasbor Pelanggan yang terisolasi ketat untuk kargo milik pelanggan login.
     */
    public function customer(Request $request): View
    {
        $this->etaService->syncOverdueShipments();

        $user = Auth::user();

        // Isolasi data pelanggan yang ketat
        $shipments = Shipment::with([
            'carrier',
            'originLocation',
            'destinationLocation',
            'items',
            'exceptions',
        ])->where('customer_id', $user->id)
          ->latest()
          ->get();

        $stats = [
            'total_shipments' => $shipments->count(),
            'active_shipments' => $shipments->whereIn('current_status', [
                ShipmentStatus::BOOKED,
                ShipmentStatus::PICKED_UP,
                ShipmentStatus::IN_TRANSIT,
            ])->count(),
            'delivered_shipments' => $shipments->where('current_status', ShipmentStatus::DELIVERED)->count(),
            'delayed_shipments' => $shipments->where('is_delayed', true)->count(),
        ];

        return view('dashboard.customer', compact('user', 'shipments', 'stats'));
    }
}
