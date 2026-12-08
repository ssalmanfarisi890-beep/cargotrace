<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(
        protected AuditLogService $auditLogService
    ) {}

    /**
     * Menampilkan daftar pengguna dengan pencarian, filter peran (role), dan pagination.
     */
    public function index(Request $request): View
    {
        $query = User::withCount('shipments');

        // Pencarian berdasarkan nama atau email
        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Filter berdasarkan peran pengguna (role)
        if ($request->filled('role') && in_array($request->input('role'), array_column(UserRole::cases(), 'value'))) {
            $query->where('role', $request->input('role'));
        }

        $users = $query->orderBy('created_at', 'desc')
                       ->paginate(10)
                       ->withQueryString();

        $stats = [
            'total' => User::count(),
            'admins' => User::where('role', UserRole::ADMIN)->count(),
            'operators' => User::where('role', UserRole::OPERATOR)->count(),
            'customers' => User::where('role', UserRole::CUSTOMER)->count(),
        ];

        $roles = UserRole::cases();

        return view('users.index', compact('users', 'stats', 'roles'));
    }

    /**
     * Menampilkan formulir pendaftaran pengguna baru.
     */
    public function create(): View
    {
        $roles = UserRole::cases();

        return view('users.create', compact('roles'));
    }

    /**
     * Menyimpan akun pengguna baru ke database.
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'email_verified_at' => now(),
        ]);

        $this->auditLogService->record(
            action: 'user.created',
            model: $user,
            oldValues: null,
            newValues: [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role->value,
            ]
        );

        return redirect()->route('admin.users.index')
            ->with('success', "Pengguna '{$user->name}' ({$user->role->value}) berhasil ditambahkan ke sistem.");
    }

    /**
     * Menampilkan rincian data pengguna tertentu.
     */
    public function show(User $user): View
    {
        $user->loadCount('shipments');

        $recentShipments = $user->shipments()
            ->with(['carrier', 'originLocation', 'destinationLocation'])
            ->latest()
            ->take(5)
            ->get();

        return view('users.show', compact('user', 'recentShipments'));
    }

    /**
     * Menampilkan formulir untuk mengubah data pengguna.
     */
    public function edit(User $user): View
    {
        $roles = UserRole::cases();

        return view('users.edit', compact('user', 'roles'));
    }

    /**
     * Memperbarui data pengguna di database.
     */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $validated = $request->validated();
        $targetRole = UserRole::from($validated['role']);

        // Pengaman Keamanan: Cegah penurunan peran Administrator terakhir
        if ($user->isAdmin() && $targetRole !== UserRole::ADMIN) {
            $adminCount = User::where('role', UserRole::ADMIN)->count();
            if ($adminCount <= 1) {
                return back()->withInput()->with('error', 'Gagal mengubah peran: Tidak dapat menurunkan peran Administrator terakhir di sistem. Minimal harus ada satu Administrator.');
            }
        }

        $oldValues = [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
        ];

        $roleChanged = $user->role !== $targetRole;

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->role = $targetRole;

        if (!empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        $newValues = [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
            'password_changed' => !empty($validated['password']),
        ];

        $action = $roleChanged ? 'user.role_updated' : 'user.updated';

        $this->auditLogService->record(
            action: $action,
            model: $user,
            oldValues: $oldValues,
            newValues: $newValues
        );

        return redirect()->route('admin.users.index')
            ->with('success', "Informasi pengguna '{$user->name}' berhasil diperbarui.");
    }

    /**
     * Menghapus akun pengguna dari database.
     */
    public function destroy(User $user): RedirectResponse
    {
        // 1. Cegah menghapus akun sendiri yang sedang login
        if ($user->id === Auth::id()) {
            return back()->with('error', 'Tindakan ditolak: Anda tidak dapat menghapus akun Anda sendiri saat sedang login.');
        }

        // 2. Cegah menghapus Administrator terakhir di sistem
        if ($user->isAdmin()) {
            $adminCount = User::where('role', UserRole::ADMIN)->count();
            if ($adminCount <= 1) {
                return back()->with('error', 'Tindakan ditolak: Tidak dapat menghapus Administrator terakhir di sistem.');
            }
        }

        // 3. Safe Delete: Cegah menghapus pengguna yang masih memiliki kargo aktif
        if ($user->shipments()->exists()) {
            $shipmentCount = $user->shipments()->count();
            return back()->with('error', "Gagal menghapus pengguna: '{$user->name}' memiliki {$shipmentCount} pengiriman aktif yang terdaftar di sistem. Nonaktifkan atau alihkan data pengiriman terlebih dahulu.");
        }

        $oldValues = [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
        ];

        $userName = $user->name;
        $user->delete();

        $this->auditLogService->record(
            action: 'user.deleted',
            model: $user,
            oldValues: $oldValues,
            newValues: null
        );

        return redirect()->route('admin.users.index')
            ->with('success', "Akun pengguna '{$userName}' berhasil dihapus dari sistem.");
    }
}
