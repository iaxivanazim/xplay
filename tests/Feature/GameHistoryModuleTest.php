<?php

namespace Tests\Feature;

use App\Models\AndarbaharHistory;
use App\Models\BaccaratHistory;
use App\Models\GameConfig;
use App\Models\GameTable;
use App\Models\GameType;
use App\Models\Permission;
use App\Models\Role;
use App\Models\RouletteHistory;
use App\Models\Tab;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class GameHistoryModuleTest extends TestCase
{
    use DatabaseTransactions;

    protected User $user;
    protected Tab $tab1;

    protected function setUp(): void
    {
        parent::setUp();

        $adminRole = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin']);
        $permView = Permission::firstOrCreate(['slug' => 'view-history'], ['name' => 'View History', 'module' => 'history']);
        $adminRole->permissions()->syncWithoutDetaching([$permView->id]);

        $this->user = User::where('username', 'admin')->first() ?? User::factory()->create(['role_id' => $adminRole->id]);
        $this->user->update(['role_id' => $adminRole->id]);

        $defaultGameType = GameType::firstOrCreate(['code' => 'ROL'], ['name' => 'Roulette', 'status' => 1]);
        $this->tab1 = Tab::firstOrCreate(['tab_number' => 1], [
            'table_name'   => 'Amatic-1',
            'game_type_id' => $defaultGameType->id,
            'status'       => 1,
            'float'        => 0,
        ]);
    }

    public function test_history_page_renders_tab_filter_and_removes_tab_id_filter(): void
    {
        $response = $this->actingAs($this->user)->get(route('history.index'));
        $response->assertStatus(200);

        // Verify "Tab" label is present in filter form
        $response->assertSee('<label class="form-label text-secondary small mb-1">Tab</label>', false);
        $response->assertSee('Amatic-1 (Tab #1)', false);

        // Verify redundant "Tab ID" filter label and input were removed from form
        $response->assertDontSee('<label class="form-label text-secondary small mb-1">Tab ID</label>', false);
        $response->assertDontSee('name="tab_id"', false);
    }

    public function test_api_stores_baccarat_history_without_explicit_datetime(): void
    {
        $payload = [
            'table_id'       => $this->tab1->id,
            'game_no'        => 'BAC-TEST-001',
            'shoe_no'        => 5,
            'player_cards'   => 'Ah,9c',
            'banker_cards'   => 'Kd,8s',
            'winner'         => 'player',
            'side_win'       => 'player_pair',
            'bet_position'   => 'player:100,player_pair:25',
            'bet_amount'     => 125,
            'win_amount'     => 200,
            'current_credit' => 1075,
        ];

        $response = $this->postJson('/api/v1/history/baccarat', $payload);
        $response->assertStatus(201);
        $response->assertJson(['success' => true]);

        $this->assertDatabaseHas('baccarat_history', [
            'game_no'  => 'BAC-TEST-001',
            'table_id' => $this->tab1->id,
            'winner'   => 'player',
        ]);
    }

    public function test_api_stores_andarbahar_history_without_explicit_datetime(): void
    {
        $payload = [
            'table_id'       => $this->tab1->id,
            'game_no'        => 'AB-TEST-001',
            'joker_card'     => 'Ks',
            'andar_cards'    => '4h,7d,Ks',
            'bahar_cards'    => '9c,Jd',
            'winner'         => 'andar',
            'bet_position'   => 'andar:100',
            'bet_amount'     => 100,
            'win_amount'     => 195,
            'current_credit' => 1095,
        ];

        $response = $this->postJson('/api/v1/history/andarbahar', $payload);
        $response->assertStatus(201);
        $response->assertJson(['success' => true]);

        $this->assertDatabaseHas('andarbahar_history', [
            'game_no'  => 'AB-TEST-001',
            'table_id' => $this->tab1->id,
            'winner'   => 'andar',
        ]);
    }

    public function test_baccarat_history_view_and_api(): void
    {
        BaccaratHistory::create([
            'table_id'       => $this->tab1->id,
            'tab_id'         => (string)$this->tab1->tab_number,
            'game_no'        => 'BAC-VERIFY-99',
            'shoe_no'        => 3,
            'player_cards'   => ['10h', '7c'],
            'banker_cards'   => ['9d', '4s'],
            'winner'         => 'player',
            'bet_position'   => ['player' => 50],
            'bet_amount'     => 50,
            'win_amount'     => 100,
            'current_credit' => 500,
            'date_time'      => now(),
        ]);

        // Test API by table
        $apiResp = $this->getJson("/api/v1/history/baccarat/table/{$this->tab1->id}");
        $apiResp->assertStatus(200);
        $apiResp->assertJsonFragment(['game_no' => 'BAC-VERIFY-99']);

        // Test Web View
        $webResp = $this->actingAs($this->user)->get(route('history.index', [
            'game'     => 'BAC',
            'table_id' => $this->tab1->id,
        ]));
        $webResp->assertStatus(200);
        $webResp->assertSee('BAC-VERIFY-99');
        $webResp->assertSee('PLAYER');
    }

    public function test_andarbahar_history_view_and_api(): void
    {
        $record = AndarbaharHistory::create([
            'table_id'       => $this->tab1->id,
            'tab_id'         => (string)$this->tab1->tab_number,
            'game_no'        => 'AB-VERIFY-88',
            'joker_card'     => 'Ah',
            'andar_cards'    => ['2c', 'Ah'],
            'bahar_cards'    => ['8s'],
            'winner'         => 'andar',
            'bet_position'   => ['andar' => 100],
            'bet_amount'     => 100,
            'win_amount'     => 190,
            'current_credit' => 600,
            'date_time'      => now(),
        ]);

        // Test API by table
        $apiResp = $this->getJson("/api/v1/history/andarbahar/table/{$this->tab1->id}");
        $apiResp->assertStatus(200);
        $apiResp->assertJsonFragment(['game_no' => 'AB-VERIFY-88']);

        // Test API record detail
        $showResp = $this->getJson("/api/v1/history/andarbahar/{$record->id}");
        $showResp->assertStatus(200);
        $showResp->assertJsonFragment(['game_no' => 'AB-VERIFY-88']);

        // Test Web View
        $webResp = $this->actingAs($this->user)->get(route('history.index', [
            'game'     => 'AB',
            'table_id' => $this->tab1->id,
        ]));
        $webResp->assertStatus(200);
        $webResp->assertSee('AB-VERIFY-88');
        $webResp->assertSee('ANDAR');
    }

    public function test_roulette_history_continues_working(): void
    {
        RouletteHistory::create([
            'table_id'       => $this->tab1->id,
            'tab_id'         => (string)$this->tab1->tab_number,
            'game_no'        => 'ROU-REGRESS-01',
            'winning_number' => 7,
            'winning_colour' => 'red',
            'roulette_type'  => 'European',
            'bet_amount'     => 10,
            'win_amount'     => 360,
            'current_credit' => 800,
            'date_time'      => now(),
        ]);

        $webResp = $this->actingAs($this->user)->get(route('history.index', [
            'game'     => 'ROL',
            'table_id' => $this->tab1->id,
        ]));
        $webResp->assertStatus(200);
        $webResp->assertSee('ROU-REGRESS-01');
        $webResp->assertSee('#7 RED');
    }

    public function test_winner_filtering_is_case_insensitive_and_matches_outcomes(): void
    {
        BaccaratHistory::create([
            'table_id'       => $this->tab1->id,
            'tab_id'         => (string)$this->tab1->tab_number,
            'game_no'        => 'BAC-WINNER-BANKER',
            'shoe_no'        => 1,
            'player_cards'   => ['2h', '3c'],
            'banker_cards'   => ['9d', '9s'],
            'winner'         => 'banker',
            'bet_position'   => ['banker' => 50],
            'bet_amount'     => 50,
            'win_amount'     => 95,
            'current_credit' => 500,
            'date_time'      => now(),
        ]);

        $resp = $this->actingAs($this->user)->get(route('history.index', [
            'game'     => 'BAC',
            'table_id' => $this->tab1->id,
            'winner'   => 'banker',
        ]));
        $resp->assertStatus(200);
        $resp->assertSee('BAC-WINNER-BANKER');
        $resp->assertSee('BANKER');
    }

    public function test_history_supports_tab_parameter_alias(): void
    {
        $resp = $this->actingAs($this->user)->get(route('history.index', [
            'game' => 'BAC',
            'tab'  => $this->tab1->id,
        ]));
        $resp->assertStatus(200);
        $resp->assertSee('Amatic-1 (Tab #1)');
    }

    public function test_by_tab_endpoint_resolves_tab(): void
    {
        $resp = $this->getJson("/api/v1/history/baccarat/tab/{$this->tab1->tab_number}");
        $resp->assertStatus(200);
        $resp->assertJsonStructure(['data', 'current_page']);
    }

    public function test_api_stores_andarbahar_history_without_joker_or_cards(): void
    {
        // Reproduces exact payload shape from bug report without joker_card/andar_cards/bahar_cards
        $payload = [
            'table_id'       => $this->tab1->id,
            'game_no'        => 'AB-MISSING-CARDS-01',
            'tab_id'         => 'TAB-01',
            'winner'         => 'andar',
            'side_win'       => ['none'],
            'bet_position'   => ['andar' => '200', 'joker_red' => '50'],
            'bet_amount'     => 250,
            'win_amount'     => 390,
            'current_credit' => 1140,
            'date_time'      => '2026-10-21 19:50:00',
        ];

        $response = $this->postJson('/api/v1/history/andarbahar', $payload);
        $response->assertStatus(201);
        $response->assertJson(['success' => true]);

        $this->assertDatabaseHas('andarbahar_history', [
            'game_no'    => 'AB-MISSING-CARDS-01',
            'joker_card' => '',
            'winner'     => 'andar',
        ]);

        // Also test explicit nulls
        $nullResp = $this->postJson('/api/v1/history/andarbahar', [
            'table_id'    => $this->tab1->id,
            'game_no'     => 'AB-NULL-CARDS-02',
            'joker_card'  => null,
            'andar_cards' => null,
            'bahar_cards' => null,
            'winner'      => null,
        ]);
        $nullResp->assertStatus(201);
    }

    public function test_api_stores_baccarat_history_with_missing_cards_and_form_data_strings(): void
    {
        $response = $this->postJson('/api/v1/history/baccarat', [
            'table_id'     => $this->tab1->id,
            'game_no'      => 'BAC-MINIMAL-01',
            'bet_position' => '{"banker":100,"player_pair":25}',
            'bet_amount'   => 125,
        ]);
        $response->assertStatus(201);
        $this->assertDatabaseHas('baccarat_history', [
            'game_no' => 'BAC-MINIMAL-01',
            'winner'  => '',
        ]);
    }

    public function test_api_validates_roulette_and_invalid_table_id(): void
    {
        // Roulette pocket 0 is valid
        $zeroResp = $this->postJson('/api/v1/history/roulette', [
            'table_id'       => $this->tab1->id,
            'game_no'        => 'ROU-ZERO-01',
            'winning_number' => 0,
            'bet_amount'     => 10,
            'win_amount'     => 360,
        ]);
        $zeroResp->assertStatus(201);
        $this->assertDatabaseHas('roulette_history', [
            'game_no'        => 'ROU-ZERO-01',
            'winning_number' => 0,
            'winning_colour' => 'green',
        ]);

        // Missing winning_number returns 422 JSON instead of 500 SQLSTATE 1364
        $missingResp = $this->postJson('/api/v1/history/roulette', [
            'table_id' => $this->tab1->id,
            'game_no'  => 'ROU-INVALID-01',
        ]);
        $missingResp->assertStatus(422);
        $missingResp->assertJsonPath('success', false);

        // Non-existent table_id returns 422 JSON instead of 500 SQLSTATE 1452
        $badTableResp = $this->postJson('/api/v1/history/andarbahar', [
            'table_id'   => 999999,
            'joker_card' => 'Ks',
        ]);
        $badTableResp->assertStatus(422);
        $badTableResp->assertJsonPath('success', false);
    }

    public function test_api_stores_andarbahar_history_with_station_game_config_id_and_binds_tab(): void
    {
        $abType = GameType::firstOrCreate(['code' => 'AB'], ['name' => 'Andar Bahar', 'status' => 1]);
        $tab2   = Tab::firstOrCreate(['tab_number' => 2], [
            'table_name'   => 'Amatic-2',
            'game_type_id' => $abType->id,
            'status'       => 1,
            'float'        => 0,
        ]);

        // Ensure we test with a GameConfig ID that does not exist in tabs (e.g., station config #3 vs 2 tabs)
        $abConfig = GameConfig::where('game_type_id', $abType->id)
            ->whereNotIn('id', Tab::pluck('id'))
            ->first();

        if (!$abConfig) {
            $abConfig = GameConfig::create([
                'game_type_id'           => $abType->id,
                'name'                   => 'AndarBahar Station Only',
                'min_bet'                => 100,
                'max_bet'                => 50000,
                'andar_bahar_game_count' => 0,
                'is_active'              => 1,
            ]);
            // Guarantee $abConfig->id is not shadowed by any existing Tab id
            while (Tab::where('id', $abConfig->id)->exists()) {
                $abConfig = GameConfig::create([
                    'game_type_id'           => $abType->id,
                    'name'                   => 'AndarBahar Station ' . uniqid(),
                    'min_bet'                => 100,
                    'max_bet'                => 50000,
                    'andar_bahar_game_count' => 0,
                    'is_active'              => 1,
                ]);
            }
        }

        $payload = [
            'table_id'       => $abConfig->id,
            'game_no'        => 'AB-20261126-0001',
            'tab_id'         => (string) $tab2->tab_number,
            'joker_card'     => 'Ts',
            'andar_cards'    => ['9h', 'Ad', 'Kc', 'Kh', '7s'],
            'bahar_cards'    => ['8s', '2h', '6s', '3s', '2s', 'Td'],
            'winner'         => 'bahar',
            'side_win'       => [],
            'bet_position'   => ['andar' => 200, 'bahar' => 200],
            'bet_amount'     => 400,
            'win_amount'     => 0,
            'current_credit' => 156600,
            'date_time'      => '2026-11-26 15:09:11',
        ];

        $response = $this->postJson('/api/v1/history/andarbahar', $payload);
        $response->assertStatus(201);
        $response->assertJsonPath('success', true);

        $this->assertDatabaseHas('andarbahar_history', [
            'game_no'         => 'AB-20261126-0001',
            'table_id'        => $abConfig->id,
            'game_config_id'  => $abConfig->id,
            'tab_id'          => (string) $tab2->tab_number,
            'resolved_tab_id' => $tab2->id,
            'winner'          => 'bahar',
        ]);

        // Station config lookup via byTable works with GameConfig.id
        $byStationResp = $this->getJson("/api/v1/history/andarbahar/table/{$abConfig->id}");
        $byStationResp->assertStatus(200);
        $byStationResp->assertJsonFragment(['game_no' => 'AB-20261126-0001']);

        // Tab lookup via byTab resolves cleanly
        $byTabResp = $this->getJson("/api/v1/history/andarbahar/tab/{$tab2->tab_number}");
        $byTabResp->assertStatus(200);
        $byTabResp->assertJsonFragment(['game_no' => 'AB-20261126-0001']);
    }

    public function test_api_rejects_mismatched_game_config_table_id(): void
    {
        $abType = GameType::firstOrCreate(['code' => 'AB'], ['name' => 'Andar Bahar', 'status' => 1]);
        $tab2   = Tab::firstOrCreate(['tab_number' => 2], [
            'table_name'   => 'Amatic-2',
            'game_type_id' => $abType->id,
            'status'       => 1,
            'float'        => 0,
        ]);

        $abConfig = GameConfig::where('game_type_id', $abType->id)->first() ?? GameConfig::create([
            'game_type_id'           => $abType->id,
            'name'                   => 'AndarBahar Mismatch Check',
            'min_bet'                => 100,
            'max_bet'                => 50000,
            'andar_bahar_game_count' => 0,
            'is_active'              => 1,
        ]);

        $resp = $this->postJson('/api/v1/history/baccarat', [
            'table_id'   => $abConfig->id,
            'tab_id'     => (string) $tab2->tab_number,
            'game_no'    => 'BAC-MISMATCH-01',
            'bet_amount' => 100,
        ]);

        $resp->assertStatus(422);
        $resp->assertJsonPath('success', false);
        $resp->assertJsonStructure(['errors' => ['table_id']]);
    }

    public function test_web_history_tab_filter_does_not_cross_leak_other_tabs_on_shared_station(): void
    {
        $rolType = GameType::firstOrCreate(['code' => 'ROL'], ['name' => 'Roulette', 'status' => 1]);
        $tab2    = Tab::firstOrCreate(['tab_number' => 2], [
            'table_name'   => 'Amatic-2',
            'game_type_id' => $rolType->id,
            'status'       => 1,
            'float'        => 0,
        ]);

        $rolConfig = GameConfig::where('game_type_id', $rolType->id)->first() ?? GameConfig::create([
            'game_type_id' => $rolType->id,
            'name'         => 'Roulette Shared Station',
            'min_bet'      => 10,
            'max_bet'      => 5000,
            'is_active'    => 1,
        ]);

        $postResp = $this->postJson('/api/v1/history/roulette', [
            'table_id'       => $rolConfig->id,
            'tab_id'         => (string) $tab2->tab_number,
            'game_no'        => 'ROU-TAB2-ONLY',
            'winning_number' => 17,
            'bet_amount'     => 50,
            'win_amount'     => 0,
        ]);
        $postResp->assertStatus(201);

        // Filtering Web UI by Tab 1 must NOT leak Tab 2's round even if $rolConfig->id === $this->tab1->id
        $tab1Web = $this->actingAs($this->user)->get(route('history.index', [
            'game'     => 'ROL',
            'table_id' => $this->tab1->id,
        ]));
        $tab1Web->assertStatus(200);
        $tab1Web->assertDontSee('ROU-TAB2-ONLY');

        // Filtering Web UI by Tab 2 shows the round
        $tab2Web = $this->actingAs($this->user)->get(route('history.index', [
            'game'     => 'ROL',
            'table_id' => $tab2->id,
        ]));
        $tab2Web->assertStatus(200);
        $tab2Web->assertSee('ROU-TAB2-ONLY');
    }

    public function test_history_tables_tightly_bind_game_configs_and_tabs(): void
    {
        foreach (['baccarat_history', 'andarbahar_history', 'roulette_history'] as $tableName) {
            $this->assertTrue(
                Schema::hasColumns($tableName, ['table_id', 'game_config_id', 'tab_id', 'resolved_tab_id']),
                "Missing expected binding columns on {$tableName}"
            );
        }

        $driver = DB::getDriverName();
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $database = DB::getDatabaseName();

            foreach (['baccarat_history', 'andarbahar_history'] as $historyTable) {
                $badFks = DB::select(
                    'SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
                     WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?
                       AND REFERENCED_TABLE_NAME IN (?, ?)',
                    [$database, $historyTable, 'table_id', 'tabs', 'game_tables']
                );
                $this->assertCount(0, $badFks, "{$historyTable}.table_id must not hold a FK to tabs or game_tables");
            }

            foreach (['baccarat_history', 'andarbahar_history', 'roulette_history'] as $historyTable) {
                $cfgFks = DB::select(
                    'SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
                     WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ? AND REFERENCED_TABLE_NAME = ?',
                    [$database, $historyTable, 'game_config_id', 'game_configs']
                );
                $tabFks = DB::select(
                    'SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
                     WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ? AND REFERENCED_TABLE_NAME = ?',
                    [$database, $historyTable, 'resolved_tab_id', 'tabs']
                );
                $this->assertNotEmpty($cfgFks, "{$historyTable}.game_config_id must FK to game_configs");
                $this->assertNotEmpty($tabFks, "{$historyTable}.resolved_tab_id must FK to tabs");
            }
        }
    }
}
