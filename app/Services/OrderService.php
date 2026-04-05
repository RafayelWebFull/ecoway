<?php

namespace App\Services;

use App\Enums\AccountActivityTrackingTypeEnum;
use App\Enums\ChangeableStatusEnum;
use App\Enums\ChangeOrderStatusAccessRoleEnum;
use App\Enums\CombineOrderValidStatusesEnum;
use App\Enums\InvoiceTypeEnum;
use App\Enums\NotificationTypeEnum;
use App\Enums\OrderPaymentForType;
use App\Enums\OrderRecipientEnum;
use App\Enums\OrderStatusEnum;
use App\Enums\PaymentMethodEnum;
use App\Enums\RoleEnum;
use App\Enums\StockTypeEnum;
use App\Enums\TransactionCurrencyTypeEnum;
use App\Enums\TransactionTypeEnum;
use App\Enums\WalletTypeEnum;
use App\Exceptions\ErrorMessageException;
use App\Formatters\Interfaces\GetCombinedOrdersForDeliveryAccountRequestFormatterInterface;
use App\Formatters\Interfaces\GetOrderListForAdminRequestFormatterInterface;
use App\Formatters\Interfaces\GetOrderListForPartnerRequestFormatterInterface;
use App\Formatters\Interfaces\GetOrdersForDeliveryAccountRequestFormatterInterface;
use App\Jobs\ExportAdminOrderJob;
use App\Jobs\ExportDeliveryAccountDeliveryOrderJob;
use App\Jobs\ExportDeliveryAccountOrderJob;
use App\Jobs\ExportDeliveryOrderJob;
use App\Jobs\ExportOrderJob;
use App\Repository\AccountActivityRepositoryInterface;
use App\Repository\CartRepositoryInterface;
use App\Repository\CombinedOrderRepositoryInterface;
use App\Repository\InvoiceTypeRepositoryInterface;
use App\Repository\LocalCountryRegionRepositoryInterface;
use App\Repository\OrderProductColorLogRepositoryInterface;
use App\Repository\OrderRepositoryInterface;
use App\Repository\OrderSettingRepositoryInterface;
use App\Repository\ProductColorRepositoryInterface;
use App\Repository\ProductColorTranslationHistoryRepositoryInterface;
use App\Repository\ProductRepositoryInterface;
use App\Repository\PromotionOrderRepositoryInterface;
use App\Repository\PromotionProductRepositoryInterface;
use App\Repository\PromotionRepositoryInterface;
use App\Repository\ShippingPriceRepositoryInterface;
use App\Repository\StockRepositoryInterface;
use App\Repository\TransactionRepositoryInterface;
use App\Repository\UserProductColorAvailabilityRepositoryInterface;
use App\Repository\UserQualificationRepositoryInterface;
use App\Repository\UserRepositoryInterface;
use App\Repository\UserShippingAddressRepositoryInterface;
use App\Repository\WalletRepositoryInterface;
use App\Traits\CheckPromotionForProduct;
use App\Traits\DetectsOrderCurrency;
use App\Traits\MultipleOrderNumbersTrait;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

