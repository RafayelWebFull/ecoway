<?php

namespace App\Services;

use App\Enums\DeliveryRequestAcceptedStatusEnum;
use App\Enums\RoleEnum;
use App\Enums\TransactionCurrencyTypeEnum;
use App\Enums\WithdrawRequestReceiverEnum;
use App\Enums\WithdrawRequestStatusEnum;
use App\Enums\WithdrawRequestTypeEnum;
use App\Exceptions\ErrorMessageException;
use App\Formatters\Interfaces\GetDeliveryWithdrawRequestRequestFormatterInterface;
use App\Formatters\Interfaces\GetOrdersForDeliveryAccountRequestFormatterInterface;
use App\Jobs\ExportDeliveryWithdrawRequestJob;
use App\Jobs\ExportDeliveryWithdrawRequestOrderJob;
use App\Repository\DeliveryWithdrawRequestRepositoryInterface;
use App\Repository\OrderRepositoryInterface;
use App\Repository\PeriodRepositoryInterface;
use App\Traits\CalculateWithdrawRequestsAmountTrait;
use App\Traits\HasCompletedDeliveryRequestTrait;
use App\Traits\RoundsFloats;
use App\Traits\MultipleOrderNumbersTrait;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

final readonly class DeliveryWithdrawRequestService
{
    use RoundsFloats, HasCompletedDeliveryRequestTrait, CalculateWithdrawRequestsAmountTrait, MultipleOrderNumbersTrait;

    public function __construct(
        private GetOrdersForDeliveryAccountRequestFormatterInterface $getOrdersForDeliveryAccountRequestFormatter,
        private OrderRepositoryInterface $orderRepository,
        private PeriodRepositoryInterface $periodRepository,
        private DeliveryWithdrawRequestRepositoryInterface $deliveryWithdrawRequestRepository,
        private GetDeliveryWithdrawRequestRequestFormatterInterface $getDeliveryWithdrawRequestRequestFormatter,
    ) {}


    /**
     * @throws ErrorMessageException
     */
    public function store(array $filters): bool
    {
        try {
            $deliveryId = auth()->id();
            $type = (int) $filters['type'];

            if ($filters['is_select_all']) {
                $formatedFilters = ($this->getOrdersForDeliveryAccountRequestFormatter)($filters);
                $multipleOrderNumbers = $this->getMultipleOrderNumberList($this->getOrdersForDeliveryAccountRequestFormatter->getMultipleOrderNumber());
                $orderIds = $this->orderRepository->getSelectedOrdersForWithdraw($formatedFilters, $deliveryId, $multipleOrderNumbers);

                if (!empty($filters['order_without_ids'])) {
                    $orderIds = array_diff($orderIds, $filters['order_without_ids']);
                }
            } else {
                $orderIds = $filters['order_ids'];
            }

            if (empty($orderIds)) {
                throw ErrorMessageException::invalidJson([
                    'No orders selected.'
                ]);
            }

            $withdrawField = $type === WithdrawRequestTypeEnum::FOR_ORDER->value
                ? 'withdraw_request_id'
                : 'pay_delivery_fee_request_id';

            $withdrawRelation = $type === WithdrawRequestTypeEnum::FOR_ORDER->value
                ? 'withdrawRequest'
                : 'payDeliveryFeeRequest';

            if ($type === WithdrawRequestTypeEnum::FOR_DELIVERY->value) {
                foreach ($orderIds as $orderId) {
                    $order = $this->orderRepository->find($orderId);

                    if (getDeliveryPaidByWebsite($order) === 0.0) {
                        throw ErrorMessageException::invalidJson([
                            'Some orders incorrect for Pay Delivery Fee.'
                        ]);
                    }
                }
            }

            if ($this->orderRepository->getCountWhereFieldSet($orderIds, $withdrawField, $withdrawRelation) > 0) {
                throw ErrorMessageException::invalidJson([
                    'Some orders already have a withdraw request.'
                ]);
            }

            DB::beginTransaction();

            $deliveryWithdrawRequest = $this->deliveryWithdrawRequestRepository->create([
                'delivery_id' => $deliveryId,
                'period_id' => $this->periodRepository->getCurrentPeriod()->id,
                'comment' => $filters['comment'] ?? null,
                'type' => $type,
            ]);

            $this->orderRepository->bulkUpdateField($orderIds, $withdrawField, $deliveryWithdrawRequest->id);
            $this->orderRepository->updateCombinedOrderItems($orderIds, $withdrawField, $deliveryWithdrawRequest->id);

            DB::commit();

            return true;
        } catch (ErrorMessageException $errorMessageException) {
            throw $errorMessageException;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function index(array $filters): false|LengthAwarePaginator
    {
        try {
            $authUser = auth()->user();
            $type = (int) $filters['type'];

            $formatedFilters = ($this->getDeliveryWithdrawRequestRequestFormatter)($filters);

            if ($authUser->hasRole(RoleEnum::DELIVERY_ACCOUNT->label())) {
                $formatedFilters->deliveryId = $authUser->id;
            }

            $withField = $type === WithdrawRequestTypeEnum::FOR_ORDER->value
                ? 'payForWithdrawOrders'
                : 'payForDeliveryOrders';

            $withdrawRequests = $this->deliveryWithdrawRequestRepository
                ->getDeliveryWithdrawRequests($formatedFilters, $withField);

            $this->calculateWithdrawAmounts($withdrawRequests, $withField, $type);

            return $withdrawRequests;
        } catch (Exception $e) {
            Log::error('index error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    private function calculateWithdrawAmounts(object $withdrawRequests, string $withField, int $type): void
    {
        foreach ($withdrawRequests as $withdrawRequest) {
            $withdrawRequest->amount = $this->calculateWithdrawAmount($withdrawRequest, $withField, $type);
        }
    }

    public function exportDeliveryWithdrawRequests(array $filters): bool
    {
        try {
            $formattedFilters = ($this->getDeliveryWithdrawRequestRequestFormatter)($filters);
            $user = auth()->user();
            dispatch(new ExportDeliveryWithdrawRequestJob($formattedFilters, $user))->onQueue('export');

            return true;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function exportDeliveryWithdrawRequestOrders(array $filters): bool
    {
        try {
            $user = auth()->user();
            $deliveryWithdrawRequestId = $filters['delivery_withdraw_request_id'];

            dispatch(new ExportDeliveryWithdrawRequestOrderJob($deliveryWithdrawRequestId, $user))->onQueue('export');

            return true;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getActiveDeliveryRequests(array $filters): object|false
    {
        try {
            $user = auth()->user();
            $type = (int) $filters['type'];

            $deliveryId = $user->hasRole(RoleEnum::DELIVERY_ACCOUNT->label()) ? $user->id : null;

            $withField = $type === WithdrawRequestTypeEnum::FOR_ORDER->value
                ? 'payForWithdrawOrders'
                : 'payForDeliveryOrders';

            $receiver = $deliveryId
                ? WithdrawRequestReceiverEnum::DELIVERY->value
                : WithdrawRequestReceiverEnum::ADMIN->value;

            $withdrawRequests = $this->deliveryWithdrawRequestRepository
                ->getActiveDeliveryRequests($deliveryId, $receiver, $type);

            $this->calculateWithdrawAmounts($withdrawRequests, $withField, $type);

            return $withdrawRequests;
        } catch (Exception $e) {
            Log::error('getActiveDeliveryRequests error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function changeDeliveryRequestStatus(array $filters): bool
    {
        try {
            $user = auth()->user();
            $deliveryRequestId = (int) $filters['delivery_request_id'];
            $acceptedStatus = (int) $filters['status'];
            $comment = $filters['comment'] ?? null;

            $deliveryRequest = $this->deliveryWithdrawRequestRepository->find($deliveryRequestId);

            if ($deliveryRequest->accepted_status === DeliveryRequestAcceptedStatusEnum::ACCEPTED->value) {
                return false;
            }

            $type = $user->id === $deliveryRequest->delivery_id
                ? WithdrawRequestReceiverEnum::ADMIN->value
                : WithdrawRequestReceiverEnum::DELIVERY->value;

            $status = $acceptedStatus === DeliveryRequestAcceptedStatusEnum::ACCEPTED->value
                ? WithdrawRequestStatusEnum::PAID->value
                : WithdrawRequestStatusEnum::NOT_PAID->value;

            if ($acceptedStatus !== DeliveryRequestAcceptedStatusEnum::ACCEPTED->value) {
                if (! isset($filters['finance_password']) || ! Hash::check($filters['finance_password'], $user->finance_password)) {
                    return false;
                }
            }

            if ($user->hasRole(RoleEnum::DELIVERY_ACCOUNT->label()) && $acceptedStatus === DeliveryRequestAcceptedStatusEnum::ACCEPTED->value) {
                $status = WithdrawRequestStatusEnum::NOT_PAID->value;
            }

            $updateData = [
                'receiver_type' => $type,
                'is_read' => false,
                'status' => $status,
                'accepted_status' => $acceptedStatus,
            ];

            if ($acceptedStatus !== DeliveryRequestAcceptedStatusEnum::ACCEPTED->value) {
                $updateData['comment'] = $comment;
            }

            $deliveryRequest->update($updateData);

            return true;
        } catch (Exception $e) {
            Log::error('Error in changeDeliveryRequestStatus', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return false;
        }
    }

    public function getOrdersInfo(array $filters): false|array
    {
        try {
            $deliveryUser = auth()->user();

            if ($filters['is_select_all']) {
                $formatedFilters = ($this->getOrdersForDeliveryAccountRequestFormatter)($filters);
                $multipleOrderNumbers = $this->getMultipleOrderNumberList($this->getOrdersForDeliveryAccountRequestFormatter->getMultipleOrderNumber());
                $orderIds = $this->orderRepository->getSelectedOrdersForWithdraw($formatedFilters, $deliveryUser->id, $multipleOrderNumbers);

                if (isset($filters['order_without_ids'])) {
                    $orderIds = array_diff($orderIds, $filters['order_without_ids']);
                }
            } else {
                $orderIds = $filters['order_ids'];
            }

            if (empty($orderIds)) {
                return [];
            }

            $orders = $this->orderRepository->getWhereIn('id', $orderIds);

            $totalAmount = 0;
            $localCountryId = $deliveryUser->settings->local_country_id;
            $type = (int) $filters['type'];

            $isForDelivery = $type === WithdrawRequestTypeEnum::FOR_DELIVERY->value;
            $isForOrder = $type === WithdrawRequestTypeEnum::FOR_ORDER->value;

            foreach ($orders as $order) {
                if (
                    $isForDelivery &&
                    $order->combinedOrder &&
                    $order->combinedOrder->main_order_id !== $order->id
                ) {
                    continue;
                }

                $amount = $isForOrder
                    ? $order->order_owing_amount
                    : getDeliveryPaidByWebsite($order);

                $totalAmount += convertSiteCurrencyToEGP(
                    TransactionCurrencyTypeEnum::CU->label(),
                    $localCountryId,
                    $amount
                );
            }

            return [
                'total_amount' => $this->roundValues($totalAmount),
                'count' => $orders->count(),
            ];
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function checkFinancePassword(array $filters): bool
    {
        try {
            $user = auth()->user();

            if (empty($user->finance_password) || empty($filters['finance_password'])) {
                return false;
            }

            return Hash::check($filters['finance_password'], $user->finance_password);

        } catch (Exception $e) {
            Log::error('Financial password check error', [
                'message' => $e->getMessage(),
                'user_id' => auth()->id(),
            ]);

            return false;
        }
    }

    public function makeReadDeliveryRequests(array $filters): bool
    {
        try {
            $user = auth()->user();
            $deliveryRequestIds = $filters['delivery_request_ids'];

            foreach ($deliveryRequestIds as $deliveryRequestId) {
                $deliveryRequest = $this->deliveryWithdrawRequestRepository->find($deliveryRequestId);

                if ($deliveryRequest->accepted_status !== DeliveryRequestAcceptedStatusEnum::ACCEPTED->value) {
                    return false;
                }

                $type = $user->id === $deliveryRequest->delivery_id
                    ? WithdrawRequestReceiverEnum::ADMIN->value
                    : WithdrawRequestReceiverEnum::DELIVERY->value;

                $deliveryRequest->update([
                    'receiver_type' => $type,
                    'is_read' => true,
                ]);
            }

            return true;
        } catch (Exception $e) {
            Log::error('Error in makeReadDeliveryRequests', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return false;
        }
    }
}
