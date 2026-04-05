<?php

namespace App\Observers;

use App\Enums\AccountActivityTrackingTypeEnum;
use App\Enums\OrderPaymentForType;
use App\Enums\OrderStatusEnum;
use App\Enums\PaymentMethodEnum;
use App\Enums\TransactionCurrencyTypeEnum;
use App\Enums\WalletTypeEnum;
use App\Jobs\UpdateUpwardsTreeQualificationJob;
use App\Models\Order;
use App\Repository\TransactionRepositoryInterface;
use App\Repository\UserRepositoryInterface;
use App\Repository\WalletRepositoryInterface;
use App\Services\AccountActivityService;
use App\Services\OrderService;
use Illuminate\Support\Facades\DB;

final readonly class OrderObserver
{
    public function __construct(
        private OrderService $orderService,
        private UserRepositoryInterface $userRepository,
        private TransactionRepositoryInterface $transactionRepository,
        private WalletRepositoryInterface $walletRepository,
        private AccountActivityService $accountActivityService,
    ) {}

    public function created(Order $order): void
    {
        dispatch(new UpdateUpwardsTreeQualificationJob($order->user_id))->onQueue('qualifications');

        if ((float) $order->order_amount !== (float) $order->order_owing_amount) {
            $this->createPaymentForOrderActivity($order);
        }

        if ((float) $order->shipping_amount !== (float) $order->shipping_owing_amount) {
            $this->createPaymentForShippingActivity($order);
        }
    }

    public function updating(Order $order): void
    {
        if ($order->status === OrderStatusEnum::CANCELED->value) {
            $adminId = $this->userRepository->firstWhere(['ssid' => config('transactionInfo.user_ssid')])->id;

            $user = $this->userRepository->find($order->user_id ?? $order->retired_user_id);
            $warehouse = $order->warehouse_id ? $this->userRepository->find($order->warehouse_id) : null;

            if ($order->order_payment_method === PaymentMethodEnum::E_WALLET->value) {
                $payedForOrder = $order->order_payment_currency_type === TransactionCurrencyTypeEnum::GFT->value
                    ? $order->order_amount_gft - $order->order_owing_amount
                    : $order->order_amount - $order->order_owing_amount;

                if ($payedForOrder > 0) {
                    $orderPaymentWalletType = $this->transactionRepository->firstWhere([
                        'order_id' => $order->id,
                        'order_payment_for_type' => OrderPaymentForType::ORDER->value,
                    ])->currency_type ?? $order->order_payment_currency_type;

                    $this->orderService->createTransaction(
                        $order->id,
                        OrderPaymentForType::ORDER->value,
                        $payedForOrder,
                        config('transactionInfo.description_for_cancel_order'),
                        PaymentMethodEnum::E_WALLET->value,
                        $orderPaymentWalletType,
                        $adminId,
                        ($warehouse?->id && (int) $order->order_payment_currency_type === TransactionCurrencyTypeEnum::CU->value)
                            ? $warehouse->id
                            : $user->id,
                    );

                    $this->walletRepository->updateWhere(
                        [
                            'user_id' => ($warehouse?->id && (int) $order->order_payment_currency_type === TransactionCurrencyTypeEnum::CU->value)
                                ? $warehouse->id
                                : $user->id,
                            'type' => $orderPaymentWalletType,
                        ],
                        [
                            'amount' => DB::raw('amount + '.$payedForOrder),
                        ]
                    );
                    $this->walletRepository->updateWhere(
                        [
                            'user_id' => $adminId,
                            'type' => $orderPaymentWalletType,
                        ],
                        [
                            'amount' => DB::raw('amount - '.$payedForOrder),
                        ]
                    );
                }
            }

            if ($order->shipping_payment_method === PaymentMethodEnum::E_WALLET->value) {
                $payedForShipping = $order->shipping_amount - $order->shipping_owing_amount;

                if ($payedForShipping > 0) {
                    $orderPaymentWalletType = $this->transactionRepository->firstWhere([
                        'order_id' => $order->id,
                        'order_payment_for_type' => OrderPaymentForType::SHIPPING->value,
                    ])->currency_type ?? $order->shipping_payment_currency_type;

                    $this->orderService->createTransaction(
                        $order->id,
                        OrderPaymentForType::SHIPPING->value,
                        $payedForShipping,
                        config('transactionInfo.description_for_cancel_order'),
                        PaymentMethodEnum::E_WALLET->value,
                        $orderPaymentWalletType,
                        $adminId,
                        ($warehouse?->id && (int) $order->shipping_payment_currency_type === TransactionCurrencyTypeEnum::CU->value)
                            ? $warehouse->id
                            : $user->id
                    );

                    if (! $order->is_paid_for_delivery) {
                        $this->walletRepository->updateWhere(
                            [
                                'user_id' => ($warehouse?->id && (int) $order->shipping_payment_currency_type === TransactionCurrencyTypeEnum::CU->value)
                                    ? $warehouse->id
                                    : $user->id,
                                'type' => WalletTypeEnum::GENERAL->value,
                            ],
                            [
                                'amount' => DB::raw('amount + '.$payedForShipping),
                            ]
                        );
                        $this->walletRepository->updateWhere(
                            [
                                'user_id' => $adminId,
                                'type' => WalletTypeEnum::GENERAL->value,
                            ],
                            [
                                'amount' => DB::raw('amount - '.$payedForShipping),
                            ]
                        );
                    }
                }
            }

            if ($order->order_payment_currency_type !== TransactionCurrencyTypeEnum::GFT->value) {
                $userOldPoint = $user->point;
                $userPoint = $userOldPoint - $order->point;
                $this->orderService->updateParentChildrenCount($user, $userPoint, false);
                $this->orderService->updateUserPoint($user, $userPoint);
                $this->orderService->checkUserFirstActivationHistory($user, $order, $userOldPoint);
            }

            $this->orderService->updateProductColorQuantitiesAfterCancelOrder($order);
            $this->orderService->updateUserProductColorAvailabilityAfterCancelOrder($order);
            $this->createUpdateOrderActivity($order, AccountActivityTrackingTypeEnum::CANCELED_ORDER->value);
        }
    }

    public function updated(Order $order): void
    {
        if (! $order->user_id) {
            return;
        }

        dispatch(new UpdateUpwardsTreeQualificationJob($order->user_id))->onQueue('qualifications');
    }

    private function createPaymentForOrderActivity(Order $order): void
    {
        $isGftCurrency = $order->order_payment_currency_type === TransactionCurrencyTypeEnum::GFT->value;
        $amount = $isGftCurrency ? $order->order_amount_gft : ($order->order_amount - $order->order_owing_amount);

        $this->accountActivityService->createOrderAccountActivity(
            AccountActivityTrackingTypeEnum::PAYMENT_FOR_ORDER->value,
            $order->id,
            $order->order_payment_currency_type,
            $amount,
        );
    }

    private function createPaymentForShippingActivity(Order $order): void
    {
        $this->accountActivityService->createOrderAccountActivity(
            AccountActivityTrackingTypeEnum::PAYMENT_FOR_SHIPPING->value,
            $order->id,
            $order->shipping_payment_currency_type ?? TransactionCurrencyTypeEnum::EXTERNAL->value,
            $order->shipping_amount - $order->shipping_owing_amount,
        );
    }

    private function createUpdateOrderActivity(Order $order, int $type): void
    {
        $this->accountActivityService->createUpdateOrderActivity($type, $order->id, $order->user_id);
    }
}
