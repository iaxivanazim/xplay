@php
    $chipSize = $size ?? 60;
    $textSize = $fontSize ?? 11;
    $isInteractive = $interactive ?? false;
    $baseText = $chip ? \App\Models\Chip::formatDisplayValue($chip->base_value) : '—';
@endphp

<div class="d-flex align-items-center flex-wrap gap-2" @if($isInteractive) id="chipPreview" @endif>
    @for ($i = 1; $i <= 5; $i++)
        @php
            $chipVal = $chip ? \App\Models\Chip::formatDisplayValue($chip->{'chip_' . $i . '_value'}) : '—';
        @endphp
        <div class="casino-chip" style="width:{{ $chipSize }}px; height:{{ $chipSize }}px; margin:0;">
            <img src="{{ \App\Models\Chip::imageUrl($i) }}"
                alt="Chip {{ $i }}"
                class="casino-chip-img">
            <span class="{{ $isInteractive ? 'chip-preview-val ' : '' }}casino-chip-value fw-bold"
                style="font-size:{{ $textSize }}px;">{{ $chipVal }}</span>
        </div>
    @endfor

    <div class="px-1">
        <div style="width:1px; height:{{ max(34, $chipSize - 4) }}px; background: linear-gradient(to bottom, transparent, #ffc107, transparent);"></div>
    </div>

    <div class="text-center">
        <label class="text-warning d-block mb-0" style="font-size:{{ $chipSize >= 56 ? '11px' : '10px' }}; letter-spacing:0.05em;">BASE</label>
        <span @if($isInteractive) id="basePreview" @endif class="text-white fw-bold" style="font-size:{{ $chipSize >= 56 ? '14px' : '12px' }};">{{ $baseText }}</span>
    </div>
</div>
