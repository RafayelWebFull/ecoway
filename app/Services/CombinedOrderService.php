<?php

namespace App\Services;

use App\Enums\AccountActivityTrackingTypeEnum;
use App\Enums\ChangeableStatusEnum;
use App\Enums\ChangeOrderStatusAccessRoleEnum;
use App\Enums\InvoiceTypeEnum;
use App\Enums\NotificationTypeEnum;
use App\Enums\OrderStatusEnum;
use App\Enums\RoleEnum;
use App\Enums\WalletTypeEnum;
use App\Formatters\Interfaces\GetCombinedOrderRequestFormatterInterface;
use App\Jobs\ExportCombinedOrderJob;
use App\Repository\CombinedOrderRepositoryInterface;
use App\Repository\OrderRepositoryInterface;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

final readonly class CombinedOrderService
{
    public function __construct(
        private CombinedOrderRepositoryInterface $combinedOrderRepository,
        private OrderRepositoryInterface $orderRepository,
        private GetCombinedOrderRequestFormatterInterface $getCombinedOrderRequestFormatter,
        private OrderService $orderService,
        private AccountActivityService $accountActivityService,
        private NotificationService $notificationService,
    ) {}

    public function combineOrders(array $data): object|false
    {
        try {
            DB::beginTransaction();
            $data['status'] = OrderStatusEnum::PROCESSING->value;
            $combinedOrder = $this->combinedOrderRepository->create($data);
            $groupInvoice = $this->createGroupInvoice($combinedOrder);

            if (isset($data['is_paid_by_receiver_wallet']) &&  $data['is_paid_by_receiver_wallet']) {
                $this->orderService->calculateIsPaidByReceiverWalletLogic($combinedOrder, WalletTypeEnum::GENERAL->value, true);
                $combinedOrder->update(['is_paid_for_delivery' => true]);
            }

            foreach ($data['order_numbers'] as $orderId) {
                $order = $this->orderRepository->firstWhere(['id' => $orderId]);
                $order->invoice()->update([
                    'parent_invoice_id' => $groupInvoice->id,
                ]);
                $order->update([
                    'combined_order_id' => $combinedOrder->id,
                    'status' => OrderStatusEnum::PROCESSING->value,
                ]);
                $this->accountActivityService->createCombinedOrderActivity(
                    AccountActivityTrackingTypeEnum::COMBINED_ORDER->value,
                    $orderId,
                    $combinedOrder->id
                );
                $this->notificationService->createNotification($order->user, NotificationTypeEnum::COMBINED_ORDER->value);
            }

            $this->setMainOrderForCombine($combinedOrder);
            DB::commit();

            return $combinedOrder;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getCombinedOrders(array $filters): LengthAwarePaginator|false
    {
        try {
            $formatedFilters = ($this->getCombinedOrderRequestFormatter)($filters);
            $authUser = auth()->user();
            $branchId = null;

            if ($authUser->hasRole(RoleEnum::BRANCH_ACCOUNT->label())) {
                $branchId = $authUser->id;
            }

            return $this->combinedOrderRepository->getCombinedOrders($formatedFilters, $branchId);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function exportCombinedOrders(array $filters): bool
    {
        try {
            $formattedFilters = ($this->getCombinedOrderRequestFormatter)($filters);
            $user = auth()->user();
            dispatch(new ExportCombinedOrderJob($formattedFilters, $user))->onQueue('export');

            return true;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function changeCombinedOrderStatus(array $filters): int
    {
        try {
            if ($filters['is_select_all']) {
                $formatedFilters = ($this->getCombinedOrderRequestFormatter)($filters);
                $authUser = auth()->user();
                $branchId = null;

                if ($authUser->hasRole(RoleEnum::BRANCH_ACCOUNT->label())) {
                    $branchId = $authUser->id;
                }

                $orderIds = $this->combinedOrderRepository->getSelectedOrdersForChangeStatus($formatedFilters, $branchId);

                if (isset($filters['combined_order_without_ids'])) {
                    $orderIds = array_diff($orderIds, $filters['combined_order_without_ids']);
                }

            } else {
                $orderIds = $filters['combined_order_ids'];
            }

            $inValidOrders = $this->checkOrderStatusValidation($filters['changeable_status'], $orderIds);

            if (count($inValidOrders)) {
                return ResponseAlias::HTTP_CONFLICT;
            }

            $status = $filters['changeable_status'];
            $deliveryId = $filters['delivery_id'] ?? null;

            DB::beginTransaction();
            $this->orderService->updateCombinedOrderStatuses($orderIds, $status, $deliveryId);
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

    public function getSingleCombinedOrder(int $combinedOrderId): object|false
    {
        try {
            return $this->combinedOrderRepository->getSingleCombinedOrder($combinedOrderId);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function updateCombineOrder(array $data, int $combineOrderId)
    {
        try {
            DB::beginTransaction();
            $combinedOrder = $this->combinedOrderRepository->find($combineOrderId);
            $wasPaidByReceiver = $combinedOrder->is_paid_by_receiver_wallet;
            $combinedOrder->update($data);

            if (isset($data['order_numbers']) && $data['order_numbers']){
                $orderIds = array_merge(
                    $combinedOrder->orders->pluck('id')->toArray(),
                    $data['order_numbers']
                );

                foreach (array_unique($orderIds) as $orderId) {
                    $order = $this->orderRepository->find($orderId);
                    if (in_array($orderId, $data['order_numbers'])) {
                        $order->update([
                            'combined_order_id' => $combinedOrder->id,
                        ]);
                        if ($order->status !== $combinedOrder->status) {
                            $this->orderService->changeOrderStatus([
                                'order_number' => $orderId,
                                'status' => $combinedOrder->status,
                            ]);
                        }
                    } else {
                        $order->update([
                            'combined_order_id' => null,
                        ]);
                        $order->invoice()->update([
                            'parent_invoice_id' => null,
                        ]);
                        $this->accountActivityService->createCombinedOrderActivity(
                            AccountActivityTrackingTypeEnum::REMOVE_ORDER_FORM_COMBINED_ORDER->value,
                            $order->id,
                            $combinedOrder->id
                        );
                    }
                }

                if(! in_array($combinedOrder->main_order_id, $data['order_numbers'])){
                    $this->setMainOrderForCombine($combinedOrder);
                }
            }

            if (
                isset($data['is_paid_by_receiver_wallet']) &&
                $data['is_paid_by_receiver_wallet'] !== $wasPaidByReceiver &&
                (bool) $data['is_paid_by_receiver_wallet'] === true
            ) {
                $this->orderService->calculateIsPaidByReceiverWalletLogic(
                    $combinedOrder,
                    WalletTypeEnum::GENERAL->value,
                    $data['is_paid_by_receiver_wallet']
                );
            }

            $this->accountActivityService->createUpdateOrderActivity(
                AccountActivityTrackingTypeEnum::UPDATED_COMBINED_ORDER->value,
                $combinedOrder->id,
            );
            DB::commit();

            return $combinedOrder;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    private function checkOrderStatusValidation(int $status, array $combineOrderIds): array
    {
        $invalidOrders = [];
        $user = auth()->user();
        $allowedRoles = array_map(fn ($enum) => $enum->label(), ChangeOrderStatusAccessRoleEnum::cases());
        $changeableStatuses = array_map(fn ($enum) => $enum->value, ChangeableStatusEnum::cases());
        $combineOrders = $this->combinedOrderRepository->getWhereIn('id', $combineOrderIds);
        foreach ($combineOrders as $combineOrder) {
            if (
                ! $combineOrder ||
                $status === $combineOrder->status ||
                ! $user->hasRole($allowedRoles) ||
                ! in_array($combineOrder->status, $changeableStatuses) ||
                $status === OrderStatusEnum::CONFIRMED->value
            ) {
                $invalidOrders[] = $combineOrder->id;
            }
        }

        return $invalidOrders;
    }

    private function createGroupInvoice(object $combinedOrder): object
    {
        return $combinedOrder->invoice()->create([
            'user_id' => $combinedOrder->user_id,
            'type' => InvoiceTypeEnum::GROUP->value,
        ]);
    }

    public function payForCombineDelivery(array $validatedDate): bool
    {
        try {
            $combinedOrderId = $validatedDate['combined_order_id'];
            $combinedOrder = $this->combinedOrderRepository->find($combinedOrderId);

            $combinedOrder->update([
                'is_paid_for_delivery' => true,
            ]);

            $combinedOrder->orders->each(function (object $order) use ($combinedOrder) {
                $this->notificationService->createNotification($order->user, NotificationTypeEnum::PAY_FOR_DELIVERY->value);

                $this->accountActivityService->createPayForDeliveryOrderActivity(
                    AccountActivityTrackingTypeEnum::PAYED_FOR_DELIVERY->value,
                    $order->id,
                    $combinedOrder->id,
                );
            });

            $this->accountActivityService->createBasicOrderActivity(
                AccountActivityTrackingTypeEnum::PAYED_FOR_COMBINED_DELIVERY->value,
                $combinedOrder->id
            );

            return true;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    private function setMainOrderForCombine(object $combinedOrder): void
    {
        $mainOrderId = $this->orderRepository->setMainOrderForCombine($combinedOrder->id, $combinedOrder->user_id);
        if ($mainOrderId) {
            $combinedOrder->update([
                'main_order_id' => $mainOrderId,
            ]);
        }
    }
}
