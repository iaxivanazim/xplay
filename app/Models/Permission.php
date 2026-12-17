<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Permission extends Model
{
    protected $guarded = [];

    public function roles()
    {
        return $this->belongsToMany(Role::class);
    }

    /**
     * Canonical permission catalog aligned with active XPLAY modules.
     *
     * @return array<int, array{name: string, slug: string, module: string}>
     */
    public static function catalog(): array
    {
        return [
            // Dashboard (Cage)
            ['name' => 'View Dashboard', 'slug' => 'view-dashboard', 'module' => 'dashboard'],
            ['name' => 'Process Cashin (Buyin)', 'slug' => 'process-cashin', 'module' => 'dashboard'],
            ['name' => 'Process Cashout (Redeem)', 'slug' => 'process-cashout', 'module' => 'dashboard'],
            ['name' => 'Lock / Unlock Tabs', 'slug' => 'lock-tabs', 'module' => 'dashboard'],
            ['name' => 'Restore Tab State', 'slug' => 'restore-tab-state', 'module' => 'dashboard'],

            // Tab Config
            ['name' => 'View Tabs', 'slug' => 'view-tabs', 'module' => 'tabs'],
            ['name' => 'Create & Bulk Add Tabs', 'slug' => 'create-tabs', 'module' => 'tabs'],
            ['name' => 'Edit & Manage Tabs', 'slug' => 'edit-tabs', 'module' => 'tabs'],
            ['name' => 'Delete Tabs', 'slug' => 'delete-tabs', 'module' => 'tabs'],
            ['name' => 'Assign & Unassign Tab Configs', 'slug' => 'assign-tab-configs', 'module' => 'tabs'],

            // Game Config
            ['name' => 'View Game Configs', 'slug' => 'view-game_configs', 'module' => 'game_configs'],
            ['name' => 'Create Game Configs', 'slug' => 'create-game_configs', 'module' => 'game_configs'],
            ['name' => 'Edit Game Configs', 'slug' => 'edit-game_configs', 'module' => 'game_configs'],
            ['name' => 'Delete Game Configs', 'slug' => 'delete-game_configs', 'module' => 'game_configs'],

            // Chip Presets
            ['name' => 'View Chip Presets', 'slug' => 'view-chips', 'module' => 'chips'],
            ['name' => 'Create Chip Presets', 'slug' => 'create-chips', 'module' => 'chips'],
            ['name' => 'Edit Chip Presets', 'slug' => 'edit-chips', 'module' => 'chips'],
            ['name' => 'Delete Chip Presets', 'slug' => 'delete-chips', 'module' => 'chips'],

            // Game History
            ['name' => 'View Game History', 'slug' => 'view-history', 'module' => 'history'],

            // Cage Ledger
            ['name' => 'View Cage Ledger', 'slug' => 'view-ledger', 'module' => 'ledger'],

            // Reports
            ['name' => 'View Reports', 'slug' => 'view-reports', 'module' => 'reports'],

            // Meters
            ['name' => 'View Tab Meters', 'slug' => 'view-meters', 'module' => 'meters'],
            ['name' => 'Export Tab Meters', 'slug' => 'export-meters', 'module' => 'meters'],

            // Roles
            ['name' => 'View Roles', 'slug' => 'view-roles', 'module' => 'roles'],
            ['name' => 'Create Roles', 'slug' => 'create-roles', 'module' => 'roles'],
            ['name' => 'Edit Roles', 'slug' => 'edit-roles', 'module' => 'roles'],
            ['name' => 'Delete Roles', 'slug' => 'delete-roles', 'module' => 'roles'],

            // Users
            ['name' => 'View Users', 'slug' => 'view-users', 'module' => 'users'],
            ['name' => 'Create Users', 'slug' => 'create-users', 'module' => 'users'],
            ['name' => 'Edit Users', 'slug' => 'edit-users', 'module' => 'users'],
            ['name' => 'Deactivate & Restore Users', 'slug' => 'deactivate-users', 'module' => 'users'],

            // Utilities
            ['name' => 'Manage Resets', 'slug' => 'manage-resets', 'module' => 'utilities'],
        ];
    }

    /**
     * Obsolete / irrelevant legacy permissions from gamemgt or unused features.
     *
     * @return array<int, string>
     */
    public static function legacySlugs(): array
    {
        return [
            'assign-permissions',
            'create-game_tables',
            'view-game_tables',
            'edit-game_tables',
            'delete-game_tables',
            'game-day-start',
            'game-day-close',
            'view-game_types',
            'create-game_types',
            'edit-game_types',
            'delete-game_types',
            'delete-game-types',
            'view-themes',
            'create-themes',
            'delete-themes',
        ];
    }

    /**
     * Ordered module display labels for Role permission checklists.
     *
     * @return array<string, string>
     */
    public static function moduleLabels(): array
    {
        return [
            'dashboard'    => 'Dashboard (Cage)',
            'tabs'         => 'Tab Config',
            'game_configs' => 'Game Config',
            'chips'        => 'Chip Presets',
            'history'      => 'History',
            'ledger'       => 'Ledger',
            'reports'      => 'Reports',
            'meters'       => 'Meters',
            'roles'        => 'Roles',
            'users'        => 'Users',
            'utilities'    => 'Reset Utility',
        ];
    }

    public static function moduleLabel(string $module): string
    {
        return self::moduleLabels()[$module] ?? ucwords(str_replace(['_', '-'], ' ', $module));
    }
}
