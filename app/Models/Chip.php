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

    public function gameConfigs()
    {
        return $this->hasMany(GameConfig::class, 'chip_preset_id');
    }

    public function toApiArray(): array
    {
        return [
            'id'          => $this->id,
            'preset_name' => $this->preset_name,
            'base_value'  => $this->base_value,
            'chips'       => [
                ['position' => 1, 'value' => $this->chip_1_value],
                ['position' => 2, 'value' => $this->chip_2_value],
                ['position' => 3, 'value' => $this->chip_3_value],
                ['position' => 4, 'value' => $this->chip_4_value],
                ['position' => 5, 'value' => $this->chip_5_value],
            ],
        ];
    }
}
