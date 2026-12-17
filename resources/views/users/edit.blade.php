<x-app-layout>
    <div class="content-wrapper p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="text-warning mb-0">
                <i class="bi bi-person-gear me-2"></i>Edit User &mdash; {{ $user->name }}
            </h5>
            <a href="{{ route('users.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i>Back to Users
            </a>
        </div>

        <div class="card border-0 text-white shadow" style="background:#111;">
            <div class="card-body p-4">
                <form method="POST" action="{{ route('users.update', $user) }}">
                    @csrf
                    @method('PUT')

                    @include('users.partials.form', [
                        'user' => $user,
                        'roles' => $roles,
                    ])

                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-warning fw-bold px-4">
                            <i class="bi bi-check2-circle me-1"></i>Update User
                        </button>
                        <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
