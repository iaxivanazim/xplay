@php
    $definitions = \App\Models\GameConfig::limitDefinitions()[$groupKey] ?? [];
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

@if($groupKey !== 'AB')
    @php
        $sectionPrefix = $groupKey === 'BAC' ? 'baccarat' : 'roulette';
        $hasFormula    = $groupKey === 'ROULETTE';
    @endphp
    <div class="col-12" data-max-board-group="{{ $groupKey }}">
        <div class="row g-3 align-items-start">
            <div class="col-md-6">
                <label class="form-label text-secondary small" for="{{ $sectionPrefix }}_max_board_bet">Max Board Bet</label>
                <input type="number" step="0.01" min="0" name="max_board_bet" id="{{ $sectionPrefix }}_max_board_bet"
                    data-max-board-input
                    class="form-control bg-black text-white border-secondary"
                    placeholder="{{ $hasFormula ? 'Enter value >= Total Maximum (80%)' : 'Enter value >= highest limit Max' }}"
                    value="{{ old('max_board_bet', $gameConfig ? $gameConfig->max_board_bet : '') }}">
                <div id="{{ $sectionPrefix }}MaxBoardBetError" data-max-board-error class="invalid-feedback d-none small"></div>
                @if(!$hasFormula)
                    <div class="form-text text-secondary small">Must not be less than any configured limit max value.</div>
                @endif
            </div>
            @if($hasFormula)
                <div class="col-md-6">
                    <label class="form-label text-secondary small">Max Board Bet Formula</label>
                    <div id="{{ $sectionPrefix }}MaxBoardFormulaBox" class="p-2 rounded border border-secondary bg-black small">
                        <div class="text-warning fw-semibold">
                            Total Maximum (80%) = total(payout * max value) * 0.8
                        </div>
                        <div class="text-secondary mt-1">
                            Minimum Required Total Maximum (80%):
                            <strong id="{{ $sectionPrefix }}TotalMax80Value" data-total-max-display class="text-info">0.00</strong>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endif
