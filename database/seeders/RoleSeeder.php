<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['name' => 'Superadministrador', 'code' => 'superadmin'],
            ['name' => 'Administrador', 'code' => 'admin'],
            ['name' => 'Supervisor', 'code' => 'supervisor'],
            ['name' => 'Distribuidor', 'code' => 'distributor'],
            ['name' => 'Usuario autorizado', 'code' => 'authorized-user'],
        ] as $role) {
            Role::query()->updateOrCreate(['code' => $role['code']], $role);
        }
    }
}
