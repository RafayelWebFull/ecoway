<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final class GetPeriodsInLastDbCommand extends Command
{
    protected $signature = 'periods:get-in-last-db';

    protected $description = 'Get Periods in last db';

    public function __construct()
    {
        parent::__construct();
    }

    public function handle(): int
    {
        try {
            DB::select("SET FOREIGN_KEY_CHECKS=0;");

            DB::select("DELETE FROM periods WHERE 1;");

            $periods = DB::connection('old-db')->select("
                select
                    periods.id as id,
                    period_name as name,
                    steps.budget as budget,
                    periods.start_date as start_date,
                    periods.end_date as end_date,
                    periods.created_at as created_at,
                    periods.updated_at as updated_at
                from periods
                         left join steps on periods.step_id=steps.id;
            ");

            DB::beginTransaction();
            foreach ($periods as $period) {
                $budget = $period->budget ?? 0;
                $name = $period->name ?? '';
                DB::insert("INSERT INTO
                    periods (
                           id,
                           name,
                           budget,
                           start_date,
                           end_date,
                           created_at,
                           updated_at
                    )
                    values (?, ?, ?, ?, ?, ?, ?)",
                    [
                        $period->id,
                        $name,
                        $budget,
                        $period->start_date,
                        $period->end_date,
                        $period->created_at,
                        $period->updated_at
                    ]
                );
            }
            DB::commit();
            DB::select("SET FOREIGN_KEY_CHECKS=1;");
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e->getMessage());
        }

        return 0;
    }
}
