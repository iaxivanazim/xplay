<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Chip extends Model
{
    public const CHIP_IMAGE_FILES = [
        1 => 'blue.png',
        2 => 'pink 2.png',
        3 => 'oren.png',
        4 => 'green.png',
        5 => '6.png',
    ];

    protected $fillable = [
        'preset_name',
        'chip_1_value',
        'chip_2_value',
        'chip_3_value',
        'chip_4_value',
        'chip_5_value',
        'base_value',
        'status'
    ];

    protected $casts = [
        'status' => 'boolean',
    ];

    public static function imageUrl(int $position): string
    {
        $filename = self::CHIP_IMAGE_FILES[$position] ?? self::CHIP_IMAGE_FILES[1];

        return asset('images/Chips/' . rawurlencode($filename));
    }

    public static function imageUrls(): array
    {
        $urls = [];
        foreach (array_keys(self::CHIP_IMAGE_FILES) as $position) {
            $urls[$position] = self::imageUrl($position);
        }

        return $urls;
    }

    public static function formatDisplayValue(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        if (is_numeric($value)) {
            $formatted = number_format((float) $value, 2, '.', '');

            return str_contains($formatted, '.')
                ? rtrim(rtrim($formatted, '0'), '.')
                : $formatted;
        }

        return (string) $value;
    }

    /**
     * Resolve a bet amount into visual chip tokens using ONLY the configured preset chips and values.
     *
     * @return array<int, array{position:int, image:string, value:string, numeric:float, count:int}>
     */
    public static function breakdownAmountForPreset(mixed $amount, self|array|null $preset = null): array
    {
        $numericAmount = (float) $amount;
        if ($numericAmount <= 0) {
            return [];
        }

        $denominations = self::extractPresetDenominations($preset);
        if (empty($denominations)) {
            return [[
                'position' => 1,
                'image'    => self::imageUrl(1),
                'value'    => self::formatDisplayValue($numericAmount),
                'numeric'  => $numericAmount,
                'count'    => 1,
            ]];
        }

        $targetCents = (int) round($numericAmount * 100);
        $tokens = self::greedyChipBreakdown($targetCents, $denominations);

        if ($tokens['remaining'] > 0) {
            $exact = self::findExactChipBreakdown($targetCents, $denominations);
            if ($exact !== null) {
                $tokens = ['items' => $exact, 'remaining' => 0];
            } else {
                $smallest = end($denominations);
                if (empty($tokens['items']) || $tokens['remaining'] >= (int) round($smallest['cents'] / 2)) {
                    $tokens['items'][] = $smallest;
                }
            }
        }

        return self::collapseStackedChipTokens($tokens['items']);
    }

    private static function extractPresetDenominations(self|array|null $preset): array
    {
        if (!$preset) {
            return [];
        }

        $denominations = [];
        if ($preset instanceof self) {
            foreach (range(1, 5) as $pos) {
                $num = (float) $preset->{"chip_{$pos}_value"};
                if ($num > 0) {
                    $denominations[] = [
                        'position' => $pos,
                        'image'    => self::imageUrl($pos),
                        'value'    => self::formatDisplayValue($num),
                        'numeric'  => $num,
                        'cents'    => (int) round($num * 100),
                    ];
                }
            }
        } else {
            foreach (($preset['chips'] ?? []) as $entry) {
                $pos = (int) ($entry['position'] ?? 0);
                $num = (float) ($entry['value'] ?? 0);
                if ($pos >= 1 && $pos <= 5 && $num > 0) {
                    $denominations[] = [
                        'position' => $pos,
                        'image'    => $entry['image'] ?? self::imageUrl($pos),
                        'value'    => self::formatDisplayValue($num),
                        'numeric'  => $num,
                        'cents'    => (int) round($num * 100),
                    ];
                }
            }
        }

        usort($denominations, fn ($a, $b) => ($b['cents'] <=> $a['cents']) ?: ($b['position'] <=> $a['position']));

        return $denominations;
    }

    private static function greedyChipBreakdown(int $targetCents, array $denominations, int $limit = 16): array
    {
        $remaining = $targetCents;
        $items = [];

        foreach ($denominations as $denom) {
            while ($remaining >= $denom['cents']) {
                $items[] = $denom;
                $remaining -= $denom['cents'];
                if (count($items) >= $limit) {
                    return ['items' => $items, 'remaining' => $remaining];
                }
            }
        }

        return ['items' => $items, 'remaining' => $remaining];
    }

    private static function findExactChipBreakdown(int $targetCents, array $denominations, int $maxChips = 10): ?array
    {
        $best = null;

        $search = function (int $startIdx, int $remaining, array $current) use (&$search, &$best, $denominations, $maxChips): void {
            if ($remaining === 0) {
                if ($best === null || count($current) < count($best)) {
                    $best = $current;
                }
                return;
            }

            if (count($current) >= $maxChips || ($best !== null && count($current) + 1 >= count($best))) {
                return;
            }

            $count = count($denominations);
            for ($i = $startIdx; $i < $count; $i++) {
                $coin = $denominations[$i];
                if ($coin['cents'] > $remaining) {
                    continue;
                }
                if ($coin['cents'] * ($maxChips - count($current)) < $remaining) {
                    break;
                }
                $current[] = $coin;
                $search($i, $remaining - $coin['cents'], $current);
                array_pop($current);
            }
        };

        $search(0, $targetCents, []);

        return $best;
    }

    private static function collapseStackedChipTokens(array $items, int $maxIndividual = 4): array
    {
        if (count($items) <= $maxIndividual) {
            return array_map(fn ($item) => [
                'position' => $item['position'],
                'image'    => $item['image'],
                'value'    => $item['value'],
                'numeric'  => $item['numeric'],
                'count'    => 1,
            ], $items);
        }

        $grouped = [];
        foreach ($items as $item) {
            $key = $item['position'] . ':' . $item['value'];
            if (!isset($grouped[$key])) {
                $grouped[$key] = [
                    'position' => $item['position'],
                    'image'    => $item['image'],
                    'value'    => $item['value'],
                    'numeric'  => $item['numeric'],
                    'count'    => 0,
                ];
            }
            $grouped[$key]['count']++;
        }

        return array_values($grouped);
    }

    public function gameConfigs()
    {
        return $this->hasMany(GameConfig::class, 'chip_preset_id');
    }

    public function toApiArray(): array
    {
        $chips = [];
        foreach (range(1, 5) as $pos) {
            $chips[] = [
                'position' => $pos,
                'value'    => $this->{"chip_{$pos}_value"},
                'image'    => self::imageUrl($pos),
            ];
        }

        return [
            'id'          => $this->id,
            'preset_name' => $this->preset_name,
            'base_value'  => $this->base_value,
            'chips'       => $chips,
        ];
    }
}
