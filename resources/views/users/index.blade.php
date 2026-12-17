<x-app-layout>
    <div class="content-wrapper p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h5 class="text-warning mb-1">
                    <i class="bi bi-people me-2"></i>User Management
                </h5>
                <p class="text-secondary small mb-0">Manage staff accounts, roles, card IDs, and active status.</p>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <div class="btn-group btn-group-sm" role="group">
                    <a href="{{ route('users.index', ['status' => 1, 'role_id' => request('role_id'), 'search' => request('search')]) }}"
                       class="btn {{ (string) $status === '1' ? 'btn-warning fw-bold' : 'btn-outline-warning' }}">
                        Active
                    </a>
                    <a href="{{ route('users.index', ['status' => 0, 'role_id' => request('role_id'), 'search' => request('search')]) }}"
                       class="btn {{ (string) $status === '0' ? 'btn-warning fw-bold' : 'btn-outline-warning' }}">
                        Inactive
                    </a>
                </div>

                @if(auth()->user()?->hasPermission('view-roles'))
                    <a href="{{ route('roles.index') }}" class="btn btn-outline-warning btn-sm">
                        <i class="bi bi-shield-lock me-1"></i>Manage Roles
                    </a>
                @endif

                @if(auth()->user()?->hasPermission('create-users'))
                    <a href="{{ route('users.create') }}" class="btn btn-warning btn-sm fw-bold">
                        <i class="bi bi-person-plus me-1"></i>Add User
                    </a>
                @endif
            </div>
        </div>

        <div class="card border-0 text-white shadow mb-3" style="background:#111;">
            <div class="card-body py-3">
                <form method="GET" action="{{ route('users.index') }}" class="row g-2 align-items-center">
                    <input type="hidden" name="status" value="{{ $status }}">
                    <div class="col-md-5">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-black border-secondary text-secondary">
                                <i class="bi bi-search"></i>
                            </span>
                            <input type="text"
                                   name="search"
                                   class="form-control bg-black text-white border-secondary"
                                   placeholder="Search by name, username, or card ID..."
                                   value="{{ request('search') }}">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <select name="role_id" class="form-select form-select-sm bg-black text-white border-secondary" onchange="this.form.submit()">
                            <option value="">All Roles</option>
                            @foreach($roles as $role)
                                <option value="{{ $role->id }}" {{ (string) $roleId === (string) $role->id ? 'selected' : '' }}>
                                    {{ strtoupper($role->name) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 d-flex gap-2">
                        <button type="submit" class="btn btn-outline-warning btn-sm">Filter</button>
                        @if(request()->filled('search') || request()->filled('role_id'))
                            <a href="{{ route('users.index', ['status' => $status]) }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                        @endif
                    </div>
                </form>
            </div>
        </div>

        <div class="card border-0 text-white shadow" style="background:#111;">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-dark table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Username</th>
                                <th>Card ID</th>
                                <th>Role</th>
                                <th>Permissions</th>
                                <th>Status</th>
                                <th class="text-end" style="width: 180px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($users as $user)
                                @php
                                    $perms = $user->permissions();
                                    $previewPerms = $perms->take(4);
                                    $extraCount = max(0, $perms->count() - 4);
                                @endphp
                                <tr>
                                    <td class="fw-bold text-white">{{ $user->name }}</td>
                                    <td><code class="text-info">{{ $user->username }}</code></td>
                                    <td class="text-secondary font-monospace small">{{ $user->card_id ?: '—' }}</td>
                                    <td>
                                        <span class="badge bg-dark border border-warning text-warning">
                                            {{ strtoupper($user->role?->name ?? 'N/A') }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-wrap gap-1 align-items-center">
                                            @forelse($previewPerms as $permission)
                                                <span class="badge bg-secondary" style="font-size:10px;">{{ strtoupper($permission) }}</span>
                                            @empty
                                                <span class="text-secondary small">None</span>
                                            @endforelse
                                            @if($extraCount > 0)
                                                <span class="badge bg-dark border border-info text-info"
                                                      style="font-size:10px;"
                                                      title="{{ $perms->implode(', ') }}">
                                                    +{{ $extraCount }} more
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        @if($user->isActive())
                                            <span class="badge bg-success">ACTIVE</span>
                                        @else
                                            <span class="badge bg-danger">INACTIVE</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <div class="d-inline-flex gap-1">
                                            @if(auth()->user()?->hasPermission('edit-users'))
                                                <a href="{{ route('users.edit', $user) }}" class="btn btn-outline-primary btn-sm">Edit</a>
                                            @endif

                                            @if(auth()->user()?->hasPermission('deactivate-users'))
                                                @if($user->isActive())
                                                    @if(auth()->id() === $user->id)
                                                        <button type="button" class="btn btn-outline-secondary btn-sm" disabled title="Cannot deactivate your own account">
                                                            Deactivate
                                                        </button>
                                                    @else
                                                        <form method="POST" action="{{ route('users.deactivate', $user) }}" class="d-inline">
                                                            @csrf
                                                            @method('PATCH')
                                                            <button type="submit" class="btn btn-outline-danger btn-sm">Deactivate</button>
                                                        </form>
                                                    @endif
                                                @else
                                                    <form method="POST" action="{{ route('users.restore', $user) }}" class="d-inline">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="submit" class="btn btn-outline-success btn-sm">Restore</button>
                                                    </form>
                                                @endif
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-secondary">No users found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        @if($users->hasPages())
            <div class="mt-3">
                {{ $users->withQueryString()->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
