@php
    $isEdit = isset($role) && $role !== null;
    $isProtected = $isEdit && $role->isProtectedSystemRole();
    $checkedIds = array_map('intval', (array) old('permissions', $selectedPermissions ?? []));
@endphp

<div class="row g-3 mb-3">
    <div class="col-md-6">
        <label class="form-label text-secondary small">Role Name <span class="text-danger">*</span></label>
        <input type="text"
               name="name"
               id="role_name_input"
               value="{{ old('name', $role?->name) }}"
               class="form-control bg-black text-white border-secondary @error('name') is-invalid @enderror"
               placeholder="e.g. Pit Supervisor"
               required>
        @error('name')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6">
        <label class="form-label text-secondary small">Slug <span class="text-danger">*</span></label>
        <input type="text"
               name="slug"
               id="role_slug_input"
               value="{{ old('slug', $role?->slug) }}"
               class="form-control bg-black text-white border-secondary font-monospace @error('slug') is-invalid @enderror"
               placeholder="e.g. pit-supervisor"
               {{ $isProtected ? 'readonly' : '' }}
               required>
        @if($isProtected)
            <div class="form-text text-warning" style="font-size:11px;">System admin slug is locked.</div>
        @endif
        @error('slug')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="mb-4">
    <label class="form-label text-secondary small">Description</label>
    <textarea name="description"
              rows="2"
              class="form-control bg-black text-white border-secondary @error('description') is-invalid @enderror"
              placeholder="Brief summary of responsibilities for this role...">{{ old('description', $role?->description) }}</textarea>
    @error('description')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<hr class="border-secondary">

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h6 class="text-warning fw-bold mb-0">
            <i class="bi bi-key me-1"></i>Module Permissions <span class="text-danger">*</span>
        </h6>
        <div class="text-secondary small">Select at least one permission aligned with XPLAY modules.</div>
    </div>
    <div class="d-flex align-items-center gap-2">
        <button type="button" class="btn btn-outline-warning btn-sm" id="selectAllPermsBtn">
            <i class="bi bi-check2-all me-1"></i>Select All
        </button>
        <button type="button" class="btn btn-outline-secondary btn-sm" id="deselectAllPermsBtn">
            Clear All
        </button>
    </div>
</div>

@error('permissions')
    <div class="alert alert-danger border-0 py-2 px-3 small mb-3" style="background:#2e1010; color:#eb5757;">
        {{ $message }}
    </div>
@enderror

<div class="row g-3">
    @foreach($permissions as $module => $modulePermissions)
        @php
            $moduleAllChecked = $modulePermissions->every(fn ($p) => in_array((int) $p->id, $checkedIds, true));
        @endphp
        <div class="col-12">
            <div class="p-3 rounded permission-module-card" style="background:#161f28; border:1px solid #233547;">
                <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom border-secondary">
                    <span class="text-warning fw-bold small text-uppercase">
                        {{ \App\Models\Permission::moduleLabel($module) }}
                    </span>
                    <div class="form-check mb-0">
                        <input type="checkbox"
                               class="form-check-input module-select-all"
                               id="mod_all_{{ $module }}"
                               data-module="{{ $module }}"
                               {{ $moduleAllChecked ? 'checked' : '' }}>
                        <label class="form-check-label text-secondary small" for="mod_all_{{ $module }}">
                            Select all
                        </label>
                    </div>
                </div>

                <div class="row g-2">
                    @foreach($modulePermissions as $permission)
                        <div class="col-md-4 col-lg-3">
                            <div class="form-check">
                                <input type="checkbox"
                                       name="permissions[]"
                                       value="{{ $permission->id }}"
                                       id="perm_{{ $permission->id }}"
                                       data-module="{{ $module }}"
                                       class="form-check-input role-perm-checkbox"
                                       {{ in_array((int) $permission->id, $checkedIds, true) ? 'checked' : '' }}>
                                <label class="form-check-label text-white small" for="perm_{{ $permission->id }}">
                                    {{ $permission->name }}
                                    <span class="text-secondary d-block font-monospace" style="font-size:10px;">{{ $permission->slug }}</span>
                                </label>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endforeach
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const nameInput = document.getElementById('role_name_input');
        const slugInput = document.getElementById('role_slug_input');
        let slugManuallyEdited = {{ $isEdit ? 'true' : 'false' }};

        if (slugInput && !slugInput.readOnly) {
            slugInput.addEventListener('input', () => { slugManuallyEdited = slugInput.value.trim() !== ''; });
        }

        if (nameInput && slugInput && !slugInput.readOnly) {
            nameInput.addEventListener('input', function () {
                if (slugManuallyEdited) return;
                slugInput.value = this.value
                    .toLowerCase()
                    .trim()
                    .replace(/\s+/g, '-')
                    .replace(/[^a-z0-9_-]/g, '');
            });
        }

        function syncModuleHeaderCheckbox(mod) {
            const boxes = Array.from(document.querySelectorAll(`.role-perm-checkbox[data-module="${mod}"]`));
            const toggle = document.querySelector(`.module-select-all[data-module="${mod}"]`);
            if (toggle && boxes.length > 0) {
                toggle.checked = boxes.every(b => b.checked);
            }
        }

        document.querySelectorAll('.module-select-all').forEach(toggle => {
            toggle.addEventListener('change', function () {
                const mod = this.dataset.module;
                document.querySelectorAll(`.role-perm-checkbox[data-module="${mod}"]`).forEach(cb => {
                    cb.checked = this.checked;
                });
            });
        });

        document.querySelectorAll('.role-perm-checkbox').forEach(cb => {
            cb.addEventListener('change', function () {
                syncModuleHeaderCheckbox(this.dataset.module);
            });
        });

        document.getElementById('selectAllPermsBtn')?.addEventListener('click', () => {
            document.querySelectorAll('.role-perm-checkbox, .module-select-all').forEach(cb => { cb.checked = true; });
        });

        document.getElementById('deselectAllPermsBtn')?.addEventListener('click', () => {
            document.querySelectorAll('.role-perm-checkbox, .module-select-all').forEach(cb => { cb.checked = false; });
        });
    });
</script>
