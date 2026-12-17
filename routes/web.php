<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\TabController;
use App\Http\Controllers\GameConfigController;
use App\Http\Controllers\PayoutRuleController;
use App\Http\Controllers\ChipController;
use App\Http\Controllers\GameHistoryController;
use App\Http\Controllers\TableLedgerController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MeterController;
use App\Http\Controllers\ResetController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $user = auth()->user();
    return redirect()->route($user ? $user->defaultLandingRoute() : 'dashboard');
});

Route::middleware('auth')->group(function () {

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // ── Users & Roles Management ───────────────────────────────────────
    Route::get('/users', [UserController::class, 'index'])->name('users.index')->middleware('permission:view-users');
    Route::get('/users/create', [UserController::class, 'create'])->name('users.create')->middleware('permission:create-users');
    Route::post('/users', [UserController::class, 'store'])->name('users.store')->middleware('permission:create-users');
    Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit')->middleware('permission:edit-users');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update')->middleware('permission:edit-users');
    Route::patch('/users/{user}/deactivate', [UserController::class, 'deactivate'])->name('users.deactivate')->middleware('permission:deactivate-users');
    Route::patch('/users/{user}/restore', [UserController::class, 'restore'])->name('users.restore')->middleware('permission:deactivate-users');

    Route::get('/roles', [RoleController::class, 'index'])->name('roles.index')->middleware('permission:view-roles');
    Route::get('/roles/create', [RoleController::class, 'create'])->name('roles.create')->middleware('permission:create-roles');
    Route::post('/roles', [RoleController::class, 'store'])->name('roles.store')->middleware('permission:create-roles');
    Route::get('/roles/{role}/edit', [RoleController::class, 'edit'])->name('roles.edit')->middleware('permission:edit-roles');
    Route::put('/roles/{role}', [RoleController::class, 'update'])->name('roles.update')->middleware('permission:edit-roles');
    Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy')->middleware('permission:delete-roles');

    // ── Module 3: Dashboard / Cage Grid & Drawer Operations ────────────
    Route::get('/dashboard',                       [DashboardController::class, 'index'])->name('dashboard')->middleware('permission:view-dashboard');
    Route::get('/dashboard/live-data',             [DashboardController::class, 'liveData'])->name('dashboard.live-data')->middleware('permission:view-dashboard');
    Route::get('/dashboard/tab/{id}/details',      [DashboardController::class, 'tabDetails'])->name('dashboard.tab.details')->middleware('permission:view-dashboard');
    Route::post('/dashboard/tab/{id}/cashin',       [DashboardController::class, 'cashin'])->name('dashboard.tab.cashin')->middleware('permission:process-cashin');
    Route::post('/dashboard/tab/{id}/cashout',      [DashboardController::class, 'cashout'])->name('dashboard.tab.cashout')->middleware('permission:process-cashout');
    Route::post('/dashboard/tab/{id}/toggle-lock',  [DashboardController::class, 'toggleLock'])->name('dashboard.tab.toggle-lock')->middleware('permission:lock-tabs');
    Route::post('/dashboard/tab/{id}/assign-config', [DashboardController::class, 'assignConfig'])->name('dashboard.tab.assign-config')->middleware('permission:assign-tab-configs');
    Route::post('/dashboard/tab/{id}/unassign-config', [DashboardController::class, 'unassignConfig'])->name('dashboard.tab.unassign-config')->middleware('permission:assign-tab-configs');
    Route::delete('/dashboard/tab/{id}/unassign-config/{configId}', [DashboardController::class, 'unassignConfig'])->name('dashboard.tab.unassign-config.delete')->middleware('permission:assign-tab-configs');
    Route::post('/dashboard/tab/{id}/restore',      [DashboardController::class, 'restore'])->name('dashboard.tab.restore')->middleware('permission:restore-tab-state');

    // ── Module 1: Game Config ──────────────────────────────────────────
    Route::get('game_configs',                              [GameConfigController::class, 'index'])->name('game_configs.index')->middleware('permission:view-game_configs');
    Route::get('game_configs/create',                       [GameConfigController::class, 'create'])->name('game_configs.create')->middleware('permission:create-game_configs');
    Route::post('game_configs',                             [GameConfigController::class, 'store'])->name('game_configs.store')->middleware('permission:create-game_configs');
    Route::get('game_configs/{game_config}/edit',           [GameConfigController::class, 'edit'])->name('game_configs.edit')->middleware('permission:edit-game_configs');
    Route::match(['put', 'patch'], 'game_configs/{game_config}', [GameConfigController::class, 'update'])->name('game_configs.update')->middleware('permission:edit-game_configs');
    Route::delete('game_configs/{game_config}',             [GameConfigController::class, 'destroy'])->name('game_configs.destroy')->middleware('permission:delete-game_configs');
    Route::post('game_configs/{gameConfig}/set-default',    [GameConfigController::class, 'setDefault'])->name('game_configs.set_default')->middleware('permission:edit-game_configs');
    Route::post('game_configs/{gameConfig}/toggle-active',  [GameConfigController::class, 'toggleActive'])->name('game_configs.toggle_active')->middleware('permission:edit-game_configs');

    // ── Module 2: Tab Config ───────────────────────────────────────────
    Route::get('tabs',                       [TabController::class, 'index'])->name('tabs.index')->middleware('permission:view-tabs');
    Route::get('tabs/bulk-create',           [TabController::class, 'bulkCreate'])->name('tabs.bulk_create')->middleware('permission:create-tabs');
    Route::post('tabs/bulk-store',           [TabController::class, 'bulkStore'])->name('tabs.bulk_store')->middleware('permission:create-tabs');
    Route::get('tabs/create',                [TabController::class, 'create'])->name('tabs.create')->middleware('permission:create-tabs');
    Route::post('tabs',                      [TabController::class, 'store'])->name('tabs.store')->middleware('permission:create-tabs');
    Route::get('tabs/{tab}/edit',            [TabController::class, 'edit'])->name('tabs.edit')->middleware('permission:edit-tabs');
    Route::match(['put', 'patch'], 'tabs/{tab}', [TabController::class, 'update'])->name('tabs.update')->middleware('permission:edit-tabs');
    Route::delete('tabs/{tab}',              [TabController::class, 'destroy'])->name('tabs.destroy')->middleware('permission:delete-tabs');
    Route::post('tabs/{tab}/toggle-lock',    [TabController::class, 'toggleLock'])->name('tabs.toggle_lock')->middleware('permission:lock-tabs');
    Route::post('tabs/{tab}/deactivate',     [TabController::class, 'deactivate'])->name('tabs.deactivate')->middleware('permission:edit-tabs');
    Route::post('tabs/{tab}/restore',        [TabController::class, 'restore'])->name('tabs.restore')->middleware('permission:edit-tabs');
    Route::post('tabs/{tab}/unregister-mac', [TabController::class, 'unregisterMac'])->name('tabs.unregister_mac')->middleware('permission:edit-tabs');
    Route::post('tabs/{tab}/assign-configs', [TabController::class, 'assignConfigs'])->name('tabs.assign_configs')->middleware('permission:assign-tab-configs');
    Route::post('tabs/{tab}/unassign-config', [TabController::class, 'unassignConfig'])->name('tabs.unassign_config')->middleware('permission:assign-tab-configs');
    Route::delete('tabs/{tab}/unassign-config/{configId}', [TabController::class, 'unassignConfig'])->name('tabs.unassign_config.delete')->middleware('permission:assign-tab-configs');
    Route::get('tabs/{tab}/configs',         [TabController::class, 'configs'])->name('tabs.configs')->middleware('permission:view-tabs|assign-tab-configs');
    Route::post('tabs/{tab}/cashin',         [TabController::class, 'cashin'])->name('tabs.cashin')->middleware('permission:process-cashin');
    Route::post('tabs/{tab}/cashout',        [TabController::class, 'cashout'])->name('tabs.cashout')->middleware('permission:process-cashout');
    Route::get('tabs/{tab}/restore-state',   [TabController::class, 'restoreState'])->name('tabs.restore_state')->middleware('permission:restore-tab-state');

    // Legacy table alias redirecting to tabs
    Route::get('/game_tables', fn() => redirect()->route('tabs.index'))->middleware('permission:view-tabs');

    // Payout rules endpoints (used internally & by test suite)
    Route::get('/payout_rules', [PayoutRuleController::class, 'index'])->name('payout_rules.index')->middleware('permission:view-payout_rules');
    Route::get('/payout_rules/fetch/{id}', [PayoutRuleController::class, 'fetchByGameType'])->name('payout_rules.fetch')->middleware('permission:view-payout_rules');
    Route::post('/payout_rules/store', [PayoutRuleController::class, 'store'])->name('payout_rules.store')->middleware('permission:create-payout_rules');
    Route::post('/payout_rules/update/{id}', [PayoutRuleController::class, 'update'])->name('payout_rules.update')->middleware('permission:edit-payout_rules');
    Route::delete('/payout_rules/delete/{id}', [PayoutRuleController::class, 'destroy'])->name('payout_rules.delete')->middleware('permission:delete-payout_rules');

    // ── Chip Presets ───────────────────────────────────────────────────
    Route::get('/chips', [ChipController::class, 'index'])->name('chips.index')->middleware('permission:view-chips');
    Route::post('/chips', [ChipController::class, 'store'])->name('chips.store')->middleware('permission:create-chips');
    Route::post('/chips/{id}', [ChipController::class, 'update'])->name('chips.update')->middleware('permission:edit-chips');
    Route::post('/chips/delete/{id}', [ChipController::class, 'destroy'])->name('chips.destroy')->middleware('permission:delete-chips');
    Route::get('/chips/{id}', [ChipController::class, 'show'])->name('chips.show')->middleware('permission:view-chips');
    Route::post('/chips/restore/{id}', [ChipController::class, 'restore'])->name('chips.restore')->middleware('permission:edit-chips');

    // ── History, Ledger & Reports ──────────────────────────────────────
    Route::get('/history',                  [GameHistoryController::class, 'index'])->name('history.index')->middleware('permission:view-history');
    Route::get('/ledger',                   [TableLedgerController::class, 'index'])->name('ledger.index')->middleware('permission:view-ledger');
    Route::get('/reports',                  [ReportController::class, 'index'])->name('reports.index')->middleware('permission:view-reports');

    // ── Module: Meters (Continuous Cumulative Ledgers) ─────────────────
    Route::get('/meters',                   [MeterController::class, 'index'])->name('meters.index')->middleware('permission:view-meters');
    Route::get('/meters/live-data',         [MeterController::class, 'liveData'])->name('meters.live_data')->middleware('permission:view-meters');
    Route::get('/meters/export',            [MeterController::class, 'export'])->name('meters.export')->middleware('permission:export-meters');
    Route::get('/meters/{tab}/logs',        [MeterController::class, 'logs'])->name('meters.logs')->whereNumber('tab')->middleware('permission:view-meters');

    // ── Reset Utility ──────────────────────────────────────────────────────────
    Route::get('/utilities/reset',           [ResetController::class, 'index'])        ->name('utilities.reset')          ->middleware('permission:manage-resets');
    Route::post('/utilities/reset/api-data', [ResetController::class, 'apiDataReset'])->name('utilities.reset.api-data')  ->middleware('permission:manage-resets');
    Route::post('/utilities/reset/full-db',  [ResetController::class, 'fullDbReset']) ->name('utilities.reset.full-db')   ->middleware('permission:manage-resets');
});


require __DIR__ . '/auth.php';
