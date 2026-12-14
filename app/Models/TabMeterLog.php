<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Immutable audit and deduplication log for Tab continuous meter increments.
 */
class TabMeterLog extends Model
{
    protected $table = 'tab_meter_logs';

    protected $fillable = [
        'tab_id',
        'session_id',
        'category',
        'event_type',
        'source',
        'game_no',
        'game_type',
        'reference',
        'coin_in_delta',
        'coin_out_delta',
        'total_in_delta',
        'total_out_delta',
        'manual_add_credit_delta',
        'cancel_credit_delta',
        'games_played_delta',
        'notes',
        'metadata',
    ];

    protected $casts = [
        'session_id'              => 'integer',
        'coin_in_delta'           => 'decimal:2',
        'coin_out_delta'          => 'decimal:2',
        'total_in_delta'          => 'decimal:2',
        'total_out_delta'         => 'decimal:2',
        'manual_add_credit_delta' => 'decimal:2',
        'cancel_credit_delta'     => 'decimal:2',
        'games_played_delta'      => 'integer',
        'metadata'                => 'array',
    ];

    public function tab()
    {
        return $this->belongsTo(Tab::class, 'tab_id');
    }

    public function session()
    {
        return $this->belongsTo(TabSession::class, 'session_id', 'session_id');
    }
}
