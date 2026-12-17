@php
    $selectedPrimaryId  = (string) old('game_config_id', $tab?->game_config_id ?? '');
    $selectedAssignedIds = array_map('strval', (array) old('game_configs', $assignedConfigIds ?? []));
    $isEdit = isset($tab) && $tab !== null;
@endphp

<div class="card border-0 mb-4" style="background:#111; box-shadow: 0 0 25px rgba(255,215,0,0.05);">
    <div class="card-header bg-transparent border-secondary text-warning fw-bold">
        <i class="bi bi-controller me-2"></i>Game Configuration Assignment
    </div>
    <div class="card-body p-4">
        <div class="mb-4">
            <label class="form-label text-secondary small">Primary Default Game Config <span class="text-danger">*</span></label>
            <select name="game_config_id" id="primary_game_config_select" class="form-select bg-black text-white border-secondary" required>
                @if(!$isEdit)
                    <option value="">Select Primary Game Config</option>
                @endif
                @foreach($gameConfigs as $cfg)
                    <option value="{{ $cfg->id }}" {{ $selectedPrimaryId === (string) $cfg->id ? 'selected' : '' }}>
                        {{ $cfg->name }} ({{ $cfg->gameType?->name }}) - Bets: {{ $cfg->min_bet }} to {{ $cfg->max_bet }}
                    </option>
                @endforeach
            </select>
            <div class="form-text text-secondary" style="font-size:11px;">
                Required primary Game Config for this tab. It cannot be unassigned unless another config is selected as primary.
            </div>
        </div>

        <div>
            <label class="form-label text-secondary small mb-2">
                Additional Available Game Configs for this Tab (Multi-Game Tab)
            </label>
            <div class="row g-2">
                @foreach($gameConfigs as $cfg)
                    @php
                        $isPrimary = $selectedPrimaryId !== '' && $selectedPrimaryId === (string) $cfg->id;
                        $isChecked = $isPrimary || in_array((string) $cfg->id, $selectedAssignedIds, true);
                    @endphp
                    <div class="col-md-6">
                        <div class="d-flex align-items-center justify-content-between p-2 rounded config-checkbox-card"
                             data-config-id="{{ $cfg->id }}"
                             style="background:#161f28; border:1px solid {{ $isPrimary ? '#f59e0b' : '#233547' }};">
                            <div class="d-flex align-items-center">
                                <input class="form-check-input me-2 config-checkbox"
                                       type="checkbox"
                                       name="game_configs[]"
                                       value="{{ $cfg->id }}"
                                       id="cfg_{{ $cfg->id }}"
                                       {{ $isChecked ? 'checked' : '' }}
                                       {{ $isPrimary ? 'disabled' : '' }}
                                       title="{{ $isPrimary ? 'Primary game config cannot be unassigned' : '' }}">
                                <label class="form-check-label text-white small" for="cfg_{{ $cfg->id }}">
                                    <strong>{{ $cfg->name }}</strong>
                                    <span class="text-secondary d-block" style="font-size:10px;">
                                        {{ $cfg->gameType?->name }}
                                        @if(!$cfg->is_active)
                                            &bull; <span class="text-warning">Inactive</span>
                                        @endif
                                    </span>
                                </label>
                            </div>
                            <span class="badge bg-warning text-dark primary-config-badge {{ $isPrimary ? '' : 'd-none' }}" style="font-size:10px;">
                                Primary
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="form-text text-secondary mt-2" style="font-size:11px;">
                {{ $isEdit
                    ? 'Uncheck any additional game config to unassign it from this tab. The primary game config cannot be removed as every tab must have at least one game config assigned.'
                    : 'One tab can have multiple Game Configs assigned. Players can switch games at the tab.' }}
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const primarySelect = document.getElementById('primary_game_config_select');
        if (!primarySelect) return;

        function syncPrimaryConfigCheckbox() {
            const primaryId = primarySelect.value;
            document.querySelectorAll('.config-checkbox-card').forEach(card => {
                const cfgId = card.dataset.configId;
                const checkbox = card.querySelector('.config-checkbox');
                const badge = card.querySelector('.primary-config-badge');
                const isPrimary = primaryId !== '' && cfgId === primaryId;

                if (isPrimary) {
                    checkbox.checked = true;
                    checkbox.disabled = true;
                    checkbox.title = 'Primary game config cannot be unassigned';
                    card.style.borderColor = '#f59e0b';
                    badge?.classList.remove('d-none');
                } else {
                    checkbox.disabled = false;
                    checkbox.title = '';
                    card.style.borderColor = '#233547';
                    badge?.classList.add('d-none');
                }
            });
        }

        primarySelect.addEventListener('change', syncPrimaryConfigCheckbox);
        syncPrimaryConfigCheckbox();
    });
</script>
