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
     * Display a listing of users with search, role filtering, and pagination.
     */
    public function index(Request $request): View
    {
        $query = User::withCount('shipments');

        // Search by name or email
        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Filter by role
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
     * Show the form for creating a new user.
     */
    public function create(): View
    {
        $roles = UserRole::cases();

        return view('users.create', compact('roles'));
    }

    /**
     * Store a newly created user in storage.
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
     * Display the specified user details.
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
     * Show the form for editing the specified user.
     */
    public function edit(User $user): View
    {
        $roles = UserRole::cases();

        return view('users.edit', compact('user', 'roles'));
    }

    /**
     * Update the specified user in storage.
     */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $validated = $request->validated();
        $targetRole = UserRole::from($validated['role']);

        // Security Guard: Prevent demoting the last Administrator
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
     * Remove the specified user from storage.
     */
    public function destroy(User $user): RedirectResponse
    {
        // 1. Prevent deleting self
        if ($user->id === Auth::id()) {
            return back()->with('error', 'Tindakan ditolak: Anda tidak dapat menghapus akun Anda sendiri saat sedang login.');
        }

        // 2. Prevent deleting the last Administrator
        if ($user->isAdmin()) {
            $adminCount = User::where('role', UserRole::ADMIN)->count();
            if ($adminCount <= 1) {
                return back()->with('error', 'Tindakan ditolak: Tidak dapat menghapus Administrator terakhir di sistem.');
            }
        }

        // 3. Safe Delete: Prevent deleting user with active shipments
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
