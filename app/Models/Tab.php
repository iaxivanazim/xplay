<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Tab extends Model
{
    protected $table = 'tabs';

    protected $fillable = [
        'tab_number',
        'table_name', // Used as Tab Name (e.g. Amatic-1, Apex-13)
        'game_type_id',
        'game_config_id',
        'active_mac',
        'ip_address',
        'float',
        'bet_index',
        'status', // 1=enabled, 0=disabled
        'lock_status', // 'unlocked', 'locked', 'break'
        'locked_at',
        'locked_by',
        'denomination',
        'last_seen_at',
        'connection_status', // 'online', 'offline', 'disconnected'
        'felt_color',
    ];

    protected $casts = [
        'status'       => 'boolean',
        'denomination' => 'decimal:4',
        'locked_at'    => 'datetime',
        'last_seen_at' => 'datetime',
    ];

    public function gameType()
    {
        return $this->belongsTo(GameType::class, 'game_type_id');
    }

    public function gameConfig()
    {
        return $this->belongsTo(GameConfig::class, 'game_config_id');
    }

    public function gameConfigs()
    {
        return $this->belongsToMany(GameConfig::class, 'tab_game_configs', 'tab_id', 'game_config_id')
            ->withPivot('is_active', 'assigned_by', 'assigned_at')
            ->withTimestamps();
    }

    public function tabGameConfigs()
    {
        return $this->hasMany(TabGameConfig::class, 'tab_id');
    }

    public function statusRecord()
    {
        return $this->hasOne(TabStatus::class, 'tab_id');
    }

    public function currentSession()
    {
        return $this->hasOne(TabSession::class, 'tab_id')
            ->where('status', 'active')
            ->latest('session_id');
    }

    public function sessions()
    {
        return $this->hasMany(TabSession::class, 'tab_id');
    }

    public function balanceLogs()
    {
        return $this->hasMany(TabBalanceLog::class, 'tab_id')->latest();
    }

    public function meter()
    {
        return $this->hasOne(TabMeter::class, 'tab_id');
    }

    public function meterLogs()
    {
        return $this->hasMany(TabMeterLog::class, 'tab_id')->latest('id');
    }

    public function ledgers()
    {
        return $this->hasMany(TableLedger::class, 'tab_id', 'id');
    }

    // Helper to get Tab Name
    public function getNameAttribute(): string
    {
        return $this->table_name ?: ('Tab-' . ($this->tab_number ?: $this->id));
    }

    // Helper to get Tab Number
    public function getNumberAttribute(): int
    {
        return (int) ($this->tab_number ?: $this->id);
    }

    /**
     * Heartbeat timeout threshold in seconds.
     * Devices not pinging within this interval are considered timed out and offline.
     */
    public const HEARTBEAT_TIMEOUT_SECONDS = 90;

    /**
     * Determine if the tab hardware is physically active and online ('A' status).
     * 
     * A tab is only online when:
     * 1. Both IP address and MAC address are registered (not null/empty).
     * 2. Its connection_status is 'online'.
     * 3. A constant heartbeat has been reported recently (last_seen_at within 90 seconds).
     */
    public function isOnline(): bool
    {
        if (empty(trim((string)$this->ip_address)) || empty(trim((string)$this->active_mac))) {
            return false;
        }

        if ($this->connection_status !== 'online') {
            return false;
        }

        if (!$this->last_seen_at) {
            return false;
        }

        return $this->last_seen_at->gte(now()->subSeconds(self::HEARTBEAT_TIMEOUT_SECONDS));
    }

    /**
     * Accessor for $tab->is_online.
     */
    public function getIsOnlineAttribute(): bool
    {
        return $this->isOnline();
    }

    /**
     * Synchronize stale connections in the database.
     * Any tab marked 'online' in database that lacks hardware bindings (IP/MAC)
     * or whose heartbeat has timed out is updated to 'offline'.
     */
    public static function syncStaleConnections(): int
    {
        $timeoutThreshold = now()->subSeconds(self::HEARTBEAT_TIMEOUT_SECONDS);

        $affected = static::where('connection_status', 'online')
            ->where(function ($query) use ($timeoutThreshold) {
                $query->whereNull('active_mac')
                    ->orWhere('active_mac', '')
                    ->orWhereNull('ip_address')
                    ->orWhere('ip_address', '')
                    ->orWhereNull('last_seen_at')
                    ->orWhere('last_seen_at', '<', $timeoutThreshold);
            })
            ->update(['connection_status' => 'offline']);

        if ($affected > 0) {
            TabStatus::where('connection_status', 'online')
                ->whereIn('tab_id', function ($query) {
                    $query->select('id')->from('tabs')->where('connection_status', 'offline');
                })
                ->update(['connection_status' => 'offline']);
        }

        return $affected;
    }

    /**
     * Assign a game config to this tab, optionally setting it as the primary config.
     */
    public function assignGameConfig(GameConfig $config, bool $setAsPrimary = false, ?int $assignedBy = null): void
    {
        DB::transaction(function () use ($config, $setAsPrimary, $assignedBy) {
            $tab = self::where('id', $this->id)->lockForUpdate()->firstOrFail();

            if ($setAsPrimary || $tab->game_config_id === null) {
                $tab->update([
                    'game_config_id' => $config->id,
                    'game_type_id'   => $config->game_type_id,
                ]);
                $tab->syncRecoveryPrimaryConfig($config->id);
            } elseif ($tab->game_config_id !== null) {
                // Keep primary config synced in pivot before adding additional configs.
                $tab->ensurePivotConfig((int) $tab->game_config_id, $assignedBy);
            }

            $tab->ensurePivotConfig($config->id, $assignedBy);
        });

        $this->refresh();
        $this->unsetRelation('gameConfig')->unsetRelation('gameConfigs')->unsetRelation('tabGameConfigs');
    }

    /**
     * Sync assigned game configs while always retaining the primary game config.
     *
     * @param  array<int, int|string>  $additionalConfigIds
     */
    public function syncGameConfigs(GameConfig $primaryConfig, array $additionalConfigIds = [], ?int $assignedBy = null): void
    {
        DB::transaction(function () use ($primaryConfig, $additionalConfigIds, $assignedBy) {
            $tab = self::where('id', $this->id)->lockForUpdate()->firstOrFail();

            $tab->update([
                'game_config_id' => $primaryConfig->id,
                'game_type_id'   => $primaryConfig->game_type_id,
            ]);
            $tab->syncRecoveryPrimaryConfig($primaryConfig->id);

            $configIds = array_values(array_unique(array_filter(
                array_merge([(int) $primaryConfig->id], array_map('intval', $additionalConfigIds)),
                fn (int $id) => $id > 0
            )));

            TabGameConfig::where('tab_id', $tab->id)
                ->whereNotIn('game_config_id', $configIds)
                ->delete();

            foreach ($configIds as $cfgId) {
                $tab->ensurePivotConfig($cfgId, $assignedBy);
            }
        });

        $this->refresh();
        $this->unsetRelation('gameConfig')->unsetRelation('gameConfigs')->unsetRelation('tabGameConfigs');
    }

    /**
     * Unassign a non-primary game config from this tab.
     * Prevents removing the primary config or leaving a tab with zero configs.
     *
     * @return array{success: bool, status: int, code: string, message: string}
     */
    public function unassignGameConfig(int $gameConfigId): array
    {
        $result = DB::transaction(function () use ($gameConfigId) {
            $tab = self::where('id', $this->id)->lockForUpdate()->firstOrFail();
            $configName = GameConfig::where('id', $gameConfigId)->value('name') ?? "#{$gameConfigId}";

            if ($tab->game_config_id !== null && (int) $tab->game_config_id === $gameConfigId) {
                return [
                    'success' => false,
                    'status'  => 422,
                    'code'    => 'PRIMARY_CONFIG_PROTECTED',
                    'message' => "Cannot unassign primary game config '{$configName}'. At least one primary game config must remain assigned to Tab '{$tab->table_name}'.",
                ];
            }

            $pivot = TabGameConfig::where('tab_id', $tab->id)
                ->where('game_config_id', $gameConfigId)
                ->first();

            if (!$pivot) {
                return [
                    'success' => false,
                    'status'  => 404,
                    'code'    => 'CONFIG_NOT_ASSIGNED',
                    'message' => "Game Config '{$configName}' is not assigned to Tab '{$tab->table_name}'.",
                ];
            }

            if ($tab->game_config_id !== null) {
                $tab->ensurePivotConfig((int) $tab->game_config_id);
            }

            $remainingCount = TabGameConfig::where('tab_id', $tab->id)
                ->where('game_config_id', '!=', $gameConfigId)
                ->count();

            if ($remainingCount < 1) {
                return [
                    'success' => false,
                    'status'  => 422,
                    'code'    => 'MINIMUM_CONFIG_REQUIRED',
                    'message' => "Cannot unassign '{$configName}'. A tab must have at least one game config assigned to it.",
                ];
            }

            $pivot->delete();

            return [
                'success' => true,
                'status'  => 200,
                'code'    => 'UNASSIGNED',
                'message' => "Game Config '{$configName}' unassigned from Tab '{$tab->table_name}'.",
            ];
        });

        $this->refresh();
        $this->unsetRelation('gameConfigs')->unsetRelation('tabGameConfigs');

        return $result;
    }

    /**
     * Format assigned game configs for dashboard/modal JSON payloads (primary first).
     *
     * @return array<int, array<string, mixed>>
     */
    public function assignedConfigsPayload(): array
    {
        if ($this->game_config_id !== null) {
            $this->ensurePivotConfig((int) $this->game_config_id);
        }

        $this->load(['gameConfigs.gameType']);

        return $this->gameConfigs
            ->sortByDesc(fn (GameConfig $c) => (int) $c->id === (int) $this->game_config_id)
            ->values()
            ->map(fn (GameConfig $c) => [
                'id'                     => $c->id,
                'name'                   => $c->name,
                'game'                   => $c->gameType?->name,
                'game_code'              => $c->gameType?->code,
                'min_bet'                => $c->min_bet,
                'max_bet'                => $c->max_bet,
                'is_active'              => (bool) $c->is_active,
                'is_primary'             => (int) $c->id === (int) $this->game_config_id,
                'andar_bahar_game_count' => $c->andar_bahar_game_count,
            ])
            ->all();
    }

    private function ensurePivotConfig(int $gameConfigId, ?int $assignedBy = null): void
    {
        TabGameConfig::firstOrCreate(
            [
                'tab_id'         => $this->id,
                'game_config_id' => $gameConfigId,
            ],
            [
                'is_active'   => 1,
                'assigned_by' => $assignedBy,
                'assigned_at' => now(),
            ]
        );
    }

    private function syncRecoveryPrimaryConfig(int $primaryConfigId): void
    {
        $status = $this->statusRecord;
        if ($status && is_array($status->recovery_data)) {
            $recData = $status->recovery_data;
            $recData['game_config_id'] = $primaryConfigId;
            $status->update(['recovery_data' => $recData]);
        }
    }
}
