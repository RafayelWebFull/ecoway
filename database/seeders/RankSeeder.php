<?php

namespace Database\Seeders;

use App\Models\Rank;
use Illuminate\Database\Seeder;

final class RankSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $list = $this->listOfRanks();
        $id = 0;
        foreach ($list as $name => $title) {
            Rank::query()->create([
                'id' => $id,
                'name' => $name,
                'title' => $title,
            ]);
            $id++;
        }
    }

    private function listOfRanks(): array
    {
        return [
            'Zero' => 'No Rank',
            'M1' => 'Manager 1',
            'M2' => 'Manager 2',
            'M3' => 'Manager 3',
            'D' => 'Director',
            'D1' => 'Director 1',
            'D2' => 'Director 2',
            'D3' => 'Director 3',
            'L' => 'Leader',
            'L1' => 'Leader 1',
            'L2' => 'Leader 2',
            'L3' => 'Leader 3',
            'EL' => 'Elite Leader',
            'EL1' => 'Elite Leader with 1 brilliant',
            'EL2' => 'Elite Leader with 2 brilliant',
            'EL3' => 'Elite Leader with 3 brilliant',
        ];
    }
}
