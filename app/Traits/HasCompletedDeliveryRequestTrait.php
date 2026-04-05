<?php

namespace App\Traits;

use App\Enums\DeliveryRequestAcceptedStatusEnum;
use App\Enums\PaymentStatus;
use App\Enums\WithdrawRequestTypeEnum;

trait HasCompletedDeliveryRequestTrait
{
    protected function getAcceptedWithdrawRequest(int $type, string $relation): ?object
    {
        if (str_contains($relation, '.')) {
            $parts = explode('.', $relation);
            $model = $this;

            for ($i = 0; $i < count($parts) - 1; $i++) {
                $model = $model->{$parts[$i]} ?? null;
                if ($model === null) {
                    return null;
                }
            }

            $lastRelation = end($parts);
            return $model->{$lastRelation}()
                ->where('type', $type)
                ->where('status', DeliveryRequestAcceptedStatusEnum::ACCEPTED->value)
                ->first();
        }

        return $this->{$relation}()
            ->where('type', $type)
            ->where('status', DeliveryRequestAcceptedStatusEnum::ACCEPTED->value)
            ->first();
    }

    public function isCompletedRequestFor(int $withdrawRequestType, string $relation): bool
    {
        return $this->getAcceptedWithdrawRequest($withdrawRequestType, $relation) !== null;
    }

    public function getPaymentStatus(): int
    {
        if ($this->isCompletedRequestFor(WithdrawRequestTypeEnum::FOR_ORDER->value, 'withdrawRequest')) {
            return PaymentStatus::PAID->value;
        }

        return ((int) $this->order_owing_amount === 0)
            ? PaymentStatus::PAID->value
            : PaymentStatus::NOT_PAID->value;
    }
}
