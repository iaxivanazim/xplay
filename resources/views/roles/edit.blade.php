<x-app-layout>
    <div class="content-wrapper p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="text-warning mb-0">
                <i class="bi bi-shield-check me-2"></i>Edit Role &mdash; {{ $role->name }}
            </h5>
            <a href="{{ route('roles.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i>Back to Roles
            </a>
        </div>

        <div class="card border-0 text-white shadow" style="background:#111;">
            <div class="card-body p-4">
                <form method="POST" action="{{ route('roles.update', $role) }}">
                    @csrf
                    @method('PUT')

                    @include('roles.partials.form', [
                        'role' => $role,
                        'permissions' => $permissions,
                        'selectedPermissions' => $selectedPermissions,
                    ])

                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-warning fw-bold px-4">
                            <i class="bi bi-check2-circle me-1"></i>Update Role
                        </button>
                        <a href="{{ route('roles.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
