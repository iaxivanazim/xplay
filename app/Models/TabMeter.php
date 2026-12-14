<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Continuous cumulative lifetime meters per Tab.
 * Never resets across player sessions, cashouts, or game day transitions.
 */
class TabMeter extends Model
{
    protected $table = 'tab_meters';

    protected $fillable = [
        'tab_id',
        'coin_in',
        'coin_out',
        'total_in',
        'total_out',
        'manual_add_credit',
        'cancel_credit',
        'games_played',
        'last_event_at',
    ];

    protected $casts = [
        'coin_in'           => 'decimal:2',
        'coin_out'          => 'decimal:2',
        'total_in'          => 'decimal:2',
        'total_out'         => 'decimal:2',
        'manual_add_credit' => 'decimal:2',
        'cancel_credit'     => 'decimal:2',
        'games_played'      => 'integer',
        'last_event_at'     => 'datetime',
    ];

    public function tab()
    {
        return $this->belongsTo(Tab::class, 'tab_id');
    }

    /**
     * Net Win = Coin In - Coin Out (total wagered minus gameplay winnings awarded).
     */
    public function getNetWinAttribute(): float
    {
        return round((float) $this->coin_in - (float) $this->coin_out, 2);
    }

    /**
     * Actual Return To Player (%) = (Coin Out / Coin In) * 100.
     */
    public function getRtpAttribute(): float
    {
        $coinIn = (float) $this->coin_in;
        if ($coinIn <= 0) {
            return 0.00;
        }

        return round(((float) $this->coin_out / $coinIn) * 100, 2);
    }
}
