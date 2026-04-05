<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Period;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final class GetHistoriesInLastDbCommand extends Command
{
    protected $signature = 'histories:get-in-last-db';

    protected $description = 'Get Periods in last db';

    public function __construct()
    {
        parent::__construct();
    }

    public function handle(): int
    {
        try {
            DB::statement('SET FOREIGN_KEY_CHECKS=0;');

            $histories = DB::connection('old-db')->select('SELECT * FROM histories');

            $progressBar = $this->output->createProgressBar(count($histories));
            $progressBar->start();

            DB::beginTransaction();

            DB::select('delete from histories where 1');

            foreach ($histories as $history) {
                $historyDate = date('Y-m-d', strtotime($history->start_date ?? $history->created_at));

                $period = Period::query()
                    ->whereRaw('DATE(start_date) <= ?', [$historyDate])
                    ->whereRaw('DATE(end_date) >= ?', [$historyDate])
                    ->first();

                $periodId = $period?->id ?? 1;
                $rankId = $history->rank_id ?? 0;

                DB::insert('INSERT INTO
                    histories (
                           id,
                           user_id,
                           period_id,
                           rank_id,
                           wallet_id,
                           amount,
                           point,
                           pgv,
                           tgv,
                           is_active,
                           created_at,
                           updated_at
                    )
                    values (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    [
                        $history->id,
                        $history->user_id,
                        $periodId,
                        $rankId,
                        $history->wallet_id,
                        $history->amount,
                        $history->PV,
                        $history->PGV,
                        $history->TGV,
                        $history->is_activated,
                        $history->created_at,
                        $history->updated_at,
                    ]
                );
                $progressBar->advance();
            }
            DB::commit();
            DB::select('SET FOREIGN_KEY_CHECKS=1;');
            $progressBar->finish();
            echo PHP_EOL;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e->getMessage());
        }

        return 0;
    }
}
