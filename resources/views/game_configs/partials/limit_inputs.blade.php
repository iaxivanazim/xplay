@php
    $definitions = \App\Models\GameConfig::limitDefinitions()[$groupKey] ?? [];
    $defaultBoardMax = $gameConfig ? $gameConfig->max_board_bet : 10000;
@endphp

@foreach($definitions as $prefix => $meta)
    <div class="col-md-6">
        <label class="form-label text-secondary small">{{ $meta['label'] }} (Min - Max)</label>
        <div class="input-group">
            <input type="number" step="0.01" min="0" name="{{ $prefix }}_min"
                class="form-control bg-black text-white border-secondary" placeholder="Min"
                value="{{ old($prefix . '_min', $gameConfig ? $gameConfig->{$prefix . '_min'} : $meta['default_min']) }}">
            <input type="number" step="0.01" min="0" name="{{ $prefix }}_max"
                class="form-control bg-black text-white border-secondary" placeholder="Max"
                value="{{ old($prefix . '_max', $gameConfig ? $gameConfig->{$prefix . '_max'} : $meta['default_max']) }}">
        </div>
    </div>
@endforeach

<div class="col-md-6">
    <label class="form-label text-secondary small">Max Board Bet</label>
    <input type="number" step="0.01" min="0" name="max_board_bet"
        class="form-control bg-black text-white border-secondary" placeholder="e.g. 10000"
        value="{{ old('max_board_bet', $defaultBoardMax) }}">
</div>
