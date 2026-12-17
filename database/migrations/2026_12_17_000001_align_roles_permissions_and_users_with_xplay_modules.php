<?php

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'card_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('card_id')->nullable()->change();
            });
        }

        if (!Schema::hasTable('permissions') || !Schema::hasTable('roles')) {
            return;
        }

        DB::transaction(function () {
            $legacyIds = Permission::whereIn('slug', Permission::legacySlugs())->pluck('id');
            if ($legacyIds->isNotEmpty() && Schema::hasTable('permission_role')) {
                DB::table('permission_role')->whereIn('permission_id', $legacyIds)->delete();
                Permission::whereIn('id', $legacyIds)->delete();
            }

            foreach (Permission::catalog() as $item) {
                Permission::updateOrCreate(
                    ['slug' => $item['slug']],
                    ['name' => $item['name'], 'module' => $item['module']]
                );
            }

            $permIdsBySlug = Permission::pluck('id', 'slug');
            $catalogIds = Permission::whereIn('slug', array_column(Permission::catalog(), 'slug'))
                ->pluck('id')
                ->all();

            foreach (Role::defaultDefinitions() as $def) {
                $role = Role::firstOrCreate(
                    ['slug' => $def['slug']],
                    ['name' => $def['name'], 'description' => $def['description']]
                );

                if ($def['permissions'] === '*') {
                    $role->permissions()->syncWithoutDetaching($catalogIds);
                } elseif ($role->wasRecentlyCreated) {
                    $ids = collect($def['permissions'])
                        ->map(fn (string $slug) => $permIdsBySlug->get($slug))
                        ->filter()
                        ->values()
                        ->all();
                    $role->permissions()->sync($ids);
                }
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Non-destructive rollback: keep aligned roles/permissions intact.
    }
};
