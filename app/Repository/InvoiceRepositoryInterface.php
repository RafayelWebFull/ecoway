<?php

declare(strict_types=1);

namespace App\Repository;

interface InvoiceRepositoryInterface extends BaseRepositoryInterface
{
    public function getSingleInvoice(int $orderId, string $languageCode): object;

    public function getGroupInvoice(int $combinedOrderId): object;
}
