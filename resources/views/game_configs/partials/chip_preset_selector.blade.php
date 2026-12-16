@php
    $selectedId = old('chip_preset_id', $gameConfig?->chip_preset_id);
    $selectedPreset = $selectedId
        ? $chipPresets->firstWhere('id', (int) $selectedId)
        : null;
@endphp

<div class="card border-0 mb-4" style="background:#111; box-shadow: 0 0 25px rgba(255,215,0,0.05);">
    <div class="card-header bg-transparent border-secondary d-flex justify-content-between align-items-center">
        <span class="text-warning fw-bold">
            <i class="bi bi-coin me-2"></i>Chip Preset
        </span>
        <a href="{{ route('chips.index') }}" class="text-warning small text-decoration-none">
            <i class="bi bi-sliders me-1"></i>Manage Presets
        </a>
    </div>
    <div class="card-body p-4">
        <div class="row g-3 align-items-center">
            <div class="col-md-5">
                <label for="chipPresetSelect" class="form-label text-secondary small">Select Chip Preset</label>
                <select name="chip_preset_id" id="chipPresetSelect"
                    class="form-select bg-black text-white border-secondary">
                    <option value="">-- Select Chip Preset --</option>
                    @foreach ($chipPresets as $chip)
                        <option value="{{ $chip->id }}"
                            data-chips="{{ json_encode([$chip->chip_1_value, $chip->chip_2_value, $chip->chip_3_value, $chip->chip_4_value, $chip->chip_5_value]) }}"
                            data-base="{{ $chip->base_value }}"
                            {{ (string) $selectedId === (string) $chip->id ? 'selected' : '' }}>
                            {{ $chip->preset_name }}{{ !$chip->status ? ' (Inactive)' : '' }}
                        </option>
                    @endforeach
                </select>
                @if($chipPresets->isEmpty())
                    <div class="form-text text-warning" style="font-size:11px;">
                        No active chip presets available.
                        <a href="{{ route('chips.index') }}" class="text-warning text-decoration-underline">Create one in Chip Presets</a>.
                    </div>
                @else
                    <div class="form-text text-secondary" style="font-size:11px;">
                        Each Game Configuration can use one Chip Preset (5 chip values + base value).
                    </div>
                @endif
            </div>

            {{-- Live chip preview --}}
            <div class="col-md-7 d-flex justify-content-md-end">
                @include('chips.partials.preset_preview', [
                    'chip' => $selectedPreset,
                    'size' => 60,
                    'fontSize' => 11,
                    'interactive' => true,
                ])
            </div>
        </div>
    </div>
</div>
