<?php

namespace App\Console\Commands;

use App\Repository\Eloquent\UserProductColorAvailabilityRepository;
use Illuminate\Console\Command;

final class RefreshProductAvailabilityForUsersCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:refresh-product-availability-for-users-command';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Refreshes product availability for users';


    /**
     * Execute the console command.
     */
    public function handle(UserProductColorAvailabilityRepository $repository): void
    {
        $repository->refreshAvailabilityForUsers();
        $this->info('Product availability refreshed for users.');
    }
}
