<?php

namespace Database\Seeders;

use App\Enums\RoleEnum;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

final class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        Role::truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $id = 1;
        foreach (RoleEnum::cases() as $val) {
            if ($val === RoleEnum::NONE) {
                continue;
            }

            Role::create([
                'id' => $id,
                'name' => $val->label(),
                'guard_name' => 'api',
            ]);
            $id++;
        }
    }
}
