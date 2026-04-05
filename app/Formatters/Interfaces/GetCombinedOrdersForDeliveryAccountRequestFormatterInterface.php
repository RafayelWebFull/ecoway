<?php

namespace App\Formatters\Interfaces;

interface GetCombinedOrdersForDeliveryAccountRequestFormatterInterface
{
    public function __invoke(array $request): self;

    public function getOrderNumber(): ?int;

    public function getMultipleOrderNumber(): ?string;

    public function getReceiverNameOrSsid(): ?string;

    public function getStartDate(): ?string;

    public function getEndDate(): ?string;

    public function getOrderStatus(): ?int;

    public function getCurrency(): ?int;

    public function getLocalRegionId(): ?int;

    public function getDeliveryId(): ?int;

    public function getPaymentStatus(): ?int;

    public function getDeliveryPaidBy(): ?int;

    public function getPerPage(): ?int;

    public function getPage(): ?int;
}
