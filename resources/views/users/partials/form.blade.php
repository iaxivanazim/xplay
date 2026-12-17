@php
    $isEdit = isset($user) && $user !== null;
    $selectedRoleId = (string) old('role_id', $user?->role_id ?? '');
    $selectedStatus = (string) old('status', $user?->status ?? '1');
@endphp

<div class="row g-3 mb-3">
    <div class="col-md-6">
        <label class="form-label text-secondary small">Full Name <span class="text-danger">*</span></label>
        <input type="text"
               name="name"
               value="{{ old('name', $user?->name) }}"
               class="form-control bg-black text-white border-secondary @error('name') is-invalid @enderror"
               placeholder="e.g. John Doe"
               required>
        @error('name')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6">
        <label class="form-label text-secondary small">Username <span class="text-danger">*</span></label>
        <input type="text"
               name="username"
               value="{{ old('username', $user?->username) }}"
               class="form-control bg-black text-white border-secondary @error('username') is-invalid @enderror"
               placeholder="e.g. cashier1"
               required>
        @error('username')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-6">
        <label class="form-label text-secondary small">Role <span class="text-danger">*</span></label>
        <select name="role_id"
                class="form-select bg-black text-white border-secondary @error('role_id') is-invalid @enderror"
                required>
            <option value="">Select Role</option>
            @foreach($roles as $role)
                <option value="{{ $role->id }}" {{ $selectedRoleId === (string) $role->id ? 'selected' : '' }}>
                    {{ strtoupper($role->name) }} ({{ $role->slug }})
                </option>
            @endforeach
        </select>
        @error('role_id')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6">
        <label class="form-label text-secondary small">Card ID <span class="text-secondary">(Optional)</span></label>
        <input type="text"
               name="card_id"
               value="{{ old('card_id', $user?->card_id) }}"
               class="form-control bg-black text-white border-secondary @error('card_id') is-invalid @enderror"
               placeholder="Swipe or enter staff card ID"
               onkeydown="if(event.keyCode === 13) { event.preventDefault(); return false; }">
        @error('card_id')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-6">
        <label class="form-label text-secondary small">
            {{ $isEdit ? 'New Password (Optional)' : 'Password' }}
            @if(!$isEdit)<span class="text-danger">*</span>@endif
        </label>
        <input type="password"
               name="password"
               class="form-control bg-black text-white border-secondary @error('password') is-invalid @enderror"
               {{ $isEdit ? '' : 'required' }}>
        @error('password')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6">
        <label class="form-label text-secondary small">
            Confirm Password
            @if(!$isEdit)<span class="text-danger">*</span>@endif
        </label>
        <input type="password"
               name="password_confirmation"
               class="form-control bg-black text-white border-secondary"
               {{ $isEdit ? '' : 'required' }}>
    </div>
</div>

@if($isEdit)
    <div class="mb-3">
        <label class="form-label text-secondary small">Status <span class="text-danger">*</span></label>
        <select name="status" class="form-select bg-black text-white border-secondary @error('status') is-invalid @enderror" required>
            <option value="1" {{ $selectedStatus === '1' ? 'selected' : '' }}>ACTIVE</option>
            <option value="0" {{ $selectedStatus === '0' ? 'selected' : '' }} {{ auth()->id() === $user->id ? 'disabled' : '' }}>
                INACTIVE
            </option>
        </select>
        @if(auth()->id() === $user->id)
            <div class="form-text text-secondary" style="font-size:11px;">You cannot deactivate your own active account.</div>
        @endif
        @error('status')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
@endif
