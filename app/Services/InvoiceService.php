<?php

namespace App\Services;

use App\Enums\InvoiceTypeEnum;
use App\Enums\InvoiceTypeStatusEnum;
use App\Enums\TransactionCurrencyTypeEnum;
use App\Repository\InvoiceRepositoryInterface;
use App\Repository\InvoiceTypeRepositoryInterface;
use App\Repository\LocalCountryRepositoryInterface;
use Exception;
use Illuminate\Support\Facades\Log;

final readonly class InvoiceService
{
    public function __construct(
        private InvoiceRepositoryInterface $invoiceRepository,
        private InvoiceTypeRepositoryInterface $invoiceTypeRepository,
        private LocalCountryRepositoryInterface $localCountryRepository,
    ) {}

    public function getSingleInvoice(array $filters): object|false
    {
        try {
            $productId = $filters['order_id'];
            $languageCode = $filters['language_code'];

            $invoice = $this->invoiceRepository->getSingleInvoice($productId, $languageCode);

            $invoice->currency = $this->getOrderCurrency($invoice->order);

            return $invoice;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getGroupInvoice(array $filters): object|false
    {
        try {
            $combinedOrderId = $filters['combined_order_id'];

            return $this->invoiceRepository->getGroupInvoice($combinedOrderId);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function activateInvoiceTypeStatus(array $validated): bool
    {
        try {
            $newStatusType = $validated['new_type'];
            $oldStatusType = $validated['old_type'] ?? null;

            $newInvoiceType = self::mapStatusToType($newStatusType);

            $current = $this->invoiceTypeRepository->firstWhere(['type' => $newInvoiceType]);

            if ($current?->is_active) {
                $this->invoiceTypeRepository->updateWhere(['type' => $newInvoiceType], ['is_active' => false]);
                return true;
            }

            if ($oldStatusType && $oldStatusType !== $newStatusType) {
                $oldInvoiceType = self::mapStatusToType($oldStatusType);
                $this->invoiceTypeRepository->updateWhere(['type' => $oldInvoiceType], ['is_active' => false]);
            }

            $this->invoiceTypeRepository->updateWhere(['type' => $newInvoiceType], ['is_active' => true]);

            return true;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }


    public function getActiveInvoiceType(): object|false|array
    {
        try {
            return $this->invoiceTypeRepository->firstWhere(['is_active' => true]) ?? [];
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    private function getOrderCurrency($order): string
    {
        $countryCode = $this->localCountryRepository->find($order->user->settings->local_country_id)->currency_code ?? '';
        if ((float) $order->order_owing_amount === (float) $order->order_amount) {
            return $countryCode;
        }

        if ((int) $order->order_owing_amount === 0) {
            return match ($order->order_payment_currency_type) {
                TransactionCurrencyTypeEnum::GFT->value => TransactionCurrencyTypeEnum::GFT->label(),
                TransactionCurrencyTypeEnum::CU->value => TransactionCurrencyTypeEnum::CU->label(),
                default => $countryCode
            };
        }

        return TransactionCurrencyTypeEnum::CU->label() . '/' . $countryCode;
    }

    public static function mapStatusToType(int $status): int
    {
        return match ($status) {
            InvoiceTypeStatusEnum::MOTHERS_DAY->value => InvoiceTypeEnum::MOTHERS_DAY->value,
            InvoiceTypeStatusEnum::RAMADAN->value => InvoiceTypeEnum::RAMADAN->value,
            InvoiceTypeStatusEnum::EID_AL_ADHA->value => InvoiceTypeEnum::EID_AL_ADHA->value,
        };
    }

    public static function mapTypeToStatus(int $type): ?int
    {
        return match ($type) {
            InvoiceTypeEnum::MOTHERS_DAY->value => InvoiceTypeStatusEnum::MOTHERS_DAY->value,
            InvoiceTypeEnum::RAMADAN->value => InvoiceTypeStatusEnum::RAMADAN->value,
            InvoiceTypeEnum::EID_AL_ADHA->value => InvoiceTypeStatusEnum::EID_AL_ADHA->value,
        };
    }
}
