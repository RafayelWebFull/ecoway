<?php

namespace Database\Seeders;

use App\Enums\OrderStatusEnum;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Seeder;

final class AddUsersFirstActivationInfoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = User::all();

        foreach ($users as $user) {
            $orders = Order::where('user_id', $user->id)
                ->where('status', OrderStatusEnum::DELIVERED->value)
                ->orderBy('created_at', 'asc')
                ->get();

            $sum = 0;
            $lastOrderId = null;

            foreach ($orders as $order) {
                $sum += $order->point;

                if ($sum >= 50) {
                    $lastOrderId = $order->id;
                    break;
                }
            }

            if ($lastOrderId) {
                $user->firstActivationHistory()->updateOrCreate([], [
                    'order_id' => $lastOrderId,
                ]);
            }
        }
    }
}
