<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\OrderStatusEnum;
use App\Enums\PaymentMethodEnum;
use App\Enums\TransactionCurrencyTypeEnum;
use App\Models\LocalCountry;
use App\Models\LocalCountryRegion;
use App\Models\Order;
use App\Models\ProductColor;
use App\Repository\UserRepositoryInterface;
use App\Services\OrderService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;

final class GetOrdersFromLastDbCommand extends Command
{
    protected $signature = 'orders:get-from-last-db';

    protected $description = 'Get Products and Orders from last db';

    protected UserRepositoryInterface $userRepository;

    protected OrderService $orderService;

    public function __construct(UserRepositoryInterface $userRepository, OrderService $orderService)
    {
        parent::__construct();
        $this->userRepository = $userRepository;
        $this->orderService = $orderService;
    }

    public function handle(): int
    {
        try {
            DB::select('DELETE FROM orders WHERE 1');
            DB::select('SET FOREIGN_KEY_CHECKS=0;');

            $progressBar = $this->output->createProgressBar();

            $productColors = DB::select('
                SELECT * FROM product_colors WHERE 1;
            ');
            $progressBar->setMaxSteps(count($productColors));
            $progressBar->start();
            $processedOrderIds = [];
            foreach ($productColors as $productColor) {

                $orderProducts = DB::connection('old-db')->select("
                    SELECT *
                    FROM order_product
                    WHERE order_product.product_id = $productColor->old_product_id;
                ");
                foreach ($orderProducts as $orderProduct) {
                    $oldOrder = DB::connection('old-db')->select("
                        SELECT *
                        FROM orders
                        WHERE id = $orderProduct->order_id;
                    ");

                    if (in_array($oldOrder[0]->id, $processedOrderIds)) {
                        continue;
                    }

                    $this->createOrder($productColor->id, $oldOrder[0], $productColor->old_product_id);
                    $processedOrderIds[] = $oldOrder[0]->id;
                }
                $progressBar->advance();
            }
            $progressBar->finish();
            echo PHP_EOL;

            DB::select('ALTER TABLE product_colors DROP COLUMN old_product_id;');
            DB::select('SET FOREIGN_KEY_CHECKS=1;');
        } catch (\Exception $e) {
            Log::error($e->getMessage());
        }

        return 0;
    }

    private function createOrder(int $productColorId, object $oldOrder, int $oldOrderProductId): void
    {
        $oldToNewPaymentMethods = [
            'EGP' => PaymentMethodEnum::CASH->value,
            'egp' => PaymentMethodEnum::CASH->value,
            'cu' => PaymentMethodEnum::E_WALLET->value,
            'CU' => PaymentMethodEnum::E_WALLET->value,
            'GFT' => PaymentMethodEnum::E_WALLET->value,
            'gft' => PaymentMethodEnum::E_WALLET->value,
        ];

        $oldOrderProducts = DB::connection('old-db')->select("
                    SELECT *
                    FROM orders
                        LEFT JOIN order_product
                            ON orders.id = order_product.order_id
                    WHERE orders.id = $oldOrder->id;
                ");

        $oldDelivery = DB::connection('old-db')->select("
            SELECT * FROM deliveries WHERE order_id = $oldOrder->id
        ");

        $orderData = [
            'user_id' => $oldOrder->user_id,
            'shipping_amount' => $oldDelivery[0]->price ?? 0,
            'status' => (int) $oldOrder->status === 6 ? OrderStatusEnum::DELIVERED->value : OrderStatusEnum::CANCELED->value,
            'order_payment_method' => $oldToNewPaymentMethods[$oldOrder->currency_code],
            'shipping_payment_method' => $oldToNewPaymentMethods[$oldOrder->currency_code],
            'order_payment_currency_type' => TransactionCurrencyTypeEnum::valueFromLabel(strtoupper($oldOrder->currency_code)) ?? 0,
            'shipping_payment_currency_type' => TransactionCurrencyTypeEnum::valueFromLabel(strtoupper($oldOrder->currency_code)) ?? 0,
            'recipient' => 1,
            'is_calculated' => 1,
            'created_at' => $oldOrder->created_at,
        ];
        $points = 0;
        $amount = 0;
        $amountGft = 0;
        foreach ($oldOrderProducts as $product) {
            $points = $points + ($product->point * $product->quantity);
            $amount = $amount + ($product->price * $product->quantity);
            $amountGft = $amountGft + ($product->price * $product->quantity);
        }
        $orderData['point'] = $points;
        $orderData['order_amount'] = $amount;
        $orderData['order_amount_gft'] = $amountGft;

        Order::unguard();
        $dbOrder = Event::fakeFor(function () use ($orderData) {
            return Order::query()->create($orderData);
        });

        Order::reguard();

        $oderDetails = DB::connection('old-db')->select("
            SELECT * FROM order_details WHERE order_id = $oldOrder->id;
        ");

        $localCountry = LocalCountry::query()->where('name', $oderDetails[0]->country)->first();
        $localCountryRegion = LocalCountryRegion::query()->where('name', $oderDetails[0]->city)->first();

        $orderSettingsData = [
            'order_id' => $dbOrder->id,
            'local_country_id' => $localCountry->id ?? 1,
            'local_country_region_id' => $localCountryRegion->id ?? 1,
            'name' => $oderDetails[0]->full_name,
            'phone_number' => $oderDetails[0]->phone,
            'street_name' => $oderDetails[0]->city.' '.$oderDetails[0]->address,
            'description' => $oderDetails[0]->extra,
        ];
        $dbOrder->setting()->create($orderSettingsData);

        $this->createProductColorLogs($dbOrder, $oldOrderProductId);
        $this->createInvoiceForOrder($dbOrder);
    }

    private function createProductColorLogs(object $dbOrder, int $oldOrderProductId): void
    {
        $orderProductColorLogsData = [];
        $oldOrderProducts = DB::connection('old-db')->select("
                    SELECT *
                    FROM order_product
                    WHERE order_id = $oldOrderProductId;
                ");
        foreach ($oldOrderProducts as $orderProduct) {
            $tmpProductColor = ProductColor::query()
                ->where('old_product_id', $oldOrderProductId)
                ->first();

            $orderProductColorLogsData[] = [
                'product_color_id' => $tmpProductColor->id,
                'price_cu' => $orderProduct->price ?? 0,
                'price_gft' => $orderProduct->price ?? 0,
                'point' => $orderProduct->point ?? 0,
                'quantity' => $orderProduct->quantity,
                'color_code' => $tmpProductColor->color_code,
            ];
        }

        $dbOrder->products()->createMany($orderProductColorLogsData);
    }

    private function createInvoiceForOrder(object $dbOrder): void
    {
        $user = $this->userRepository->find($dbOrder->user_id);
        if ($user) {
            $this->orderService->createInvoiceForOrder($dbOrder, $user);
        }
    }
}
