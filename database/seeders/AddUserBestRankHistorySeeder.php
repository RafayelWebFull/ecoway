<?php

namespace Database\Seeders;

use App\Enums\Rank\RanksEnum;
use App\Models\History;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class AddUserBestRankHistorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = User::query()->get();

        foreach ($users as $user) {
            $periodHistories = History::query()
                ->where('user_id', $user->id)
                ->whereNotNull('period_id')
                ->where('rank_id', '>=', RanksEnum::MANAGER1_ID->value)
                ->orderByDesc('period_id')
                ->get()
                ->unique('period_id');

            $rankSeen = [];

            $reversedItems = $periodHistories->reverse();

            foreach ($reversedItems as $history) {
                if (! in_array($history->rank_id, $rankSeen)) {
                    DB::transaction(function () use ($user, $history) {
                        $user->bestRankActivity()->updateOrCreate(
                            ['period_id' => $history->period_id, 'user_id' => $user->id],
                            ['rank' => $history->rank_id]
                        );
                    });

                    $rankSeen[] = $history->rank_id;
                }
            }
        }
    }
}
