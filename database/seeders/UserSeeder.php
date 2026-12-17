<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $adminRole = Role::firstOrCreate(
            ['slug' => Role::SYSTEM_ADMIN_SLUG],
            [
                'name'        => 'Admin',
                'description' => 'System administrator with full access across all XPLAY modules',
            ]
        );

        User::firstOrCreate(
            ['username' => 'admin'],
            [
                'name'     => 'Admin',
                'password' => bcrypt('admin@123'),
                'card_id'  => 'ADMIN001',
                'role_id'  => $adminRole->id,
                'status'   => 1,
            ]
        );
    }
}
