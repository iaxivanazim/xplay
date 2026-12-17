<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    /**
     * Display a listing of users.
     */
    public function index(Request $request)
    {
        $status = (string) $request->input('status', '1');
        $roleId = $request->input('role_id');

        $query = User::with(['role.permissions', 'roles.permissions'])
            ->where('status', $status);

        if ($request->filled('role_id')) {
            $query->where('role_id', $roleId);
        }

        if ($request->filled('search')) {
            $term = trim((string) $request->search);
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('username', 'like', "%{$term}%")
                    ->orWhere('card_id', 'like', "%{$term}%");
            });
        }

        $users = $query->orderBy('id')->paginate(10)->appends($request->only(['status', 'role_id', 'search']));
        $roles = Role::orderBy('id')->get();

        return view('users.index', compact('users', 'status', 'roles', 'roleId'));
    }

    /**
     * Show the form for creating a new user.
     */
    public function create()
    {
        $roles = Role::orderBy('id')->get();

        return view('users.create', compact('roles'));
    }

    /**
     * Store a newly created user in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'username' => 'required|string|max:100|unique:users,username',
            'password' => 'required|string|min:6|confirmed',
            'role_id'  => 'required|exists:roles,id',
            'card_id'  => 'nullable|string|max:100|unique:users,card_id',
            'status'   => 'nullable|in:0,1',
        ]);

        User::create([
            'name'     => trim((string) $request->name),
            'username' => trim((string) $request->username),
            'password' => bcrypt($request->password),
            'role_id'  => $request->role_id,
            'card_id'  => $request->filled('card_id') ? trim((string) $request->card_id) : null,
            'status'   => $request->input('status', 1),
        ]);

        return redirect()
            ->route('users.index')
            ->with('success', 'User created successfully.');
    }

    /**
     * Show the form for editing the specified user.
     */
    public function edit(User $user)
    {
        $roles = Role::orderBy('id')->get();

        return view('users.edit', compact('user', 'roles'));
    }

    /**
     * Update the specified user in storage.
     */
    public function update(Request $request, User $user)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'username' => 'required|string|max:100|unique:users,username,' . $user->id,
            'password' => 'nullable|string|min:6|confirmed',
            'role_id'  => 'required|exists:roles,id',
            'card_id'  => 'nullable|string|max:100|unique:users,card_id,' . $user->id,
            'status'   => 'required|in:0,1',
        ]);

        $newStatus = (int) $request->status;
        if ($newStatus === 0 && auth()->id() === $user->id) {
            return back()->withInput()->with('error', 'You cannot deactivate your own active account.');
        }

        $targetRole = Role::find($request->role_id);
        $losingAdminRole = $user->role?->isProtectedSystemRole()
            && $targetRole
            && !$targetRole->isProtectedSystemRole();

        if (($newStatus === 0 || $losingAdminRole) && $this->isLastActiveAdmin($user)) {
            return back()->withInput()->with('error', 'Cannot deactivate or demote the last active Administrator account.');
        }

        $data = [
            'name'     => trim((string) $request->name),
            'username' => trim((string) $request->username),
            'role_id'  => $request->role_id,
            'card_id'  => $request->filled('card_id') ? trim((string) $request->card_id) : null,
            'status'   => $newStatus,
        ];

        if ($request->filled('password')) {
            $data['password'] = bcrypt($request->password);
        }

        $user->update($data);

        return redirect()
            ->route('users.index')
            ->with('success', 'User updated successfully.');
    }

    public function deactivate(User $user)
    {
        if (auth()->id() === $user->id) {
            return redirect()->route('users.index', ['status' => 1])
                ->with('error', 'You cannot deactivate your own active account.');
        }

        if ($this->isLastActiveAdmin($user)) {
            return redirect()->route('users.index', ['status' => 1])
                ->with('error', 'Cannot deactivate the last active Administrator account.');
        }

        $user->update(['status' => 0]);

        return redirect()->route('users.index', ['status' => 1])
            ->with('success', 'User deactivated successfully.');
    }

    public function restore(User $user)
    {
        $user->update(['status' => 1]);

        return redirect()->route('users.index', ['status' => 1])
            ->with('success', 'User restored successfully.');
    }

    // ══════════════════════════════════════════════════════
    // API — Fetch all users with relationships
    // GET /api/v1/users
    // ══════════════════════════════════════════════════════
    public function apiIndex(Request $request)
    {
        try {
            $users = User::with(['role.permissions', 'roles.permissions'])
                ->get();

            return response()->json([
                'success' => true,
                'count'   => $users->count(),
                'data'    => $users,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch users.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    private function isLastActiveAdmin(User $user): bool
    {
        if (!$user->isActive() || !$user->role?->isProtectedSystemRole()) {
            return false;
        }

        return User::where('status', 1)
            ->where('id', '!=', $user->id)
            ->whereHas('role', fn ($q) => $q->where('slug', Role::SYSTEM_ADMIN_SLUG))
            ->doesntExist();
    }
}