final readonly class OrderService
{
    use DetectsOrderCurrency, MultipleOrderNumbersTrait, CheckPromotionForProduct;

    public function __construct(
        private OrderRepositoryInterface $orderRepository,
        private CartRepositoryInterface $cartRepository,
        private ShippingPriceRepositoryInterface $shippingPriceRepository,
        private OrderSettingRepositoryInterface $orderSettingRepository,
        private UserShippingAddressRepositoryInterface $userShippingAddressRepository,
        private OrderProductColorLogRepositoryInterface $orderProductColorLogRepository,
        private ProductColorTranslationHistoryRepositoryInterface $productColorTranslationHistoryRepository,
        private WalletRepositoryInterface $walletRepository,
        private UserRepositoryInterface $userRepository,
        private TransactionRepositoryInterface $transactionRepository,
        private ProductColorRepositoryInterface $productColorRepository,
        private GetOrderListForPartnerRequestFormatterInterface $getOrderListForPartnerRequestFormatter,
        private GetOrderListForAdminRequestFormatterInterface $getOrderListForAdminRequestFormatter,
        private GetOrdersForDeliveryAccountRequestFormatterInterface $getOrdersForDeliveryAccountRequestFormatter,
        private UserQualificationRepositoryInterface $userQualificationRepository,
        private StockRepositoryInterface $stockRepository,
        private InvoiceTypeRepositoryInterface $invoiceTypeRepository,
        private AccountActivityService $accountActivityService,
        private UserProductColorAvailabilityRepositoryInterface $userProductColorAvailabilityRepository,
        private CombinedOrderRepositoryInterface $combinedOrderRepository,
        private NotificationService $notificationService,
        private LocalCountryRegionRepositoryInterface $localCountryRegionRepository,
        private AccountActivityRepositoryInterface $accountActivityRepository,
        private GetCombinedOrdersForDeliveryAccountRequestFormatterInterface $getCombinedOrdersForDeliveryAccountRequestFormatter,
        private ProductRepositoryInterface $productRepository,
        private PromotionRepositoryInterface $promotionRepository,
        private PromotionProductRepositoryInterface $promotionProductRepository,
        private PromotionOrderRepositoryInterface $promotionOrderRepository,
    ) {}

    /**
     * @param
     *   array{
     *     recipient_info: array{
     *          recipient: OrderRecipientEnum[0, 1],
     *          local_country_id: integer,
     *          local_country_region_id: integer,
     *          name: string,
     *          phone_number: integer,
     *          phone_number2: integer,
     *          street_name: string,
     *          apartment: string,
     *          floor: string,
     *          description: text,
     *          save_address: bool,
     *     },
     *     notify_me: bool,
     *     paid_for_order: integer,
     *     order_payment_method: PaymentMethodEnum[0, 1],
     *     paid_for_shipping: integer,
     *     shipping_payment_method: PaymentMethodEnum[0, 1],
     *  }
     * $validatedData
     */
    public function store(array $validatedData): object|bool
    {
        try {
            DB::beginTransaction();
            $user = auth()->user();

            $isWalletPayment =
                (int) ($validatedData['order_payment_method'] ?? 0) === PaymentMethodEnum::E_WALLET->value ||
                (int) ($validatedData['shipping_payment_method'] ?? 0) === PaymentMethodEnum::E_WALLET->value;

            if ($isWalletPayment) {
                $financePassword = $validatedData['finance_password'] ?? null;

                if (! $financePassword || ! Hash::check($financePassword, $user->finance_password)) {
                    return false;
                }
            }

            if (! $user->cart->count() || $user->settings->is_closed_for_bonus_calculation) {
                return false;
            }

            $userOldPoint = $user->point;

            if (
                ! isset($validatedData['order_payment_wallet_type'])
                || (int) $validatedData['order_payment_wallet_type'] !== WalletTypeEnum::BONUS->value
            ) {
                $orderPoint = $this->getOrderPoint($user->id);
                $userPoint = $userOldPoint + $orderPoint;
                $this->updateParentChildrenCount($user, $userPoint);
                $this->updateUserPoint($user, $userPoint);
            }

            $order = $this->createOrder($validatedData);
            $this->checkUserFirstActivationHistory($user, $order, $userOldPoint);
            $this->createOrderSetting($validatedData['recipient_info'], $order->id);
            $this->createOrderProductColorLog($order);
            $this->orderRepository->createChangeOrderStatusHistory($order, OrderStatusEnum::CONFIRMED->value);
            $this->createInvoiceForOrder($order, $user);
            $userIdTo = $this->userRepository->firstWhere(['ssid' => config('transactionInfo.user_ssid')])->id;

            if ((int) $validatedData['order_payment_method'] === PaymentMethodEnum::E_WALLET->value) {
                $wallet = $this->walletRepository->firstWhere([
                    'user_id' => $user->id,
                    'type' => $validatedData['order_payment_wallet_type'],
                ]);

                $adminWallet = $this->walletRepository->firstWhere([
                    'user_id' => $userIdTo,
                    'type' => $validatedData['order_payment_wallet_type'],
                ]);

                if ((int) $validatedData['order_payment_wallet_type'] === WalletTypeEnum::BONUS->value) {
                    if($wallet->amount < $order->order_amount_gft){
                        return false;
                    }
                    $paidForOrder = $order->order_amount_gft;
                } else {
                    $paidForOrder = $validatedData['paid_for_order'];
                }

                $wallet->amount = DB::raw('amount - '.$paidForOrder);
                $wallet->save();

                $adminWallet->amount = DB::raw('amount + '.$paidForOrder);
                $adminWallet->save();

                $this->createTransaction(
                    $order->id,
                    OrderPaymentForType::ORDER->value,
                    $paidForOrder,
                    config('transactionInfo.description_for_order'),
                    PaymentMethodEnum::E_WALLET->value,
                    $validatedData['order_payment_wallet_type'],
                    $user->id,
                    $userIdTo,
                );
                $this->notificationService->createNotification($user, NotificationTypeEnum::WRITE_OFF_CU_GFT_FOR_ORDER_PAYMENT->value);
            }
            if ($validatedData['shipping_payment_method'] == PaymentMethodEnum::E_WALLET->value) {
                $wallet = $this->walletRepository->firstWhere([
                    'user_id' => $user->id,
                    'type' => WalletTypeEnum::GENERAL->value,
                ]);
                $adminWallet = $this->walletRepository->firstWhere([
                    'user_id' => $userIdTo,
                    'type' => WalletTypeEnum::GENERAL->value,
                ]);

                $walletAmount = $wallet->amount - $validatedData['paid_for_shipping'];
                $wallet->update(['amount' => $walletAmount]);
                $adminWalletAmount = (float) $adminWallet->amount + (float) $validatedData['paid_for_shipping'];
                $adminWallet->update(['amount' => $adminWalletAmount]);

                $this->createTransaction(
                    $order->id,
                    OrderPaymentForType::SHIPPING->value,
                    $validatedData['paid_for_shipping'],
                    config('transactionInfo.description_for_shipping'),
                    PaymentMethodEnum::E_WALLET->value,
                    WalletTypeEnum::GENERAL->value,
                    $user->id,
                    $userIdTo,
                );
            }
            $this->updateProductsAfterOrder();
            $this->deleteUserCart();

            $this->notificationService->createNotification($user, NotificationTypeEnum::CREATED_ORDER->value);
            $this->notificationService->createClientOrderNotification(NotificationTypeEnum::CLIENT_CREATED_ORDER->value);
            $this->accountActivityService->createUpdateOrderActivity(AccountActivityTrackingTypeEnum::CONFIRMED_ORDER->value, $order->id);
            DB::commit();

            return $order;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    /**
     * @throws ErrorMessageException
     */
    public function adminUpdateOrder(int $orderId, array $data): int
    {
        try {
            $order = $this->orderRepository->find($orderId);
            if ($order->status === OrderStatusEnum::CANCELED->value ||
                $order->status === OrderStatusEnum::DELIVERED->value
            ) {
                return ResponseAlias::HTTP_CONFLICT;
            }

            DB::beginTransaction();
            if (! empty($data['updated_products'])) {
                $this->updateProductsFromOrder($order, $data['updated_products']);
            }

            if (! empty($data['deleted_product_ids'])) {
                $this->deleteProductColorFromOrder($order, $data['deleted_product_ids']);
            }

            if (! empty($data['description'])) {
                $order->setting()->update(['description' => $data['description']]);
                $this->accountActivityService->createAddDescriptionInOrderActivity(
                    AccountActivityTrackingTypeEnum::ADD_MORE_INFORMATION_FOR_ORDER->value,
                    $orderId,
                    $data['description'],
                );
            }

            if (! empty($data['address'])) {
                $this->updateOrderAddress($order, $data['address']);
            }

            if (! empty($data['added_products'])) {
                $this->addProductInOrder($order, $data['added_products']);
            }

            if (! empty($data['local_country_region_id'])) {
                $this->updateOrderRegionId($order, $data['local_country_region_id']);
            }

            $this->notificationService->createNotification($order->user, NotificationTypeEnum::CHANGE_IN_ORDER->value);
            DB::commit();

            return ResponseAlias::HTTP_OK;
        } catch (ErrorMessageException $errorMessageException) {
            throw $errorMessageException;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return ResponseAlias::HTTP_BAD_REQUEST;
    }

    /**
     * @param
     *   array{
     *     recipient_info: array{
     *          recipient: OrderRecipientEnum[0, 1],
     *          local_country_id: integer,
     *          local_country_region_id: integer,
     *          name: string,
     *          phone_number: integer,
     *          phone_number2: integer,
     *          street_name: string,
     *          apartment: string,
     *          floor: string,
     *          description: text,
     *          save_address: bool,
     *     },
     *     notify_me: bool,
     *     paid_for_order: integer,
     *     order_payment_method: PaymentMethodEnum[0, 1],
     *     paid_for_shipping: integer,
     *     shipping_payment_method: PaymentMethodEnum[0, 1],
     *  }
     * $validatedData
     */
    private function createOrder(array $validatedData): object
    {
        $user = auth()->user();

        $data['user_id'] = $user->id;
        $activePromotion = $this->promotionRepository->whereExists(['is_active' => true]);
        $orderData = $this->getOrderAmount($user, $activePromotion);

        $data['order_payment_currency_type'] = $validatedData['order_payment_wallet_type'] ?? TransactionCurrencyTypeEnum::EXTERNAL->value;
        $data['order_payment_method'] = $validatedData['order_payment_method'];
        $data['order_amount'] = $orderData['discountedAmount'];
        $data['original_amount'] = $orderData['originalAmount']['amount_cu'];
        $data['order_amount_gft'] = $orderData['originalAmount']['amount_gft'];
        $data['order_owing_amount'] = $data['order_amount'];
        if ((int) $validatedData['order_payment_method'] === PaymentMethodEnum::E_WALLET->value) {
            $data['order_owing_amount'] = 0;
            if ((int) $validatedData['order_payment_wallet_type'] === WalletTypeEnum::GENERAL->value) {
                $data['order_owing_amount'] = $this->getOrderOwingAmount(
                    $data['order_amount'],
                    $validatedData['paid_for_order']
                );
            }
        }
        $data['shipping_payment_method'] = $validatedData['shipping_payment_method'];
        $data['shipping_amount'] = $this->getSippingAmount($validatedData['recipient_info']['local_country_region_id']);
        $data['shipping_owing_amount'] = $data['shipping_amount'];
        $data['shipping_payment_currency_type'] = 1;
        if ($validatedData['shipping_payment_method'] == PaymentMethodEnum::E_WALLET->value) {
            $data['shipping_payment_currency_type'] = WalletTypeEnum::GENERAL->value;
            $data['shipping_owing_amount'] = $this->getShippingOwingAmount(
                $data['shipping_amount'],
                $validatedData['paid_for_shipping']
            );
        }

        $data['point'] = $this->getOrderPoint($user->id, true);
        $data['original_point'] = $this->getOrderPoint($user->id);
        $data['recipient'] = $validatedData['recipient_info']['recipient'];
        $data['notify_me'] = $validatedData['notify_me'];
        $order = $this->orderRepository->create($data);
        foreach ($orderData['promotionIds'] as $promotionId) {
            $this->promotionOrderRepository->create([
                'promotion_id' => $promotionId,
                'order_id' => $order->id,
            ]);
        }
        return $order;
    }

    private function getOrderAmount(object $user, bool $isHasActivePromotion): array
    {
        $cart = $this->cartRepository->getProductsFromCart($user->id);

        $amounts = [
            'amount_cu' => 0,
            'amount_gft' => 0,
        ];
        $discountedAmount = 0;
        $promotionIds = [];
        $firstPriority = null;

        foreach ($cart as $item) {
            $promotionProductInfo = $this->canUsePromotionForProduct($item->productColor->id, $isHasActivePromotion);
            if ($promotionProductInfo) {
                if (!in_array($promotionProductInfo['promotion_id'], $promotionIds)) {
                    if ($firstPriority === null) {
                        $firstPriority = $promotionProductInfo['priority'];
                        $promotionIds[] = $promotionProductInfo['promotion_id'];
                    } else {
                        $currentPriority = $promotionProductInfo['priority'];
                        if ($currentPriority === $firstPriority) {
                            $promotionIds[] = $promotionProductInfo['promotion_id'];
                        }
                    }
                }
                $discountedAmount += $promotionProductInfo['discounted_price'] * $item->quantity;
            } else {
                $discountedAmount += $item->productColor->product->price_cu * $item->quantity;
            }
            $amounts['amount_cu'] += $item->productColor->product->price_cu * $item->quantity;
            $amounts['amount_gft'] += $item->productColor->product->price_gft * $item->quantity;
        }

        return [
            'originalAmount' => $amounts,
            'discountedAmount' => $discountedAmount,
            'promotionIds' => $promotionIds
        ];
    }

    private function getBranchOrderAmount(array $productColors, bool $isHasActivePromotion, object $user): array
    {
        $amounts = [
            'amount_cu' => 0,
            'amount_gft' => 0,
        ];

        $discountedAmount = 0;
        $promotionIds = [];
        $firstPriority = null;

        foreach ($productColors as $item) {
            $productColor = $this->productColorRepository->find($item['id']);

            $quantity = $item['quantity'];
            $promotionProductInfo = $this->canUsePromotionForProduct($productColor->id, $isHasActivePromotion, $user);
            if ($promotionProductInfo) {
                if (!in_array($promotionProductInfo['promotion_id'], $promotionIds)) {
                    if ($firstPriority === null) {
                        $firstPriority = $promotionProductInfo['priority'];
                        $promotionIds[] = $promotionProductInfo['promotion_id'];
                    } else {
                        $currentPriority = $promotionProductInfo['priority'];
                        if ($currentPriority === $firstPriority) {
                            $promotionIds[] = $promotionProductInfo['promotion_id'];
                        }
                    }
                }
                $discountedAmount += $promotionProductInfo['discounted_price'] * $quantity;
            } else {
                $discountedAmount += $productColor->product->price_cu * $quantity;
            }

            $amounts['amount_cu'] += $productColor->product->price_cu * $quantity;
            $amounts['amount_gft'] += $productColor->product->price_gft * $quantity;
        }

        return [
            'originalAmount' => $amounts,
            'discountedAmount' => $discountedAmount,
            'promotionIds' => $promotionIds
        ];
    }

    private function getSippingAmount(int $localCountryRegionId)
    {
        return $this->shippingPriceRepository->firstWhere(['local_country_region_id' => $localCountryRegionId])->price;
    }

    private function getOrderOwingAmount(float $orderAmount, float $paidForOrder): float
    {
        return $orderAmount - $paidForOrder;
    }

    private function getShippingOwingAmount(float $shippingAmount, float $paidForShipping): float
    {
        return $shippingAmount - $paidForShipping;
    }

    /**
     * @param
     *   array{
     *     recipient: OrderRecipientEnum[0, 1],
     *     local_country_id: integer,
     *     local_country_region_id: integer,
     *     name: string,
     *     phone_number: integer,
     *     phone_number2: integer,
     *     street_name: string,
     *     apartment: string,
     *     floor: string,
     *     description: text,
     *     save_address: bool,
     *   },
     * $recipientInfo
     */
    private function createOrderSetting(array $recipientInfo, int $orderId): void
    {
        if ($recipientInfo['recipient'] == OrderRecipientEnum::PARTNER->value && $recipientInfo['save_address']) {

            $this->updateOrCreateShippingAddress($recipientInfo);
        }
        $recipientInfo['order_id'] = $orderId;

        $this->orderSettingRepository->create($recipientInfo);
    }

    /**
     * @param
     *   array{
     *     recipient: OrderRecipientEnum[0, 1],
     *     local_country_id: integer,
     *     local_country_region_id: integer,
     *     name: string,
     *     phone_number: integer,
     *     phone_number2: integer,
     *     street_name: string,
     *     apartment: string,
     *     floor: string,
     *     description: text,
     *     save_address: bool,
     *   },
     * $recipientInfo
     */
    private function updateOrCreateShippingAddress(array $recipientInfo): void
    {
        $userId = auth()->id();
        $searchAttributes = [
            'user_id' => $userId,
        ];

        $this->userShippingAddressRepository->updateOrCreate($searchAttributes, $recipientInfo);
    }

    private function createOrderProductColorLog(object $order): void
    {
        $user = auth()->user();
        $orderId = $order->id;
        $orderCurrencyPaymentType = $order->order_payment_currency_type;
        $userCart = $this->cartRepository->getProductsFromCart($user->id);
        $activePromotion = $this->promotionRepository->whereExists(['is_active' => true]);

        foreach ($userCart as $item) {
            $promotionProductInfo = $this->canUsePromotionForProduct($item->productColor->id, $activePromotion);
            if (!empty($promotionProductInfo)) {
                $data['price_cu'] = $promotionProductInfo['discounted_price'];
                $data['point'] = $promotionProductInfo['discounted_point'];
            } else {
                $data['price_cu'] = $item->productColor->product->price_cu;
                $data['point'] = $item->productColor->product->point * $item->quantity;
            }
            $data['order_id'] = $orderId;
            $data['product_color_id'] = $item->productColor->id;
            $data['price_gft'] = $item->productColor->product->price_gft;
            $data['quantity'] = $item->quantity;
            $data['color_code'] = $item->productColor->color_code;

            $this->createProductColorTranslationHistory($item, $orderId);
            $this->orderProductColorLogRepository->create($data);
            $this->updateUserProductColorAvailability($user->id, $orderCurrencyPaymentType, $item->productColor, $item->quantity);
        }

    }

    private function createProductColorTranslationHistory(object $products, int $orderId): void
    {
        $data = [];
        foreach ($products->productColor->translations as $translation) {
            $data[$translation->language_id]['order_id'] = $orderId;
            $data[$translation->language_id]['product_color_id'] = $translation->product_color_id;
            $data[$translation->language_id]['language_id'] = $translation->language_id;
            $data[$translation->language_id]['color_name'] = $translation->color_name;
        }

        foreach ($products->productColor->product->translations as $parentTranslation) {
            $data[$parentTranslation->language_id]['product_name'] = $parentTranslation->name;
        }

        foreach ($data as $translations) {
            $this->productColorTranslationHistoryRepository->create($translations);
        }
    }

    public function createTransaction(
        int $orderId,
        int $orderPaymentForType,
        float $paidForOrder,
        string $description,
        int $paymentMethod,
        int $orderPaymentWalletType,
        int $userIdFrom,
        int $userIdTo,
    ): void {
        $walletIdTo = $this->walletRepository->firstWhere([
            'user_id' => $userIdTo,
            'type' => $orderPaymentWalletType,
        ])->id;
        $walletIdFrom = $this->walletRepository->firstWhere([
            'user_id' => $userIdFrom,
            'type' => $orderPaymentWalletType,
        ])->id;

        $data = [];
        $data['order_id'] = $orderId;
        $data['user_id_from'] = $userIdFrom;
        $data['user_id_to'] = $userIdTo;
        $data['wallet_id_from'] = $walletIdFrom;
        $data['wallet_id_to'] = $walletIdTo;
        $data['amount'] = $paidForOrder;
        $data['currency_type'] = $orderPaymentWalletType;
        $data['type'] = $paymentMethod;
        $data['wallet_type'] = $orderPaymentWalletType;
        $data['order_payment_for_type'] = $orderPaymentForType;
        $data['description'] = $description;

        $this->transactionRepository->create($data);
    }

    private function updateProductsAfterOrder(): void
    {
        $userId = auth()->id();
        $cart = $this->cartRepository->getProductsFromCart($userId);

        foreach ($cart as $item) {
            $productColor = $this->productColorRepository->firstWhere(['id' => $item->product_color_id]);
            $productColorStock = $this->stockRepository->firstWhere([
                'product_color_id' => $productColor->id,
                'type' => StockTypeEnum::STORE->value,
            ]);
            $productColorStock->update([
                'count' => DB::raw("count - {$item->quantity}"),
            ]);
        }
    }

    private function getOrderPoint(int $userId, bool $isCheckPromotion = false): float
    {
        $cart = $this->cartRepository->getProductsFromCart($userId);
        $activePromotion = $this->promotionRepository->whereExists(['is_active' => true]);
        return $cart->sum(function ($item) use ($activePromotion, $isCheckPromotion) {
            if($isCheckPromotion) {
                $promotionProductInfo = $this->canUsePromotionForProduct($item->productColor->id, $activePromotion);
                if (isset($promotionProductInfo)) {
                    return $promotionProductInfo['discounted_point'] * $item->quantity;
                }
            }
            return $item->productColor->product->point * $item->quantity;
        });
    }

    private function getBranchOrderPoint(array $productColors, object $orderUser = null)
    {
        $productColorIds = collect($productColors)->pluck('id')->toArray();

        $productColorModels = $this->productColorRepository->getWhereIn('id', $productColorIds)->keyBy('id');

        $activePromotion = $this->promotionRepository->whereExists(['is_active' => true]);
        return collect($productColors)->sum(function ($item) use ($productColorModels, $activePromotion, $orderUser) {
            $productColor = $productColorModels->get($item['id']);

            if($orderUser) {
                $promotionProductInfo = $this->canUsePromotionForProduct($productColor->id, $activePromotion, $orderUser);
                if (isset($promotionProductInfo)) {
                    return $promotionProductInfo['discounted_point'] * $item['quantity'];
                }
            }

            return $productColor ? ($productColor->product->point * $item['quantity']) : 0;
        });
    }

    public function updateUserPoint(object $user, float $userPoint): void
    {
        $updateData = ['point' => $userPoint];

        if ($userPoint >= config('ecoway-conf.success_point') && $user->retired) {
            $updateData['retired'] = false;
        }

        $user->update($updateData);
    }

    private function deleteUserCart(): void
    {
        $cart = $this->cartRepository->findWhere(['user_id' => auth()->id()]);

        foreach ($cart as $item) {
            $item->forceDelete();
        }
    }

    public function getOrdersForPartner(array $filters): LengthAwarePaginator|false
    {
        try {
            $formatedFilters = ($this->getOrderListForPartnerRequestFormatter)($filters);
            $user = auth()->user();

            $orders = $this->orderRepository->getOrdersForPartner($formatedFilters, $user->id);

            foreach ($orders as $order) {
                $order->currency = $this->getOrderCurrency($order);
            }

            return $orders;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getOrders(array $filters): LengthAwarePaginator|false
    {
        try {
            $authUser = auth()->user();

            return $this->getOrdersFor($authUser, $filters);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getOrdersForAdmin(array $filters): LengthAwarePaginator|false
    {
        try {
            $formatedFilters = ($this->getOrderListForAdminRequestFormatter)($filters);

            $orders = $this->orderRepository->getOrders($formatedFilters);
            $this->addCurrencyAndIncludedItemCountToOrders($orders, $filters['code'] ?? null);

            return $orders;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getOrdersFor($authUser, $filters): false|LengthAwarePaginator
    {
        if ($authUser->hasRole(RoleEnum::BRANCH_ACCOUNT->label())) {
            return $this->getOrdersForBranch($filters);
        }

        return $this->getOrdersForAdmin($filters);
    }

    public function getOrdersForBranch(array $filters): LengthAwarePaginator|false
    {
        try {
            $formatedFilters = ($this->getOrderListForAdminRequestFormatter)($filters);
            $formatedFilters->warehouseId = auth()->id();

            $orders = $this->orderRepository->getOrders($formatedFilters);

            $this->addCurrencyAndIncludedItemCountToOrders($orders, $filters['code'] ?? null);

            return $orders;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function exportOrders(array $filters): bool
    {
        try {
            $authUser = auth()->user();

            return $this->exportOrdersFor($authUser, $filters);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function exportOrdersFor($authUser, array $filters): bool
    {
        if ($authUser->hasRole(RoleEnum::BRANCH_ACCOUNT->label())) {
            return $this->exportBranchOrders($filters);
        }

        $adminRoles = [
            RoleEnum::SUPER_ADMIN->label(),
            RoleEnum::WAREHOUSE_MANAGER->label(),
            RoleEnum::SUPPORT_DELIVERY_ACCOUNT->label(),
            RoleEnum::SUPPORT_MANAGER_ACCOUNT->label(),
            RoleEnum::SUPPORT_ACCOUNT->label(),
        ];

        if ($authUser->hasAnyRole($adminRoles)) {
            return $this->exportAdminOrders($filters);
        }

        return $this->exportOrdersForUser($filters);
    }

    public function exportOrdersForUser(array $filters): bool
    {
        try {
            $formattedFilters = ($this->getOrderListForPartnerRequestFormatter)($filters);
            $user = auth()->user();
            dispatch(new ExportOrderJob($formattedFilters, $user))->onQueue('export');

            return true;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function exportBranchOrders(mixed $filters): bool
    {
        try {
            $formattedFilters = ($this->getOrderListForAdminRequestFormatter)($filters);
            $user = auth()->user();

            $formattedFilters->warehouseId = $user->id;
            dispatch(new ExportAdminOrderJob($formattedFilters, $user))->onQueue('export');

            return true;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function exportAdminOrders(array $filters): bool
    {
        try {
            $formattedFilters = ($this->getOrderListForAdminRequestFormatter)($filters);
            $user = auth()->user();

            dispatch(new ExportAdminOrderJob($formattedFilters, $user))->onQueue('export');

            return true;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getSingleOrder(int $orderId, array $validatedData): object|false
    {
        try {
            $order = $this->orderRepository->getSingleOrder($orderId, $validatedData['language_code']);
            $order->paid_for_order = $this->calculatePaidAmount($order);
            $order->currency = $this->getOrderCurrency($order);
            $order->order_tracking = $this->accountActivityRepository->getActivitiesForOrder($orderId);

            return $order;
        } catch (Exception $e) {
            Log::error($e->getMessage());

            return false;
        }
    }

    private function calculatePaidAmount($order): float
    {
        return $order->order_payment_currency_type === TransactionCurrencyTypeEnum::GFT->value
            ? $order->order_amount_gft
            : $order->order_amount - $order->order_owing_amount;
    }

    public function getSingleOrderForRole(int $orderId, array $validatedData): object|false
    {
        try {
            $order = $this->orderRepository->getSingleOrder($orderId, $validatedData['language_code']);
            $order->is_valid_pay_for_delivery = $order->shipping_amount &&
                ($order->shipping_owing_amount === $order->shipping_amount);

            return $order;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function cancelByPartner(array $filters): bool
    {
        try {
            $order = $this->orderRepository->find($filters['order_number']);
            DB::beginTransaction();
            $this->updateOrder(OrderStatusEnum::CANCELED->value, $order);
            $this->orderRepository->createChangeOrderStatusHistory($order, OrderStatusEnum::CANCELED->value);
            DB::commit();

            return true;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    private function updateOrder(int $status, object $order, ?int $deliveryId = null): void
    {
        $order->update([
            'status' => $status,
            'delivery_id' => $deliveryId,
        ]);
    }

    public function changeOrderStatus(array $filters): bool
    {
        try {
            $order = $this->orderRepository->find($filters['order_number']);
            $oldStatus = $order->status;
            $newStatus = $filters['status'];
            $deliveryId = $filters['delivery_id'] ?? null;

            DB::beginTransaction();
            $this->updateOrder($newStatus, $order, $deliveryId);
            $this->orderRepository->createChangeOrderStatusHistory($order, $newStatus);

            if  ($newStatus === OrderStatusEnum::RETURN->value){
                $order->update(['delivery_id' => null]);
            }

            if ((int) $newStatus === OrderStatusEnum::DELIVERED->value) {
                $userIdTo = $this->userRepository->firstWhere([
                    'ssid' => config('transactionInfo.user_ssid'),
                ])->id;
                if ($order->order_owing_amount) {
                    $this->createTransactionForFinalStatus(
                        $order->id,
                        OrderPaymentForType::ORDER->value,
                        $order->order_owing_amount,
                        config('transactionInfo.description_for_order_on_delivery'),
                        PaymentMethodEnum::CASH->value,
                        TransactionCurrencyTypeEnum::EXTERNAL->value,
                        $userIdTo,
                        $order->user_id,
                    );
                }
                if ($order->shipping_owing_amount) {
                    $this->createTransactionForFinalStatus(
                        $order->id,
                        OrderPaymentForType::SHIPPING->value,
                        $order->shipping_owing_amount,
                        config('transactionInfo.description_for_shipping_on_delivery'),
                        PaymentMethodEnum::CASH->value,
                        TransactionCurrencyTypeEnum::EXTERNAL->value,
                        $userIdTo,
                        $order->user_id,
                    );
                }
            }
            $this->accountActivityService->createChangeOrderStatusActivity(
                AccountActivityTrackingTypeEnum::CHANGED_ORDER_STATUS->value,
                $order->id,
                $order->user_id,
                $newStatus,
                $oldStatus,
            );

            $this->notificationService->createNotification($order->user, NotificationTypeEnum::CHANGED_ORDER_STATUS->value);
            DB::commit();

            return true;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    private function createTransactionForFinalStatus(
        int $orderId,
        int $orderPaymentForType,
        float $paidForOrder,
        string $description,
        int $paymentMethod,
        int $currencyType,
        int $userIdFrom,
        int $userIdTo,
    ): void {
        $data = [];
        $data['order_id'] = $orderId;
        $data['user_id_from'] = $userIdFrom;
        $data['user_id_to'] = $userIdTo;
        $data['amount'] = $paidForOrder;
        $data['type'] = $paymentMethod;
        $data['currency_type'] = $currencyType;
        $data['order_payment_for_type'] = $orderPaymentForType;
        $data['description'] = $description;

        $this->transactionRepository->create($data);
    }

    public function updateParentChildrenCount(object $user, float $userPoint, $isPositive = true): void
    {
        $oldPoint = (int) $user->point;
        $newPoint = $userPoint;
        $successPoint = config('ecoway-conf.success_point');
        $changeable = $oldPoint > $successPoint && $newPoint < $successPoint;

        if ($isPositive) {
            $changeable = $oldPoint < $successPoint && $newPoint > $successPoint;
        }

        if ($changeable) {
            $parentIds = $this->userRepository->getParentIds($user->id);
            $parentIds = collect($parentIds)->pluck('id')->toArray();
            $count = DB::raw('active_follower_count - '. 1);
            if ($isPositive) {
                $count = DB::raw('active_follower_count + '. 1);
            }

            $this->userQualificationRepository->updateWhereIn('user_id', $parentIds, [
                'active_follower_count' => $count,
            ]);
        }
    }

    public function getOrderListForCombine(array $filters): object|false
    {
        try {
            $authUser = auth()->user();
            $branchId = null;

            if ($authUser->hasRole(RoleEnum::BRANCH_ACCOUNT->label())) {
                $branchId = $authUser->id;
            }

            return $this->orderRepository->getOrderListForCombine($filters['order_number'], $branchId);
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function payForDeliveryByAdmin(array $filters): int
    {
        try {
            $payerUserId = auth()->id();
            $orderId = $filters['order_id'];
            $order = $this->orderRepository->find($orderId);
            $payerUserWallet = $this->walletRepository->firstWhere([
                'user_id' => $payerUserId,
                'type' => WalletTypeEnum::GENERAL->value,
            ]);

            if (
                ! $order->shipping_amount ||
                ($order->shipping_owing_amount !== $order->shipping_amount) ||
                $payerUserWallet->amount < $order->shipping_amount
            ) {
                return ResponseAlias::HTTP_CONFLICT;
            }

            DB::beginTransaction();
            if ($order->combined_order_id) {
                $combinedOrder = $this->combinedOrderRepository->find($order->combined_order_id);
                $combinedOrder->update([
                    'is_paid_for_delivery' => true,
                ]);
                foreach ($combinedOrder->orders as $order) {
                    $this->orderRepository->updateWhere(['id' => $order->id], [
                        'is_paid_for_delivery' => true,
                    ]);

                    $this->accountActivityService->createPayForDeliveryOrderActivity(
                        AccountActivityTrackingTypeEnum::PAYED_FOR_DELIVERY->value,
                        $order->id,
                        $order->combined_order_id
                    );

                    $this->notificationService->createNotification($order->user, NotificationTypeEnum::PAY_FOR_DELIVERY->value);
                }
            } else {
                $this->orderRepository->updateWhere(['id' => $order->id], [
                    'is_paid_for_delivery' => true,
                ]);

                $this->accountActivityService->createBasicOrderActivity(
                    AccountActivityTrackingTypeEnum::PAYED_FOR_DELIVERY_FOR_SINGLE->value,
                    $order->id
                );

                $this->notificationService->createNotification($order->user, NotificationTypeEnum::PAY_FOR_DELIVERY->value);
            }
            DB::commit();

            return ResponseAlias::HTTP_OK;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return ResponseAlias::HTTP_BAD_REQUEST;
    }

    private function createTransactionForDeleteProduct(
        int $orderId,
        int $userIdTo,
        int $walletIdTo,
        int $userIdFrom,
        int $walletIdFrom,
        int $walletType,
        int $amount,
        int $type,
        int $currencyType,
        int $orderPaymentForType,
        string $description
    ): void {
        $this->transactionRepository->create([
            'order_id' => $orderId,
            'user_id_to' => $userIdTo,
            'wallet_id_to' => $walletIdTo,
            'user_id_from' => $userIdFrom,
            'wallet_id_from' => $walletIdFrom,
            'wallet_type' => $walletType,
            'amount' => $amount,
            'type' => $type,
            'currency_type' => $currencyType,
            'order_payment_for_type' => $orderPaymentForType,
            'description' => $description,
        ]);
    }

    private function deleteProductColorFromOrder(object $order, array $deletedProductIds): void
    {
        DB::transaction(function () use ($order, $deletedProductIds) {
            $admin = $this->userRepository->firstWhere(['ssid' => config('transactionInfo.user_ssid')]);
            $userWallet = $this->walletRepository->firstWhere(['user_id' => $order->user_id, 'type' => $order->order_payment_currency_type]);
            $adminWallet = $this->walletRepository->firstWhere(['user_id' => $admin->id, 'type' => $order->order_payment_currency_type]);

            $isGftCurrency = $order->order_payment_currency_type === TransactionCurrencyTypeEnum::GFT->value;

            foreach ($deletedProductIds as $deletedProductId) {
                $productLog = $this->orderProductColorLogRepository->firstWhere([
                    'order_id' => $order->id,
                    'product_color_id' => $deletedProductId,
                ]);
                $amount = $productLog->quantity * $productLog->price_cu;
                $amount_gft = $productLog->quantity * $productLog->price_gft;
                $point = $productLog->point;
                $order->update([
                    'order_amount_gft' => DB::raw('order_amount_gft -'.$amount_gft),
                    'order_amount' => DB::raw('order_amount -'.$amount),
                ]);

                if ($order->order_owing_amount > 0) {
                    $remainingAmount = max(0, $amount - $order->order_owing_amount);
                    $order->update(['order_owing_amount' => max(0, $order->order_owing_amount - $amount)]);
                    $amount = $remainingAmount;
                }

                if ($amount > 0 || $amount_gft > 0) {
                    $adminWallet->decrement('amount', $amount);
                    $userWallet->increment('amount', $amount);

                    $this->createTransactionForDeleteProduct(
                        $order->id,
                        $order->user_id,
                        $userWallet->id,
                        $admin->id,
                        $adminWallet->id,
                        $order->order_payment_currency_type,
                        $amount,
                        PaymentMethodEnum::E_WALLET->value,
                        $order->order_payment_currency_type,
                        OrderPaymentForType::ORDER->value,
                        config('transactionInfo.description_for_delete_product_from_order')
                    );
                }

                $order->decrement('point', $point);

                if (! $isGftCurrency) {
                    $this->userRepository->updateWhere(['id' => $order->user_id], ['point' => DB::raw('point - '.$point)]);
                }
                $this->stockRepository->updateWhere(
                    ['id' => $deletedProductId, 'type' => StockTypeEnum::STORE->value],
                    ['count' => DB::raw('count + '.$productLog->quantity)]
                );
                $this->userProductColorAvailabilityRepository->updateWhere(
                    ['user_id' => $order->user_id, 'product_color_id' => $deletedProductId],
                    ['quantity' => DB::raw('quantity + '.$productLog->quantity)]
                );

                $productColor = $this->productColorRepository->getById($deletedProductId);

                $this->accountActivityService->createActivityForUpdateOrderProduct(
                    $order->id,
                    $order->user_id,
                    $productColor->code,
                    AccountActivityTrackingTypeEnum::DELETE_PRODUCT_FROM_ORDER->value,
                );
            }

            $this->orderProductColorLogRepository->deleteProductColors($deletedProductIds, $order->id);
        });
    }

    private function updateProductsFromOrder(object $order, array $updatedProducts): void
    {
        $userWallet = $this->walletRepository->firstWhere([
            'user_id' => $order->user_id,
            'type' => $order->order_payment_currency_type,
        ]);
        $admin = $this->userRepository->firstWhere(['ssid' => config('transactionInfo.user_ssid')]);
        $adminWallet = $this->walletRepository->firstWhere([
            'user_id' => $admin->id,
            'type' => $order->order_payment_currency_type,
        ]);
        $isGftCurrency = $order->order_payment_currency_type === TransactionCurrencyTypeEnum::GFT->value;

        foreach ($updatedProducts as $updatedProduct) {
            $productLog = $this->orderProductColorLogRepository->firstWhere([
                'order_id' => $order->id,
                'product_color_id' => $updatedProduct['id'],
            ]);

            $quantityDifference = abs($productLog->quantity - $updatedProduct['quantity']);
            $amountDifference = $productLog->price_cu * $quantityDifference;
            $amountDifferenceGft = $productLog->price_gft * $quantityDifference;
            $pointDifference = ($productLog->point / $productLog->quantity) * $quantityDifference;
            $oldQuantity = $productLog->quantity;

            // Determine update actions based on quantity change direction
            if ($productLog->quantity > $updatedProduct['quantity']) {
                $this->processProductReduction(
                    $order, $userWallet, $adminWallet, $productLog, $updatedProduct, $quantityDifference, $amountDifference, $amountDifferenceGft, $pointDifference, $isGftCurrency
                );
            } else {
                $this->processProductIncrease(
                    $order, $userWallet, $adminWallet, $productLog, $updatedProduct, $quantityDifference, $amountDifference, $amountDifferenceGft, $pointDifference, $isGftCurrency
                );
            }
            $this->accountActivityService->createActivityForUpdateOrderProduct(
                $order->id,
                $order->user_id,
                $productLog->productColor->code,
                AccountActivityTrackingTypeEnum::UPDATE_PRODUCT_COUNT_IN_ORDER->value,
                $updatedProduct['quantity'],
                $oldQuantity,
            );
        }
    }

    private function processProductReduction(
        object $order, object $userWallet, object $adminWallet, object $productLog, array $updatedProduct, int $quantityDifference,
        float $amountDifference, float $amountDifferenceGft, float $pointDifference, bool $isGftCurrency
    ): void {
        $userAmountDifference = $amountDifference;

        if ($order->order_owing_amount) {
            if ($order->order_owing_amount >= $amountDifference) {
                $order->decrement('order_owing_amount', $amountDifference);
                $userAmountDifference = 0;
            } else {
                $userAmountDifference = $amountDifference - $order->order_owing_amount;
                $order->update(['order_owing_amount' => 0]);
            }
        }

        $orderAmount = $isGftCurrency ? $amountDifferenceGft : $userAmountDifference;
        $adminWallet->decrement('amount', $orderAmount);
        $userWallet->increment('amount', $orderAmount);

        $this->createTransactionForDeleteProduct($order->id, $order->user_id, $userWallet->id, $adminWallet->user_id, $adminWallet->id,
            $order->order_payment_currency_type, $orderAmount, PaymentMethodEnum::E_WALLET->value,
            $order->order_payment_currency_type, OrderPaymentForType::ORDER->value,
            config('transactionInfo.description_for_change_product_quantity_from_order')
        );

        $productLog->decrement('quantity', $quantityDifference);
        $productLog->decrement('point', $pointDifference);
        $this->updateStockAndUserPoints($order, $updatedProduct['id'], $quantityDifference, $pointDifference, $isGftCurrency, 'add');
        $this->updateOrderAmounts($order, -$amountDifference, -$amountDifferenceGft, -$pointDifference);
    }

    private function processProductIncrease(
        object $order,
        object $userWallet,
        object $adminWallet,
        object $productLog,
        array $updatedProduct,
        int $quantityDifference,
        float $amountDifference,
        float $amountDifferenceGft,
        float $pointDifference,
        bool $isGftCurrency
    ): void {
        $chargeAmount = $isGftCurrency ? $amountDifferenceGft : $amountDifference;

        // Case 1: Insufficient GFT balance — skip everything
        if ($isGftCurrency && $userWallet->amount < $amountDifferenceGft) {
            return;
        }

        // Case 2: Fully unpaid order — increment owing amount and skip wallet deduction
        if((float) $order->order_owing_amount === (float) $order->order_amount) {
            $order->increment('order_owing_amount', $chargeAmount);
        }
        // Case 3: Partial payment with non-GFT currency
        elseif (! $isGftCurrency && $userWallet->amount < $chargeAmount) {
            $this->handlePartialPayment($order, $userWallet, $adminWallet, $chargeAmount);
        }
        // Case 4: Full payment
        else {
            $this->transferWalletFunds($order, $userWallet, $adminWallet, $chargeAmount);
        }

        $productLog->increment('quantity', $quantityDifference);
        $productLog->increment('point', $pointDifference);

        $this->updateStockAndUserPoints($order, $updatedProduct['id'], $quantityDifference, $pointDifference, $isGftCurrency, 'subtract');
        $this->updateOrderAmounts($order, $amountDifference, $amountDifferenceGft, $pointDifference);
    }

    private function handlePartialPayment(object $order, object $userWallet, object $adminWallet, float $requiredAmount): void
    {
        $availableAmount = $userWallet->amount;
        $remainingOwing = $requiredAmount - $availableAmount;

        $adminWallet->increment('amount', $availableAmount);
        $userWallet->decrement('amount', $availableAmount);

        $this->createTransactionForDeleteProduct(
            $order->id, $adminWallet->user_id, $adminWallet->id,
            $order->user_id, $userWallet->id,
            $order->order_payment_currency_type, $availableAmount,
            PaymentMethodEnum::E_WALLET->value, $order->order_payment_currency_type,
            OrderPaymentForType::ORDER->value,
            config('transactionInfo.description_for_change_product_quantity_from_order')
        );

        $order->increment('order_owing_amount', $remainingOwing);
    }

    private function transferWalletFunds(object $order, object $userWallet, object $adminWallet, float $amount): void
    {
        $adminWallet->increment('amount', $amount);
        $userWallet->decrement('amount', $amount);

        $this->createTransactionForDeleteProduct(
            $order->id, $adminWallet->user_id, $adminWallet->id,
            $order->user_id, $userWallet->id,
            $order->order_payment_currency_type, $amount,
            PaymentMethodEnum::E_WALLET->value, $order->order_payment_currency_type,
            OrderPaymentForType::ORDER->value,
            config('transactionInfo.description_for_change_product_quantity_from_order')
        );
    }


    private function updateStockAndUserPoints(object $order, int $productColorId, int $quantityDifference, float $pointDifference, bool $isGftCurrency, string $action): void
    {
        $stockAdjustment = $action === 'add' ? '+' : '-';
        $pointAdjustment = $action === 'add' ? '-' : '+';

        $this->stockRepository->updateWhere(
            ['product_color_id' => $productColorId, 'type' => StockTypeEnum::STORE->value],
            ['count' => DB::raw('count '.$stockAdjustment.' '.$quantityDifference)]
        );

        if (! $isGftCurrency) {
            $this->userRepository->updateWhere(['id' => $order->user_id], [
                'point' => DB::raw('point '.$pointAdjustment.' '.$pointDifference),
            ]);
        }

        $availabilityUpdateColumn = $isGftCurrency ? 'gft_quantity' : 'quantity';
        $this->userProductColorAvailabilityRepository->updateWhere(
            ['user_id' => $order->user_id, 'product_color_id' => $productColorId],
            [$availabilityUpdateColumn => DB::raw($availabilityUpdateColumn.' '.$stockAdjustment.' '.$quantityDifference)]
        );
    }

    private function updateOrderAmounts(object $order, float $amountDifference, float $amountDifferenceGft, float $pointDifference): void
    {
        $order->update([
            'order_amount' => DB::raw('order_amount + '.$amountDifference),
            'order_amount_gft' => DB::raw('order_amount_gft + '.$amountDifferenceGft),
            'point' => DB::raw('point + '.$pointDifference),
        ]);
    }

    public function changeOrderStatusForAdmin(array $filters): int
    {
        try {
            if ($filters['is_select_all']) {
                $formatedFilters = ($this->getOrderListForAdminRequestFormatter)($filters);
                if (auth()->user()?->hasRole(RoleEnum::BRANCH_ACCOUNT->label())) {
                    $formatedFilters->warehouseId = auth()->id();
                }
                $orderIds = $this->orderRepository->getSelectedOrders($formatedFilters);
                if (isset($filters['order_without_ids'])) {
                    $orderIds = array_diff($orderIds, $filters['order_without_ids']);
                }
            } else {
                $orderIds = $filters['order_ids'];
            }

            $notValidOrders = $this->checkOrderStatusValidation($filters['changeable_status'], $orderIds);

            if (count($notValidOrders)) {
                return ResponseAlias::HTTP_CONFLICT;
            }

            $status = $filters['changeable_status'];
            $deliveryId = $filters['delivery_id'] ?? null;

            $combinedOrderIds = $this->orderRepository->filterCombinedOrdersForChangeStatus($orderIds);
            $singleOrders = $this->orderRepository->filterSingleOrdersForChangeStatus($orderIds);

            DB::beginTransaction();

            $this->updateCombinedOrderStatuses($combinedOrderIds, $status, $deliveryId);

            $this->changeSingleOrderStatus($singleOrders, $status, $deliveryId);

            DB::commit();

            return ResponseAlias::HTTP_OK;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return ResponseAlias::HTTP_BAD_REQUEST;
    }

    private function checkOrderStatusValidation(int $status, array $orderIds): array
    {
        $invalidOrders = [];
        $user = auth()->user();
        $allowedRoles = array_map(fn ($enum) => $enum->label(), ChangeOrderStatusAccessRoleEnum::cases());
        $changeableStatuses = array_map(fn ($enum) => $enum->value, ChangeableStatusEnum::cases());
        $orders = $this->orderRepository->getWhereIn('id', $orderIds);

        foreach ($orders as $order) {
            if (
                ! $order ||
                $status === $order->status ||
                ! $user->hasRole($allowedRoles) ||
                ! in_array($order->status, $changeableStatuses) ||
                $status === OrderStatusEnum::CONFIRMED->value
            ) {
                $invalidOrders[] = $order->id;
            }
        }

        return $invalidOrders;
    }

    public function getOrdersByNumber(array $filters): object|false
    {
        try {
            $authUser = auth()->user();

            return $this->getOrdersByNumberFor($authUser, $filters);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getOrdersByNumberFor(object $authUser, array $filters): object|false
    {
        if ($authUser->hasRole(RoleEnum::BRANCH_ACCOUNT->label())) {
            return $this->getOrdersByNumberByBranch($filters);
        }

        return $this->getOrdersByNumberForAdmin($filters);
    }

    public function getOrdersByNumberForAdmin(array $filter): object|false
    {

        return $this->orderRepository->getOrdersByNumber($filter['order_number']);

    }

    public function getOrdersByNumberByBranch(array $filter): object|false
    {
        try {
            $branchId = auth()->id();

            return $this->orderRepository->getOrdersByNumber($filter['order_number'], $branchId);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function updateProductColorQuantitiesAfterCancelOrder(object $order): void
    {
        $orderProductColorLogs = $this->orderProductColorLogRepository->getWhereIn('order_id', [$order->id]);
        $stockType = $order->warehouse_id ? StockTypeEnum::BRANCH->value : StockTypeEnum::STORE->value;
        $branchStockType = $order->warehouse_id ? $order->branch_stock_type : null;
        $branchId = $order->warehouse_id ?: null;

        foreach ($orderProductColorLogs as $orderProductColorLog) {
            $this->stockRepository->updateWhere(
                [
                    'product_color_id' => $orderProductColorLog->product_color_id,
                    'type' => $stockType,
                    'branch_stock_type' => $branchStockType,
                    'user_id' => $branchId,
                ],
                [
                    'count' => DB::raw('count + '.$orderProductColorLog->quantity),
                ]
            );
        }
    }

    public function createInvoiceForOrder(object $order, object $user): void
    {
        $type = (int) $order->recipient === OrderRecipientEnum::PARTNER->value
            ? InvoiceTypeEnum::PARTNER->value
            : InvoiceTypeEnum::CLIENT->value;

        $invoiceChecks = [
            InvoiceTypeEnum::RAMADAN->value,
            InvoiceTypeEnum::MOTHERS_DAY->value,
            InvoiceTypeEnum::EID_AL_ADHA->value,
        ];

        foreach ($invoiceChecks as $invoiceType) {
            $isActive = $this->invoiceTypeRepository->firstWhere([
                'type' => $invoiceType,
                'is_active' => true,
            ]);

            if ($isActive) {
                $type = $invoiceType;
                break;
            }
        }

        if (isset($user->settings->birthdate)) {
            $birthdate = Carbon::parse($user->settings->birthdate);

            if ($birthdate->isBirthday()) {
                $type = InvoiceTypeEnum::BIRTHDAY->value;
            }
        }

        $order->invoice()->create([
            'user_id' => $user->id,
            'type' => $type,
        ]);
    }

    private function updateUserProductColorAvailability(int $userId, int $orderCurrencyPaymentType, object $productColor, int $quantity): void
    {
        $productColorId = $productColor->id;
        $userProductColorAvailability = $this->userProductColorAvailabilityRepository->firstWhere([
            'user_id' => $userId,
            'product_color_id' => $productColorId,
        ]);

        $quantityField = $orderCurrencyPaymentType === TransactionCurrencyTypeEnum::GFT->value ? 'gft_quantity' : 'quantity';
        $quantityValue = DB::raw("$quantityField - $quantity");

        if (isset($userProductColorAvailability)) {
            $userProductColorAvailability->update([$quantityField => $quantityValue]);
        } else {
            $data = [
                'user_id' => $userId,
                'product_color_id' => $productColorId,
                'quantity' => $productColor->available_quantity,
                'gft_quantity' => $productColor->available_gft,
            ];

            $data[$quantityField] = $data[$quantityField] - $quantity;
            $this->userProductColorAvailabilityRepository->create($data);
        }
    }

    public function updateUserProductColorAvailabilityAfterCancelOrder(object $order): void
    {
        $quantityField = $order->order_payment_currency_type === TransactionCurrencyTypeEnum::GFT->value ? 'gft_quantity' : 'quantity';
        foreach ($order->orderLogs as $orderLog) {
            $userProductColorAvailability = $this->userProductColorAvailabilityRepository->firstWhere([
                'user_id' => $order->user_id,
                'product_color_id' => $orderLog->product_color_id,
            ]);

            if (! isset($userProductColorAvailability)) {
                continue;
            }

            $quantityValue = DB::raw("$quantityField + $orderLog->quantity");
            $userProductColorAvailability->update([$quantityField => $quantityValue]);
        }
    }

    public function getOrdersForCombine(array $filters): object|false
    {
        try {
            $authUser = auth()->user();

            return $this->getOrdersForCombineFor($authUser, $filters);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getOrdersForCombineFor(object $authUser, array $filters): object|false
    {
        $isBranch = $authUser->hasRole(RoleEnum::BRANCH_ACCOUNT->label());

        return $this->getOrdersForCombineRoles($filters, $isBranch ? $authUser->id : null);
    }

    private function getOrdersForCombineRoles(array $filters, ?int $branchId = null): object|false
    {
        try {
            if ($filters['is_choose_all']) {
                $formatedFilters = ($this->getOrderListForAdminRequestFormatter)($filters);

                if ($branchId) {
                    $formatedFilters->warehouseId = $branchId;
                }

                $orderIds = $this->orderRepository->getSelectedOrders($formatedFilters);

                if (isset($filters['order_without_ids'])) {
                    $orderIds = array_values(array_diff($orderIds, $filters['order_without_ids']));
                }
            } else {
                $orderIds = $filters['order_ids'];
            }

            $orders = $this->orderRepository->getWhereIn('id', $orderIds);

            foreach ($orders as $order) {
                if (
                    $order->combined_order_id ||
                    ! CombineOrderValidStatusesEnum::tryFrom($order->status) ||
                    $order->shipping_amount !== $order->shipping_owing_amount ||
                    $order->is_paid_for_delivery
                ) {
                    return false;
                }
            }

            return $orders;
        } catch (Exception $e) {
            Log::error('error', ['message' => $e->getMessage()]);

            return false;
        }
    }

    public function checkUserFirstActivationHistory(object $user, object $order, $userOldPoint): void
    {
        $firstActivationHistory = $user->firstActivationHistory;
        $activationPoint = config('ecoway-conf.success_point');

        if (! $firstActivationHistory) {
            if ($user->point >= $activationPoint) {
                $user->firstActivationHistory()->create([
                    'order_id' => $order->id,
                ]);
            }
        } elseif (
            $firstActivationHistory->order_id === $order->id &&
            $userOldPoint >= $activationPoint &&
            $user->point < $activationPoint
        ) {
            $firstActivationHistory->delete();
        }
    }

    public function getOrdersForDeliveryAccount(array $filters): false|LengthAwarePaginator
    {
        try {
            $deliveryId = auth()->id();
            $formatedFilters = ($this->getOrdersForDeliveryAccountRequestFormatter)($filters);

            $multipleOrderNumbers = $this->getMultipleOrderNumberList($formatedFilters->getMultipleOrderNumber());
            $orders = $this->orderRepository->getOrdersForDeliveryAccount($formatedFilters, $deliveryId, $multipleOrderNumbers);
            foreach ($orders as $order) {
                $order->currency = $this->getOrderCurrency($order);
            }

            return $orders;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getCombinedOrdersForDeliveryAccount(array $filters): object|false
    {
        try {
            $deliveryId = auth()->id();
            $formatedFilters = ($this->getCombinedOrdersForDeliveryAccountRequestFormatter)($filters);
            $multipleOrderNumbers = $this->getMultipleOrderNumberList($formatedFilters->getMultipleOrderNumber());
            $combinedOrders = $this->combinedOrderRepository->getCombinedOrdersForDeliveryAccount($formatedFilters, $deliveryId, $multipleOrderNumbers);
            foreach ($combinedOrders as $combinedOrder) {
                $combinedOrder->currency = $this->getOrderCurrency($combinedOrder->mainOrder);
            }

            return $combinedOrders;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function exportDeliveryAccountOrders(array $filters): bool
    {
        try {
            $formattedFilters = ($this->getOrdersForDeliveryAccountRequestFormatter)($filters);
            $multipleOrderNumbers = $this->getMultipleOrderNumberList($formattedFilters->getMultipleOrderNumber());
            $user = auth()->user();
            dispatch(new ExportDeliveryAccountOrderJob($formattedFilters, $user, $multipleOrderNumbers))->onQueue('export');

            return true;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function exportDeliveryAccountCombinedOrders(array $filters): bool
    {
        try {
            $formattedFilters = ($this->getCombinedOrdersForDeliveryAccountRequestFormatter)($filters);
            $multipleOrderNumbers = $this->getMultipleOrderNumberList($formattedFilters->getMultipleOrderNumber());

            $user = auth()->user();
            dispatch(new ExportDeliveryAccountDeliveryOrderJob($formattedFilters, $user, $multipleOrderNumbers))->onQueue('export');

            return true;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getDeliveryOrders(array $filters): false|LengthAwarePaginator
    {
        try {
            $formatedFilters = ($this->getOrdersForDeliveryAccountRequestFormatter)($filters);

            $orders = $this->orderRepository->getDeliveryOrders($formatedFilters);

            foreach ($orders as $order) {
                $order->currency = $this->getOrderCurrency($order);
            }

            return $orders;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function createBranchOrder(array $validatedData)
    {
        try {
            DB::beginTransaction();
            $branch = auth()->user();
            $user = $this->userRepository->find($validatedData['user_id']);
            $admin = $this->userRepository->firstWhere(['ssid' => config('transactionInfo.user_ssid')]);

            if (
                $branch->settings->is_closed_for_bonus_calculation ||
                ! $branch->settings->is_available_store_page ||
                $user->settings->is_closed_for_bonus_calculation
            ) {
                return false;
            }

            $currencyType = (int)$validatedData['currency_type'];
            $activePromotion = $this->promotionRepository->whereExists(['is_active' => true]);
            $orderAmounts = $this->getBranchOrderAmount($validatedData['product_colors'], $activePromotion, $user);

            $order = $this->orderRepository->create([
                'user_id' => $user->id,
                'warehouse_id' => $branch->id,
                'order_payment_currency_type' => $currencyType,
                'order_payment_method' => PaymentMethodEnum::E_WALLET->value,
                'order_amount' => $orderAmounts['discountedAmount'],
                'order_amount_gft' => $orderAmounts['originalAmount']['amount_gft'],
                'original_amount' => $orderAmounts['originalAmount']['amount_cu'],
                'order_owing_amount' => 0,
                'shipping_payment_method' => PaymentMethodEnum::CASH->value,
                'shipping_amount' => $validatedData['shipping_fee'] ?? 0,
                'shipping_owing_amount' => $validatedData['shipping_fee'] ?? 0,
                'shipping_payment_currency_type' => TransactionCurrencyTypeEnum::valueFromLabel(strtoupper('CU')) ?? 0,
                'notify_me' => $validatedData['notify_me'] ?? false,
                'point' => $currencyType === TransactionCurrencyTypeEnum::CU->value
                    ? $this->getBranchOrderPoint($validatedData['product_colors'], $user)
                    : 0,
                'original_point' => $currencyType === TransactionCurrencyTypeEnum::CU->value
                    ? $this->getBranchOrderPoint($validatedData['product_colors'])
                    : 0,
                'recipient' => $validatedData['recipient_type'],
                'branch_stock_type' => $validatedData['branch_stock_type'] ?? null,
            ]);

            if ($currencyType === TransactionCurrencyTypeEnum::CU->value) {
                if (! $this->handleCurrencyTypeCU($branch->id, $admin, $user, $order, $orderAmounts, $currencyType)) {
                    return false;
                }
            }

            if ($currencyType === TransactionCurrencyTypeEnum::GFT->value) {
                if (! $this->handleCurrencyTypeGFT($user, $admin, $order, $orderAmounts, $validatedData)) {
                    return false;
                }
            }

            $this->createBranchOrderSetting($validatedData, $order->id, $user);
            $this->createBranchOrderProductColorLog($order, $user, $validatedData['product_colors']);
            $this->orderRepository->createChangeOrderStatusHistory($order, OrderStatusEnum::CONFIRMED->value);
            $this->createInvoiceForOrder($order, $user);
            $this->updateProductsAfterBranchOrder($validatedData['product_colors'], $branch->id, $validatedData['branch_stock_type']);

            DB::commit();
            return $order;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Branch Order Error', ['message' => $e->getMessage()]);
        }

        return false;
    }

    private function handleCurrencyTypeCU($branchId, $admin, $user, $order, $orderAmounts, $currencyType): bool
    {
        $branchWallet = $this->walletRepository->firstWhere([
            'user_id' => $branchId,
            'type' => $currencyType,
        ]);

        if ($branchWallet->amount < $orderAmounts['discountedAmount']) {
            return false;
        }

        $branchWallet->decrement('amount',$orderAmounts['discountedAmount']);

        $adminWallet = $this->walletRepository->firstWhere([
            'user_id' => $admin->id,
            'type' => $currencyType,
        ]);

        $adminWallet->increment('amount', $orderAmounts['discountedAmount']);

        $userOldPoint = $user->point;
        $userPoint = $userOldPoint + $order->point;

        $this->updateParentChildrenCount($user, $userPoint);
        $this->updateUserPoint($user, $userPoint);
        $this->checkUserFirstActivationHistory($user, $order, $userOldPoint);

        $this->createTransaction(
            $order->id,
            OrderPaymentForType::ORDER->value,
            $orderAmounts['discountedAmount'],
            config('transactionInfo.description_for_order_by_branch'),
            PaymentMethodEnum::E_WALLET->value,
            $currencyType,
            $branchId,
            $admin->id
        );
        $this->notificationService->createNotification($branchWallet->user, NotificationTypeEnum::WRITE_OFF_CU_GFT_FOR_ORDER_PAYMENT->value);

        return true;
    }

    private function handleCurrencyTypeGFT($user, $admin, $order, $orderAmounts, $validatedData): bool
    {
        $userWallet = $this->walletRepository->firstWhere([
            'user_id' => $user->id,
            'type' => $validatedData['currency_type'],
        ]);

        if ((int) $userWallet->pin_code !== (int) $validatedData['pin_code'] || $userWallet->amount < $orderAmounts['original_amount']['amount_gft']) {
            return false;
        }

        $userWallet->decrement('amount', $orderAmounts['original_amount']['amount_gft']);

        $adminWallet = $this->walletRepository->firstWhere([
            'user_id' => $admin->id,
            'type' => $validatedData['currency_type'],
        ]);

        $adminWallet->increment('amount', $orderAmounts['original_amount']['amount_gft']);

        $this->createTransaction(
            $order->id,
            OrderPaymentForType::ORDER->value,
            $orderAmounts['original_amount']['amount_gft'],
            config('transactionInfo.description_for_order_by_branch'),
            PaymentMethodEnum::E_WALLET->value,
            $validatedData['currency_type'],
            $user->id,
            $admin->id
        );
        $this->notificationService->createNotification($user, NotificationTypeEnum::WRITE_OFF_CU_GFT_FOR_ORDER_PAYMENT->value);

        return true;
    }

    public function changeOrderStatusForDelivery(array $filters): bool|int
    {
        try {
            $deliveryId = auth()->id();

            if ($filters['is_select_all']) {
                $formatedFilters = ($this->getOrdersForDeliveryAccountRequestFormatter)($filters);
                $orderIds = $this->orderRepository->getDeliveryOrdersForChangeStatus($formatedFilters, $deliveryId);
                if (isset($filters['order_without_ids'])) {
                    $orderIds = array_diff($orderIds, $filters['order_without_ids']);
                }
            } else {
                $orderIds = $filters['order_ids'];
            }

            $notValidOrders = $this->checkOrderStatusValidation($filters['status'], $orderIds);

            if (count($notValidOrders)) {
                return ResponseAlias::HTTP_CONFLICT;
            }

            $status = $filters['status'];

            DB::beginTransaction();

            foreach ($orderIds as $orderId) {
                $this->changeOrderStatus([
                    'order_number' => $orderId,
                    'status' => $status,
                    'delivery_id' => $deliveryId,
                ]);
            }

            DB::commit();

            return true;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    private function createBranchOrderSetting(array $validatedData, int $orderId, object $user): void
    {
        $this->orderSettingRepository->create([
            'order_id' => $orderId,
            'local_country_id' => $validatedData['local_country_id'] ?? $user->settings->local_country_id,
            'local_country_region_id' => $validatedData['local_country_region_id'] ?? $user->settings->local_country_region_id,
            'name' => $validatedData['recipient_name'] ?? $user->name,
            'phone_number' => $validatedData['recipient_phone_number'] ?? $user->phone_number,
            'phone_number2' => $validatedData['recipient_phone_number2'] ?? null,
            'street_name' => $validatedData['recipient_address'] ?? $user->settings->address,
            'description' => $validatedData['description'] ?? null,
        ]);
    }

    private function createBranchOrderProductColorLog(object $order, object $user, array $productColors): void
    {
        $orderId = $order->id;
        $orderCurrencyPaymentType = $order->order_payment_currency_type;

        foreach ($productColors as $item) {
            $productColor = $this->productColorRepository->find($item['id']);
            $activePromotion = $this->promotionRepository->whereExists(['is_active' => true]);
            $promotionProductInfo = $this->canUsePromotionForProduct($productColor->id, $activePromotion, $user);
            if (!empty($promotionProductInfo)) {
                $data['price_cu'] = $promotionProductInfo['discounted_price'];
                $data['point'] = $promotionProductInfo['discounted_point'] * $item['quantity'];
            } else {
                $data['price_cu'] = $productColor->product->price_cu;
                $data['point'] = $productColor->product->point * $item['quantity'];
            }
            $data['order_id'] = $orderId;
            $data['product_color_id'] = $productColor->id;
            $data['price_gft'] = $productColor->product->price_gft;
            $data['quantity'] = $item['quantity'];
            $data['color_code'] = $productColor->color_code;

            $this->createBranchOrderProductColorTranslationHistory($productColor, $orderId);
            $this->orderProductColorLogRepository->create($data);
            $this->updateUserProductColorAvailability($user->id, $orderCurrencyPaymentType, $productColor, $item['quantity']);
        }

    }

    private function createBranchOrderProductColorTranslationHistory(object $productColor, int $orderId): void
    {
        $data = [];
        foreach ($productColor->translations as $translation) {
            $data[$translation->language_id]['order_id'] = $orderId;
            $data[$translation->language_id]['product_color_id'] = $translation->product_color_id;
            $data[$translation->language_id]['language_id'] = $translation->language_id;
            $data[$translation->language_id]['color_name'] = $translation->color_name;
        }

        foreach ($productColor->product->translations as $parentTranslation) {
            $data[$parentTranslation->language_id]['product_name'] = $parentTranslation->name;
        }

        foreach ($data as $translations) {
            $this->productColorTranslationHistoryRepository->create($translations);
        }
    }

    private function updateProductsAfterBranchOrder(
        array $productColors,
        int $branchId,
        int $branchStockType
    ): void {
        foreach ($productColors as $item) {
            $productColor = $this->productColorRepository->find($item['id']);
            $productColorStock = $this->stockRepository->firstWhere([
                'product_color_id' => $productColor->id,
                'type' => StockTypeEnum::BRANCH->value,
                'user_id' => $branchId,
                'branch_stock_type' => $branchStockType,
            ]);
            $productColorStock->update([
                'count' => DB::raw("count - {$item['quantity']}"),
            ]);
        }
    }

    private function updateOrderAddress(object $order, string $address): void
    {
        $order->setting()->update([
            'street_name' => $address,
            'apartment' => null,
            'floor' => null,
        ]);

        $this->accountActivityService->createUpdateOrderAddressOrderActivity(
            AccountActivityTrackingTypeEnum::UPDATE_ORDER_ADDRESS->value,
            $order->id,
            $address
        );
    }

    public function exportDeliveryOrders(array $filters): bool
    {
        try {
            $user = auth()->user();
            $formatedFilters = ($this->getOrdersForDeliveryAccountRequestFormatter)($filters);

            dispatch(new ExportDeliveryOrderJob($formatedFilters, $user))->onQueue('export');

            return true;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getProductPricedCount(array $filters): false|array
    {
        try {
            $authUser = auth()->user();
            $formatedFilters = ($this->getOrderListForAdminRequestFormatter)($filters);

            if ($authUser->hasRole(RoleEnum::BRANCH_ACCOUNT->label())) {
                $formatedFilters->warehouseId = $authUser->id;
            }

            return ['totalIncludedItem' => $this->orderRepository->getProductPricedCount($formatedFilters)];
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getProductsForUpdateOrder(array $validatedData): object|false
    {
        try {
            $languageCode = $validatedData['language_code'];
            $orderId = $validatedData['order_id'];
            $productCodeOrName = $validatedData['product_code_or_name'];

            $order = $this->orderRepository->find($orderId);
            $currentProducts = $order->orderLogs->pluck('product_color_id')->toArray();
            $userId = $order->user_id;
            $branchId = $order->warehouse_id;
            $stockType = $branchId ? StockTypeEnum::BRANCH->value : StockTypeEnum::STORE->value;

            $orderAvailabilityTypeField = match ($order->order_payment_method) {
                TransactionCurrencyTypeEnum::GFT->value => 'available_gft',
                default => 'available_quantity',
            };

            return $this->productColorRepository->getProductsForUpdateOrderFromStock(
                $userId,
                $branchId,
                $productCodeOrName,
                $orderAvailabilityTypeField,
                $stockType,
                $languageCode,
                $currentProducts,
            );
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function updateCombinedOrderStatuses(array $combinedOrderIds, int $status, ?int $deliveryId): void
    {
        $combinedOrders = $this->combinedOrderRepository->getCombinedOrdersWithSingle($combinedOrderIds);
        $this->combinedOrderRepository->updateWhereIn(
            'id',
            $combinedOrderIds,
            ['status' => $status],
        );
        foreach ($combinedOrders as $combinedOrder) {
            $this->changeSingleOrderStatus(
                $combinedOrder->orders,
                $status,
                $deliveryId,
            );

            foreach ($combinedOrder->orders as $order) {
                $this->accountActivityService->createCombinedOrderActivity(
                    AccountActivityTrackingTypeEnum::CHANGE_COMBINED_ORDER_STATUS->value,
                    $order->id,
                    $combinedOrder->id,
                );
            }

            if ($status === OrderStatusEnum::CANCELED->value && $combinedOrder->is_paid_by_receiver_wallet) {
                $this->calculateIsPaidByReceiverWalletLogic($combinedOrder, WalletTypeEnum::GENERAL->value, false);
            }
        }
    }

    public function calculateIsPaidByReceiverWalletLogic(object $combinedOrder, int $walletType, bool $isPaidByReceiverWallet): void
    {
        $receiverWallet = $this->walletRepository->firstWhere([
            'user_id' => $combinedOrder->user_id,
            'type' => $walletType,
        ]);

        $adminUserId = $this->userRepository->firstWhere([
            'ssid' => config('transactionInfo.user_ssid')
        ])->id;

        $adminWallet = $this->walletRepository->firstWhere([
            'user_id' => $adminUserId,
            'type' => $walletType,
        ]);

        $amount = $combinedOrder->shipping_amount;

        if ($isPaidByReceiverWallet) {
            $receiverWallet->decrement('amount', $amount);
            $adminWallet->increment('amount', $amount);

            $this->transactionRepository->create([
                'user_id_from' => $combinedOrder->user_id,
                'user_id_to' => $adminUserId,
                'wallet_id_from' => $receiverWallet->id,
                'wallet_id_to' => $adminWallet->id,
                'amount' => $amount,
                'currency_type' => $walletType,
                'type' => TransactionTypeEnum::E_WALLET->value,
                'wallet_type' => $walletType,
                'description' => config('transactionInfo.description_for_pay_combine_order_shipping'),
            ]);
        } else {
            $adminWallet->decrement('amount', $amount);
            $receiverWallet->increment('amount', $amount);

            $this->transactionRepository->create([
                'user_id_from' => $adminUserId,
                'user_id_to' => $combinedOrder->user_id,
                'wallet_id_from' => $adminWallet->id,
                'wallet_id_to' => $receiverWallet->id,
                'amount' => $amount,
                'currency_type' => $walletType,
                'type' => TransactionTypeEnum::E_WALLET->value,
                'wallet_type' => $walletType,
                'description' => config('transactionInfo.description_for_reverse_shipping_payment'),
            ]);
        }
    }

    private function changeSingleOrderStatus(object $singleOrders, int $status, ?int $deliveryId = null): void
    {
        foreach ($singleOrders as $order) {
            $oldStatus = $order->status;
            $this->orderRepository->createChangeOrderStatusHistory($order, $status);
            $userIdTo = $this->userRepository->firstWhere([
                'ssid' => config('transactionInfo.user_ssid'),
            ])->id;

            $order->update([
                'status' => $status,
                'delivery_id' => $deliveryId,
            ]);

            if  ($status === OrderStatusEnum::RETURN->value){
                $order->update(['delivery_id' => null]);
            }

            if ($status === OrderStatusEnum::DELIVERED->value) {
                if ($order->order_owing_amount) {
                    $this->createTransactionForFinalStatus(
                        $order->id,
                        OrderPaymentForType::ORDER->value,
                        $order->order_owing_amount,
                        config('transactionInfo.description_for_order_on_delivery'),
                        PaymentMethodEnum::CASH->value,
                        TransactionCurrencyTypeEnum::EXTERNAL->value,
                        $userIdTo,
                        $order->user_id,
                    );
                }
                if ($order->shipping_owing_amount) {
                    $this->createTransactionForFinalStatus(
                        $order->id,
                        OrderPaymentForType::SHIPPING->value,
                        $order->shipping_owing_amount,
                        config('transactionInfo.description_for_shipping_on_delivery'),
                        PaymentMethodEnum::CASH->value,
                        TransactionCurrencyTypeEnum::EXTERNAL->value,
                        $userIdTo,
                        $order->user_id,
                    );
                }
            }

            $this->accountActivityService->createChangeOrderStatusActivity(
                AccountActivityTrackingTypeEnum::CHANGED_ORDER_STATUS->value,
                $order->id,
                $order->user_id,
                $status,
                $oldStatus,
            );

            $this->notificationService->createNotification($order->user, NotificationTypeEnum::CHANGED_ORDER_STATUS->value);
        }
    }

    /**
     * @throws ErrorMessageException
     */
    private function addProductInOrder(object $order, array $addedProducts): void
    {
        $user = $this->userRepository->find($order->user_id);
        $userCurrentPoint = $user->point;
        $isGft = $order->order_payment_currency_type === TransactionCurrencyTypeEnum::GFT->value;
        $isCash = (float) $order->order_owing_amount === (float) $order->order_amount;
        $priceField = $isGft ? 'price_gft' : 'price_cu';


        $totalAmount = 0;
        $totalAmountCU = 0;
        $totalAmountGFT = 0;
        $totalPoint = 0;

        foreach ($addedProducts as $addedProduct) {
            $productColorId = $addedProduct['id'];
            $quantity = $addedProduct['quantity'];

            $productColor = $this->productColorRepository->find($productColorId);

            $price = $productColor->product->{$priceField};
            $point = $productColor->product->point;

            $totalAmount += $quantity * $price;
            $totalAmountCU += $quantity * $productColor->product->price_cu;
            $totalAmountGFT += $quantity * $productColor->product->price_gft;
            $totalPoint += $quantity * $point;

            $this->updateOrderProductColorLog($productColor, $order, $quantity);
            $this->updateProductsAfterAddToOrder($order, $productColor, $quantity);
            $order->increment('point', $totalPoint);
            $order->increment('order_amount', $totalAmountCU);
            $order->increment('order_amount_gft', $totalAmountGFT);

            $this->accountActivityService->createAddProductInOrderAccountActivity(
                AccountActivityTrackingTypeEnum::ADD_PRODUCT_IN_ORDER->value,
                $order->id,
                $productColor->code,
                $quantity,
            );
        }

        if (!$isGft) {
            $userPoint = $userCurrentPoint + $totalPoint;
            $this->updateParentChildrenCount($user, $userPoint);
            $this->updateUserPoint($user, $userPoint);
            $this->checkUserFirstActivationHistory($user, $order, $userCurrentPoint);
        }

        $this->updateUserWalletAfterAddingProductInOrder($user, $order, $totalAmount, $isCash);
    }

    private function updateOrderProductColorLog(object $productColor, object $order, int $quantity): void
    {
        $orderCurrencyPaymentType = $order->order_payment_currency_type;

        // Log or update the order log entry based on product_color_id
        $order->orderLogs()->updateOrCreate(
            ['product_color_id' => $productColor->id],
            [
                'price_cu' => $productColor->product->price_cu,
                'price_gft' => $productColor->product->price_gft,
                'point' => $productColor->product->point * $quantity,
                'quantity' => $quantity,
                'color_code' => $productColor->color_code,
            ]
        );

        // Keep translation history
        $this->createProductColorTranslationHistoryForAddedProductInOrder($productColor, $order->id);

        // Update user-specific product availability
        $this->updateUserProductColorAvailability(
            $order->user_id,
            $orderCurrencyPaymentType,
            $productColor,
            $quantity,
        );
    }

    /**
     * @throws ErrorMessageException
     */
    private function updateUserWalletAfterAddingProductInOrder(object $user, object $order, float $totalAmount, bool $isCash): void
    {
        // Notify user
        $this->notificationService->createNotification(
            $user,
            NotificationTypeEnum::WRITE_OFF_CU_GFT_FOR_ORDER_PAYMENT->value
        );

        if ($isCash) {
            $order->increment('order_owing_amount', $totalAmount);

            return;
        }

        $senderUserId = ($order->warehouse_id && $order->order_payment_currency_type !== TransactionCurrencyTypeEnum::GFT->value)
            ? $order->warehouse_id
            : $order->user_id;

        $adminUser = $this->userRepository->firstWhere(['ssid' => config('transactionInfo.user_ssid')]);

        if (! $adminUser) {
            throw ErrorMessageException::invalidJson(['Admin user not found for transaction.']);
        }

        $senderWallet = $this->walletRepository->firstWhere([
            'user_id' => $senderUserId,
            'type' => $order->order_payment_currency_type,
        ]);

        $adminWallet = $this->walletRepository->firstWhere([
            'user_id' => $adminUser->id,
            'type' => $order->order_payment_currency_type,
        ]);

        if (! $senderWallet || ! $adminWallet) {
            throw ErrorMessageException::invalidJson(['User or admin wallet not found.']);
        }

        $transferAmount = min($senderWallet->amount, $totalAmount);
        $isPartial = $senderWallet->amount < $totalAmount;

        // Perform the wallet transfer
        $senderWallet->decrement('amount', $transferAmount);
        $adminWallet->increment('amount', $transferAmount);

        if ($isPartial) {
            $owingAmount = $totalAmount - $transferAmount;
            $order->increment('order_owing_amount', $owingAmount);
        }

        // Create the transaction
        $this->createTransaction(
            $order->id,
            OrderPaymentForType::ORDER->value,
            $transferAmount,
            config('transactionInfo.description_for_add_product_in_order'),
            PaymentMethodEnum::E_WALLET->value,
            $order->order_payment_currency_type,
            $senderUserId,
            $adminUser->id,
        );
    }

    private function updateProductsAfterAddToOrder(object $order, object $productColor, int $quantity): void
    {
        $branchId = $order->warehouse_id;
        $stockType = $branchId ? StockTypeEnum::BRANCH->value : StockTypeEnum::STORE->value;
        $branchStockType = $order->branch_stock_type;

        $productColorStock = $this->stockRepository->firstWhere([
            'product_color_id' => $productColor->id,
            'type' => $stockType,
            'branch_stock_type' => $branchStockType,
        ]);

        $productColorStock->decrement('count', $quantity);
    }

    private function createProductColorTranslationHistoryForAddedProductInOrder(object $productColor, int $orderId): void
    {
        $data = [];
        foreach ($productColor->translations as $translation) {
            $data[$translation->language_id]['order_id'] = $orderId;
            $data[$translation->language_id]['product_color_id'] = $translation->product_color_id;
            $data[$translation->language_id]['language_id'] = $translation->language_id;
            $data[$translation->language_id]['color_name'] = $translation->color_name;
        }

        foreach ($productColor->product->translations as $parentTranslation) {
            $data[$parentTranslation->language_id]['product_name'] = $parentTranslation->name;
        }

        foreach ($data as $translations) {
            $this->productColorTranslationHistoryRepository->create($translations);
        }
    }

    /**
     * @throws ErrorMessageException
     */
    private function updateOrderRegionId(object $order, int $localRegionId): void
    {
        if ($localRegionId === $order->setting->local_country_region_id){
            throw ErrorMessageException::invalidJson([
                "It is already setting an order region id",
            ]);
        }

        if ($order->combined_order_id) {
            throw ErrorMessageException::invalidJson([
                "You cannot change the region for this order because it is part of the combined order #{$order->combined_order_id}.",
            ]);
        }

        $shippingPrice = $this->shippingPriceRepository->firstWhere(['local_country_region_id' => $localRegionId]);

        if (! $shippingPrice) {
            throw ErrorMessageException::invalidJson([
                "Shipping price not found for region ID: {$localRegionId}",
            ]);
        }

        $newShippingAmount = $shippingPrice->price;
        $oldShippingAmount = $order->shipping_amount;

        $newRegionName = $this->localCountryRegionRepository->find($localRegionId)->name;
        $oldRegionName = $order->setting->localRegion->name;

        $order->setting->local_country_region_id = $localRegionId;
        $order->setting->save();

        $order->shipping_amount = $newShippingAmount;
        $order->save();

        $this->accountActivityService->createUpdateRegionInOrderAccountActivity(
            AccountActivityTrackingTypeEnum::UPDATE_ORDER_REGION->value,
            $order->id,
            $newRegionName,
            $oldRegionName,
            $newShippingAmount,
            $oldShippingAmount,
        );

        if ($oldShippingAmount === $newShippingAmount) {
            return;
        }

        $diff = $newShippingAmount - $oldShippingAmount;

        if ($diff > 0) {
            $order->increment('shipping_owing_amount', $diff);
        } else {
            $this->handleShippingOverpayment($order, abs($diff));
        }
    }

    private function handleShippingOverpayment(object $order, float $refundAmount): void
    {
        $userId = $order->user_id;
        $shippingOwing = (float) $order->shipping_owing_amount;

        $adminUser = $this->userRepository->firstWhere([
            'ssid' => config('transactionInfo.user_ssid')
        ]);

        $userWallet = $this->walletRepository->firstWhere([
            'user_id' => $userId,
            'type' => TransactionCurrencyTypeEnum::CU->value,
        ]);

        $adminWallet = $this->walletRepository->firstWhere([
            'user_id' => $adminUser->id,
            'type' => TransactionCurrencyTypeEnum::CU->value,
        ]);

        if ($shippingOwing === 0.0) {
            $actualRefund = $refundAmount;
        } elseif ($shippingOwing >= $refundAmount) {
            $order->shipping_owing_amount -= $refundAmount;
            $order->save();
            return;
        } else {
            $actualRefund = $refundAmount - $shippingOwing;
            $order->shipping_owing_amount = 0;
            $order->save();
        }

        $userWallet->increment('amount', $actualRefund);
        $adminWallet->decrement('amount', $actualRefund);

        $this->createTransaction(
            $order->id,
            OrderPaymentForType::ORDER->value,
            $actualRefund,
            config('transactionInfo.description_for_change_region_in_order'),
            PaymentMethodEnum::E_WALLET->value,
            TransactionCurrencyTypeEnum::CU->value,
            $adminUser->id,
            $userId,
        );
    }

    private function addCurrencyAndIncludedItemCountToOrders($orders, ?string $code): void
    {
        $targetProductColor = $code
            ? $this->productColorRepository->findByCodeWithTrashed($code)
            : null;

        foreach ($orders as $order) {
            $order->currency = $this->getOrderCurrency($order);
            $order->included_item_count = null;

            if ($code && $targetProductColor) {
                $order->included_item_count = $order->orderLogs
                    ->where('product_color_id', $targetProductColor->id)
                    ->sum('quantity');
            }
        }
    }


    public function getMultipleOrderNumberList(?string $multipleOrderNumbers): array
    {
        if (empty($multipleOrderNumbers)) {
            return [];
        }
        return array_map(
                'trim',
            preg_split(
                '/[\r\n\t ,;:+"\'|\/\\\\]+/u',
                $multipleOrderNumbers,
                -1,
                PREG_SPLIT_NO_EMPTY
            )
        );
    }
}
