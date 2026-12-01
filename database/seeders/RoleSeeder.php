<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['slug' => Role::ADMIN, 'name' => 'Администратор'],
            ['slug' => Role::MANAGER, 'name' => 'Менеджер'],
            ['slug' => Role::USER, 'name' => 'Авторизованный пользователь'],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(
                ['slug' => $role['slug']],
                ['name' => $role['name']]
            );
        }
    }
}
