<?php

namespace App\Formatters;

use App\Formatters\Interfaces\GetOrdersForDeliveryAccountRequestFormatterInterface;
use App\Traits\DateRangeSanitizer;

final class GetOrdersForDeliveryAccountRequestFormatter implements GetOrdersForDeliveryAccountRequestFormatterInterface
{
    use DateRangeSanitizer;

    protected ?string $receiverNameOrSsid;

    protected ?string $startDate;

    protected ?string $endDate;

    protected ?int $orderStatus;

    protected ?int $orderNumber;

    protected ?string $multipleOrderNumber;

    protected ?int $currency;

    protected ?int $localRegionId;

    protected ?int $deliveryId;

    protected ?int $paymentStatus;

    protected ?int $deliveryPaidBy;

    protected ?bool $isCombined;

    protected ?bool $isSingle;

    protected ?int $perPage;

    protected ?int $page;

    public function __invoke(array $request): self
    {
        $this->orderNumber = isset($request['order_number']) ? (int) $request['order_number'] : null;
        $this->multipleOrderNumber = isset($request['multiple_order_number']) ? (string) $request['multiple_order_number'] : null;
        $this->receiverNameOrSsid = isset($request['receiver_name_or_ssid']) ? (int) $request['receiver_name_or_ssid'] : null;
        $this->startDate = isset($request['start_date']) ? (string) $request['start_date'] : null;
        $this->endDate = isset($request['end_date']) ? (string) $request['end_date'] : null;
        $this->orderStatus = isset($request['order_status']) ? (string) $request['order_status'] : null;
        $this->currency = isset($request['currency']) ? (int) $request['currency'] : null;
        $this->localRegionId = isset($request['local_country_region_id']) ? (int) $request['local_country_region_id'] : null;
        $this->deliveryId = isset($request['delivery_id']) ? (int) $request['delivery_id'] : null;
        $this->paymentStatus = isset($request['payment_status']) ? (int) $request['payment_status'] : null;
        $this->deliveryPaidBy = isset($request['delivery_paid_by']) ? (int) $request['delivery_paid_by'] : null;
        $this->isCombined = isset($request['is_combined']) ? (bool) $request['is_combined'] : null;
        $this->isSingle = isset($request['is_single']) ? (bool) $request['is_single'] : null;
        $this->perPage = isset($request['per_page']) ? (int) $request['per_page'] : null;
        $this->page = isset($request['page']) ? (int) $request['page'] : null;

        return $this;
    }

    public function getOrderNumber(): ?int
    {
        return $this->orderNumber;
    }

    public function getMultipleOrderNumber(): ?string
    {
        return $this->multipleOrderNumber;
    }

    public function getReceiverNameOrSsid(): ?string
    {
        return $this->receiverNameOrSsid;
    }

    public function getStartDate(): ?string
    {
        return $this->normalizeStartDate($this->startDate);
    }

    public function getEndDate(): ?string
    {
        return $this->normalizeEndDate($this->endDate);
    }

    public function getOrderStatus(): ?int
    {
        return $this->orderStatus;
    }

    public function getCurrency(): ?int
    {
        return $this->currency;
    }

    public function getLocalRegionId(): ?int
    {
        return $this->localRegionId;
    }

    public function getDeliveryId(): ?int
    {
        return $this->deliveryId;
    }

    public function getPaymentStatus(): ?int
    {
        return $this->paymentStatus;
    }

    public function getDeliveryPaidBy(): ?int
    {
        return $this->deliveryPaidBy;
    }

    public function getIsCombined(): ?bool
    {
        return $this->isCombined;
    }

    public function getIsSingle(): ?bool
    {
        return $this->isSingle;
    }

    public function getPerPage(): ?int
    {
        return $this->perPage;
    }

    public function getPage(): ?int
    {
        return $this->page;
    }
}
