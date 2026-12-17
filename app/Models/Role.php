<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    public const SYSTEM_ADMIN_SLUG = 'admin';

    protected $fillable = ['name', 'slug', 'description'];

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function pivotUsers()
    {
        return $this->belongsToMany(User::class);
    }

    public function permissions()
    {
        return $this->belongsToMany(Permission::class);
    }

    public function isProtectedSystemRole(): bool
    {
        return $this->slug === self::SYSTEM_ADMIN_SLUG;
    }

    /**
     * Standard roles aligned with XPLAY casino operations.
     *
     * @return array<int, array{name: string, slug: string, description: string, permissions: array<int, string>|string}>
     */
    public static function defaultDefinitions(): array
    {
        return [
            [
                'name'        => 'Admin',
                'slug'        => self::SYSTEM_ADMIN_SLUG,
                'description' => 'System administrator with full access across all XPLAY modules',
                'permissions' => '*',
            ],
            [
                'name'        => 'Supervisor',
                'slug'        => 'supervisor',
                'description' => 'Floor supervisor managing tabs, game configs, chips, cage operations, and reports',
                'permissions' => [
                    'view-dashboard', 'process-cashin', 'process-cashout', 'lock-tabs', 'restore-tab-state',
                    'view-tabs', 'create-tabs', 'edit-tabs', 'delete-tabs', 'assign-tab-configs',
                    'view-game_configs', 'create-game_configs', 'edit-game_configs', 'delete-game_configs',
                    'view-chips', 'create-chips', 'edit-chips', 'delete-chips',
                    'view-history', 'view-ledger', 'view-reports', 'view-meters', 'export-meters',
                    'view-users',
                ],
            ],
            [
                'name'        => 'Cashier',
                'slug'        => 'cashier',
                'description' => 'Cage cashier handling buyin, cashout, tab locks, game config switching, and viewing ledgers',
                'permissions' => [
                    'view-dashboard', 'process-cashin', 'process-cashout', 'lock-tabs', 'restore-tab-state',
                    'view-tabs', 'assign-tab-configs',
                    'view-history', 'view-ledger', 'view-reports', 'view-meters',
                ],
            ],
            [
                'name'        => 'Viewer',
                'slug'        => 'viewer',
                'description' => 'Read-only auditor access for dashboard, tabs, configs, history, ledger, reports, and meters',
                'permissions' => [
                    'view-dashboard', 'view-tabs', 'view-game_configs', 'view-chips',
                    'view-history', 'view-ledger', 'view-reports', 'view-meters',
                ],
            ],
        ];
    }
}
