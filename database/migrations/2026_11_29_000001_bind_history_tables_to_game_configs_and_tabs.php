<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * History tables originally created with table_id FK pointing at game_tables (later renamed tabs).
     */
    private array $legacyFkTables = [
        'baccarat_history',
        'andarbahar_history',
        'dragontiger_history',
        'threecardpoker_history',
        'blackjack_history',
        'miniflush_history',
        'casinowar_history',
        'roulette_history',
    ];

    /**
     * Active history tables mapped to valid GameType codes.
     */
    private array $activeHistoryGameCodes = [
        'baccarat_history'   => ['BAC'],
        'andarbahar_history' => ['AB'],
        'roulette_history'   => ['ROL', 'ROU'],
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach ($this->legacyFkTables as $tableName) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            $this->dropTableIdForeignKeys($tableName);
            $this->ensureTableIdIndex($tableName);
        }

        foreach (array_keys($this->activeHistoryGameCodes) as $tableName) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (!Schema::hasColumn($tableName, 'game_config_id')) {
                    $table->foreignId('game_config_id')
                        ->nullable()
                        ->after('table_id')
                        ->constrained('game_configs')
                        ->nullOnDelete();
                }

                if (!Schema::hasColumn($tableName, 'resolved_tab_id')) {
                    $table->foreignId('resolved_tab_id')
                        ->nullable()
                        ->after('tab_id')
                        ->constrained('tabs')
                        ->nullOnDelete();
                }
            });
        }

        $this->backfillPrimaryTabConfigs();
        $this->backfillHistoryBindings();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (array_keys($this->activeHistoryGameCodes) as $tableName) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (Schema::hasColumn($tableName, 'game_config_id')) {
                    $table->dropForeign([$this->fkColumn('game_config_id')]);
                    $table->dropColumn('game_config_id');
                }

                if (Schema::hasColumn($tableName, 'resolved_tab_id')) {
                    $table->dropForeign([$this->fkColumn('resolved_tab_id')]);
                    $table->dropColumn('resolved_tab_id');
                }
            });
        }
    }

    private function fkColumn(string $column): string
    {
        return $column;
    }

    /**
     * Drop any foreign key on table_id referencing tabs or game_tables so station GameConfig IDs can be stored.
     */
    private function dropTableIdForeignKeys(string $tableName): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if (!in_array($driver, ['mysql', 'mariadb'], true)) {
            return;
        }

        $database = Schema::getConnection()->getDatabaseName();
        $constraints = DB::select(
            'SELECT CONSTRAINT_NAME
             FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = ?
               AND TABLE_NAME = ?
               AND COLUMN_NAME = ?
               AND REFERENCED_TABLE_NAME IN (?, ?)',
            [$database, $tableName, 'table_id', 'tabs', 'game_tables']
        );

        foreach ($constraints as $constraint) {
            $name = str_replace('`', '', $constraint->CONSTRAINT_NAME);
            DB::statement("ALTER TABLE `{$tableName}` DROP FOREIGN KEY `{$name}`");
        }
    }

    /**
     * Ensure table_id stays indexed after dropping its erroneous foreign key.
     */
    private function ensureTableIdIndex(string $tableName): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if (!in_array($driver, ['mysql', 'mariadb'], true)) {
            return;
        }

        $database = Schema::getConnection()->getDatabaseName();
        $hasIndex = DB::selectOne(
            'SELECT INDEX_NAME
             FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = ?
               AND TABLE_NAME = ?
               AND COLUMN_NAME = ?
               AND SEQ_IN_INDEX = 1
             LIMIT 1',
            [$database, $tableName, 'table_id']
        );

        if (!$hasIndex) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $table->index('table_id', "{$tableName}_table_id_idx");
            });
        }
    }

    /**
     * Ensure every tab's primary game_config_id is also present in tab_game_configs.
     */
    private function backfillPrimaryTabConfigs(): void
    {
        if (!Schema::hasTable('tabs') || !Schema::hasTable('tab_game_configs')) {
            return;
        }

        $tabs = DB::table('tabs')->whereNotNull('game_config_id')->get(['id', 'game_config_id']);
        $now = now();

        foreach ($tabs as $tab) {
            $exists = DB::table('tab_game_configs')
                ->where('tab_id', $tab->id)
                ->where('game_config_id', $tab->game_config_id)
                ->exists();

            if (!$exists && DB::table('game_configs')->where('id', $tab->game_config_id)->exists()) {
                DB::table('tab_game_configs')->insert([
                    'tab_id'         => $tab->id,
                    'game_config_id' => $tab->game_config_id,
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ]);
            }
        }
    }

    /**
     * Backfill game_config_id and resolved_tab_id on existing history rows.
     */
    private function backfillHistoryBindings(): void
    {
        if (!Schema::hasTable('game_configs') || !Schema::hasTable('game_types') || !Schema::hasTable('tabs')) {
            return;
        }

        $configs = DB::table('game_configs')
            ->join('game_types', 'game_types.id', '=', 'game_configs.game_type_id')
            ->select('game_configs.id', DB::raw('UPPER(game_types.code) as game_code'))
            ->get()
            ->keyBy('id');

        $tabs = DB::table('tabs')->get(['id', 'tab_number', 'table_name', 'game_config_id']);
        $tabById = [];
        $tabByNumber = [];
        $tabByName = [];

        foreach ($tabs as $tab) {
            $tabById[(int) $tab->id] = $tab;
            if ($tab->tab_number !== null && $tab->tab_number !== '') {
                $tabByNumber[(string) $tab->tab_number] = $tab;
            }
            if ($tab->table_name !== null && $tab->table_name !== '') {
                $tabByName[(string) $tab->table_name] = $tab;
            }
        }

        $tabAssignedConfigs = [];
        if (Schema::hasTable('tab_game_configs')) {
            foreach (DB::table('tab_game_configs')->get(['tab_id', 'game_config_id']) as $pivot) {
                $tabAssignedConfigs[(int) $pivot->tab_id][] = (int) $pivot->game_config_id;
            }
        }

        foreach ($this->activeHistoryGameCodes as $tableName => $expectedCodes) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            $rows = DB::table($tableName)->get(['id', 'table_id', 'tab_id', 'game_config_id', 'resolved_tab_id']);

            foreach ($rows as $row) {
                $resolvedTab = null;
                $tabKey = trim((string) ($row->tab_id ?? ''));

                if ($tabKey !== '') {
                    $resolvedTab = $tabByNumber[$tabKey]
                        ?? (ctype_digit($tabKey) ? ($tabById[(int) $tabKey] ?? null) : null)
                        ?? $tabByName[$tabKey]
                        ?? null;
                }

                if (!$resolvedTab && $tabKey === '' && $row->table_id !== null) {
                    $resolvedTab = $tabById[(int) $row->table_id] ?? null;
                }

                $resolvedTabId = $resolvedTab ? (int) $resolvedTab->id : null;

                $resolvedConfigId = null;
                if ($row->table_id !== null && isset($configs[(int) $row->table_id])) {
                    $candidate = $configs[(int) $row->table_id];
                    if (in_array($candidate->game_code, $expectedCodes, true)) {
                        $resolvedConfigId = (int) $candidate->id;
                    }
                }

                if ($resolvedConfigId === null && $resolvedTabId !== null) {
                    $candidateConfigIds = $tabAssignedConfigs[$resolvedTabId] ?? [];
                    if ($resolvedTab->game_config_id !== null) {
                        array_unshift($candidateConfigIds, (int) $resolvedTab->game_config_id);
                    }
                    foreach (array_unique($candidateConfigIds) as $cid) {
                        if (isset($configs[$cid]) && in_array($configs[$cid]->game_code, $expectedCodes, true)) {
                            $resolvedConfigId = $cid;
                            break;
                        }
                    }
                }

                $updates = [];
                if ($row->game_config_id === null && $resolvedConfigId !== null) {
                    $updates['game_config_id'] = $resolvedConfigId;
                }
                if ($row->resolved_tab_id === null && $resolvedTabId !== null) {
                    $updates['resolved_tab_id'] = $resolvedTabId;
                }

                if (!empty($updates)) {
                    DB::table($tableName)->where('id', $row->id)->update($updates);
                }
            }
        }
    }
};
