<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $permIdsBySlug = Permission::pluck('id', 'slug');
        $catalogIds = Permission::whereIn('slug', array_column(Permission::catalog(), 'slug'))
            ->pluck('id')
            ->all();

        foreach (Role::defaultDefinitions() as $def) {
            $role = Role::where('slug', $def['slug'])->first();
            if (!$role) {
                continue;
            }

            if ($def['permissions'] === '*') {
                $role->permissions()->sync($catalogIds);
                continue;
            }

            $ids = collect($def['permissions'])
                ->map(fn (string $slug) => $permIdsBySlug->get($slug))
                ->filter()
                ->values()
                ->all();

            $role->permissions()->sync($ids);
        }
    }
}
