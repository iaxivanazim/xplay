@props(['bets' => [], 'chipPreset' => null])

@if(!empty($bets))
  <div class="chips-stack">
    @foreach($bets as $b)
      @php
        $tokens = \App\Models\Chip::breakdownAmountForPreset($b['amount'] ?? 0, $chipPreset);
        $isWin = !empty($b['is_win']);
        $tabLabel = $b['tab_id'] ?? 'Tab';
        $titleText = $tabLabel . ': $' . number_format((float)($b['amount'] ?? 0), 2)
          . ' (' . ($isWin ? 'Won $' . number_format((float)($b['win_amount'] ?? 0), 2) : 'Lost') . ')';
      @endphp
      @foreach($tokens as $tok)
        @php
          $len = strlen((string) $tok['value']);
          $sizeCls = $len >= 5 ? 'is-compact' : ($len >= 4 ? 'is-mid' : '');
        @endphp
        <span class="casino-chip board-chip {{ $isWin ? 'chip-win' : 'chip-lost' }}"
              data-tab="{{ $b['tab_id'] ?? '' }}"
              title="{{ $titleText }}">
          <img src="{{ $tok['image'] }}" alt="Chip {{ $tok['value'] }}" class="board-chip-img">
          <span class="board-chip-val {{ $sizeCls }}">{{ $tok['value'] }}</span>
          @if(($tok['count'] ?? 1) > 1)
            <span class="board-chip-mult">&times;{{ $tok['count'] }}</span>
          @endif
        </span>
      @endforeach
    @endforeach
  </div>
@endif
