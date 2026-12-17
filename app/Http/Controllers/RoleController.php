<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class RoleController extends Controller
{
    /**
     * Display a listing of roles.
     */
    public function index(Request $request)
    {
        $query = Role::withCount(['users', 'permissions']);

        if ($request->filled('search')) {
            $term = trim((string) $request->search);
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('slug', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%");
            });
        }

        $roles = $query->orderBy('id')->paginate(10)->appends($request->only('search'));

        return view('roles.index', compact('roles'));
    }

    /**
     * Show the form for creating a new role.
     */
    public function create()
    {
        $permissions = $this->groupedPermissions();

        return view('roles.create', compact('permissions'));
    }

    /**
     * Store a newly created role in storage.
     */
    public function store(Request $request)
    {
        $rawSlug = $request->input('slug') ?: $request->input('name', '');
        $request->merge([
            'slug' => $this->normalizeSlug((string) $rawSlug),
        ]);

        $request->validate([
            'name'          => 'required|string|max:100',
            'slug'          => 'required|string|max:100|alpha_dash|unique:roles,slug',
            'description'   => 'nullable|string|max:255',
            'permissions'   => 'required|array|min:1',
            'permissions.*' => 'integer|exists:permissions,id',
        ]);

        $role = Role::create([
            'name'        => trim((string) $request->name),
            'slug'        => $request->slug,
            'description' => $request->description ? trim((string) $request->description) : null,
        ]);

        $role->permissions()->sync($request->permissions);

        return redirect()
            ->route('roles.index')
            ->with('success', 'Role created successfully.');
    }

    /**
     * Show the form for editing the specified role.
     */
    public function edit(Role $role)
    {
        $permissions = $this->groupedPermissions();
        $selectedPermissions = $role->permissions->pluck('id')->toArray();

        return view('roles.edit', compact('role', 'permissions', 'selectedPermissions'));
    }

    /**
     * Update the specified role in storage.
     */
    public function update(Request $request, Role $role)
    {
        $effectiveSlug = $role->isProtectedSystemRole()
            ? $role->slug
            : $this->normalizeSlug((string) ($request->input('slug') ?: $request->input('name', '')));

        $request->merge(['slug' => $effectiveSlug]);

        $request->validate([
            'name'          => 'required|string|max:100',
            'slug'          => 'required|string|max:100|alpha_dash|unique:roles,slug,' . $role->id,
            'description'   => 'nullable|string|max:255',
            'permissions'   => 'required|array|min:1',
            'permissions.*' => 'integer|exists:permissions,id',
        ]);

        $role->update([
            'name'        => trim((string) $request->name),
            'slug'        => $effectiveSlug,
            'description' => $request->description ? trim((string) $request->description) : null,
        ]);

        $role->permissions()->sync($request->permissions);

        return redirect()
            ->route('roles.index')
            ->with('success', 'Role updated successfully.');
    }

    /**
     * Remove the specified role from storage.
     */
    public function destroy(Role $role)
    {
        if ($role->isProtectedSystemRole()) {
            return back()->with('error', "Cannot delete the protected system '{$role->name}' role.");
        }

        if ($role->users()->exists() || $role->pivotUsers()->exists()) {
            return back()->with('error', 'Role cannot be deleted. It is assigned to users.');
        }

        $role->permissions()->detach();
        $role->delete();

        return back()->with('success', 'Role deleted successfully.');
    }

    private function groupedPermissions(): Collection
    {
        $moduleOrder = array_keys(Permission::moduleLabels());

        return Permission::orderBy('id')
            ->get()
            ->groupBy('module')
            ->sortBy(function ($items, $module) use ($moduleOrder) {
                $idx = array_search($module, $moduleOrder, true);
                return $idx === false ? 999 : $idx;
            });
    }

    private function normalizeSlug(string $value): string
    {
        $cleaned = strtolower(trim($value));
        $cleaned = preg_replace('/[\s]+/', '-', $cleaned);
        $cleaned = preg_replace('/[^a-z0-9_-]/', '', (string) $cleaned);

        return trim((string) $cleaned, '-_');
    }
}
