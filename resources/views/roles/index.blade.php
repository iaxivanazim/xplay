<x-app-layout>
    <div class="content-wrapper p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h5 class="text-warning mb-1">
                    <i class="bi bi-shield-lock me-2"></i>Roles &amp; Permissions
                </h5>
                <p class="text-secondary small mb-0">Manage access roles aligned with XPLAY modules.</p>
            </div>

            <div class="d-flex align-items-center gap-2">
                <form method="GET" action="{{ route('roles.index') }}" class="d-flex align-items-center gap-2">
                    <div class="input-group input-group-sm" style="width: 220px;">
                        <span class="input-group-text bg-black border-secondary text-secondary">
                            <i class="bi bi-search"></i>
                        </span>
                        <input type="text" name="search" value="{{ request('search') }}"
                               class="form-control bg-black text-white border-secondary"
                               placeholder="Search role...">
                    </div>
                </form>

                @if(auth()->user()?->hasPermission('view-users'))
                    <a href="{{ route('users.index') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-people me-1"></i>Users
                    </a>
                @endif

                @if(auth()->user()?->hasPermission('create-roles'))
                    <a href="{{ route('roles.create') }}" class="btn btn-warning btn-sm fw-bold">
                        <i class="bi bi-plus-lg me-1"></i>Add Role
                    </a>
                @endif
            </div>
        </div>

        <div class="card border-0 text-white shadow" style="background:#111;">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-dark table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Slug</th>
                                <th>Description</th>
                                <th class="text-center">Permissions</th>
                                <th class="text-center">Users</th>
                                <th class="text-end" style="width: 170px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($roles as $role)
                                <tr>
                                    <td class="fw-bold text-white">
                                        {{ strtoupper($role->name) }}
                                        @if($role->isProtectedSystemRole())
                                            <span class="badge bg-warning text-dark ms-1" style="font-size:10px;">System</span>
                                        @endif
                                    </td>
                                    <td><code class="text-info">{{ $role->slug }}</code></td>
                                    <td class="text-secondary small">{{ $role->description ?: '—' }}</td>
                                    <td class="text-center">
                                        <span class="badge bg-dark border border-info text-info">{{ $role->permissions_count }}</span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-dark border border-secondary text-white">{{ $role->users_count }}</span>
                                    </td>
                                    <td class="text-end">
                                        <div class="d-inline-flex gap-1">
                                            @if(auth()->user()?->hasPermission('edit-roles'))
                                                <a href="{{ route('roles.edit', $role) }}" class="btn btn-outline-primary btn-sm">
                                                    <i class="bi bi-pencil me-1"></i>Edit
                                                </a>
                                            @endif

                                            @if(auth()->user()?->hasPermission('delete-roles'))
                                                @if($role->isProtectedSystemRole() || $role->users_count > 0)
                                                    <button type="button"
                                                            class="btn btn-outline-secondary btn-sm"
                                                            disabled
                                                            title="{{ $role->isProtectedSystemRole() ? 'System admin role cannot be deleted' : 'Role is assigned to users' }}">
                                                        Delete
                                                    </button>
                                                @else
                                                    <form method="POST"
                                                          action="{{ route('roles.destroy', $role) }}"
                                                          class="d-inline delete-role"
                                                          onsubmit="return confirm('Delete role {{ $role->name }}?');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-outline-danger btn-sm">
                                                            Delete
                                                        </button>
                                                    </form>
                                                @endif
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-secondary">No roles found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        @if($roles->hasPages())
            <div class="mt-3">
                {{ $roles->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
