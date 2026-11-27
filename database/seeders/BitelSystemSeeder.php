<?php

namespace Database\Seeders;

use App\Models\BitelSystem;
use Illuminate\Database\Seeder;

class BitelSystemSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ([
            ['code' => 'bitel-portal', 'name' => 'IT Portal', 'base_url' => 'http://10.121.4.7:9000/'],
            ['code' => 'bccs-sm', 'name' => 'BCCS SM', 'base_url' => 'http://10.121.4.7:8000/SM'],
            ['code' => 'passport-v3', 'name' => 'Passport V3', 'base_url' => 'https://10.121.7.24:8666/passportv3/login?appCode=BCCS_SM&service=http%3A%2F%2F10.121.4.7%3A8000%2FSM'],
        ] as $system) {
            BitelSystem::query()->updateOrCreate(['code' => $system['code']], $system + ['active' => true]);
        }
    }
}
