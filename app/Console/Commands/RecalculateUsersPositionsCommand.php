<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class RecalculateUsersPositionsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'users:recalculate-users-positions';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Recalculate and fix the POS path for all users based on parent_ssid';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $usersBySsid = DB::table('users')->select('id', 'ssid', 'parent_ssid')->get()->keyBy('ssid');
        $userIdBySsid = $usersBySsid->pluck('id', 'ssid');

        $this->info("Recalculating POS for all users...");

        $progressBar = $this->output->createProgressBar($usersBySsid->count());
        $progressBar->start();

        DB::table('users')->select('id', 'ssid')->orderBy('id')->chunk(500, function ($users) use ($usersBySsid, $userIdBySsid, $progressBar) {
            foreach ($users as $user) {
                $pos = $this->buildPos($user->ssid, $usersBySsid, $userIdBySsid);

                // Update user_qualifications
                DB::table('user_qualifications')
                    ->where('user_id', $user->id)
                    ->update(['pos' => $pos]);

                $progressBar->advance();
            }
        });

        $progressBar->finish();
        echo PHP_EOL;

        $this->info("✅ POS recalculation complete.");

        return 0;
    }

    private function buildPos($ssid, $usersBySsid, $userIdBySsid): string
    {
        $path = [];

        while ($ssid) {
            $user = $usersBySsid[$ssid] ?? null;
            if (!$user) {
                break; // Broken chain
            }

            $userId = $userIdBySsid[$ssid] ?? null;
            if ($userId) {
                array_unshift($path, $userId); // prepend to build path top-down
            }

            $ssid = $user->parent_ssid;
        }

        return implode('.', $path);
    }
}
