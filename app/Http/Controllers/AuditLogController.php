<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    /**
     * Menampilkan daftar log audit sistem dengan filter, pencarian, dan pagination.
     * Bersifat hanya-baca (READ-ONLY) dan dibatasi khusus ADMIN.
     */
    public function index(Request $request): View
    {
        $query = AuditLog::with('user');

        // Pencarian berdasarkan aksi atau tipe entitas
        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('action', 'like', "%{$search}%")
                  ->orWhere('auditable_type', 'like', "%{$search}%")
                  ->orWhere('auditable_id', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($uq) use ($search) {
                      $uq->where('name', 'like', "%{$search}%")
                         ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        // Filter berdasarkan pengguna
        if ($request->filled('user_id')) {
            $query->where('user_id', $request->input('user_id'));
        }

        // Filter berdasarkan awalan modul aksi (carrier, location, shipment, tracking, exception, user)
        if ($request->filled('action_module')) {
            $module = trim($request->input('action_module'));
            $query->where('action', 'like', "{$module}.%");
        }

        $auditLogs = $query->latest()
                           ->paginate(15)
                           ->withQueryString();

        $stats = [
            'total_logs' => AuditLog::count(),
            'today_logs' => AuditLog::whereDate('created_at', today())->count(),
            'unique_actors' => AuditLog::distinct('user_id')->count('user_id'),
        ];

        // Mengambil daftar pengguna unik yang tercatat di log audit
        $actors = User::whereIn('id', AuditLog::distinct()->pluck('user_id'))->get();

        $modules = [
            'shipment' => 'Pengiriman (Shipment)',
            'carrier' => 'Mitra Kurir (Carrier)',
            'location' => 'Lokasi Hub (Location)',
            'tracking' => 'Checkpoint Pelacakan',
            'exception' => 'Kendala & Insiden',
            'user' => 'Pengguna (User)',
        ];

        return view('audit-logs.index', compact('auditLogs', 'stats', 'actors', 'modules'));
    }

    /**
     * Menampilkan rincian entri log audit tertentu.
     */
    public function show(AuditLog $auditLog): View
    {
        $auditLog->load('user');

        return view('audit-logs.show', compact('auditLog'));
    }
}
