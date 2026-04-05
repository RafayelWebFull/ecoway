<?php

use App\Enums\BonusCacheKey;
use App\Enums\OrderStatusEnum;
use App\Enums\TransactionCurrencyTypeEnum;
use App\Repository\CurrencyExchangeRepositoryInterface;
use App\Repository\PeriodRepositoryInterface;
use App\Repository\SiteCurrencyRepositoryInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

if (! function_exists('mOptimal')) {
    function mOptimal(mixed $value, string $type = 'string', mixed $default = null): mixed
    {
        if (! isset($value)) {
            return $default;
        }

        return match ($type) {
            'int' => (int) $value,
            'float' => (float) $value,
            'bool' => (bool) $value,
            'array' => (array) $value,
            default => (string) $value,
        };
    }

}

if (! function_exists('convertToEasternArabic')) {
    function convertToEasternArabic($number): string
    {
        $westernArabic = ['.', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $easternArabic = ['،', '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];

        return str_replace($westernArabic, $easternArabic, $number);
    }
}

if (! function_exists('translateMonthToArabic')) {
    function translateMonthToArabic($month): string
    {
        $arabicMonths = [
            'January' => 'يناير',
            'February' => 'فبراير',
            'March' => 'مارس',
            'April' => 'أبريل',
            'May' => 'مايو',
            'June' => 'يونيو',
            'July' => 'يوليو',
            'August' => 'أغسطس',
            'September' => 'سبتمبر',
            'October' => 'أكتوبر',
            'November' => 'نوفمبر',
            'December' => 'ديسمبر',
        ];

        return $arabicMonths[$month] ?? 'Invalid Month';
    }

}

if (! function_exists('convertSiteCurrencyToEGP')) {
    function convertSiteCurrencyToEGP($siteCurrencyCode, $localCountryId, $amount): float
    {
        $localCountryId = $localCountryId ?: config('ecoway-conf.default_country_id');
        $currencyExchangeRepository = app(CurrencyExchangeRepositoryInterface::class);
        $siteCurrencyRepository = app(SiteCurrencyRepositoryInterface::class);

        $siteCurrency = $siteCurrencyRepository->firstWhere(['code' => strtolower($siteCurrencyCode)]);

        if (! $siteCurrency) {
            return $amount;
        }

        $currencyExchange = $currencyExchangeRepository->firstWhere([
            'local_country_id' => $localCountryId,
            'site_currency_id' => $siteCurrency->id,
        ]);

        if (! $currencyExchange || ! $currencyExchange->rate) {
            return $amount;
        }

        return $amount * $currencyExchange->rate;
    }
}

if (! function_exists('isCancellable')) {
    function isCancellable($orderCreatedDate): bool
    {
        $currentPeriodRepository = app(PeriodRepositoryInterface::class);

        $currentPeriodStart = Carbon::parse($currentPeriodRepository->getCurrentPeriodStartDate());
        $orderCreatedDate = $orderCreatedDate instanceof Carbon
            ? $orderCreatedDate
            : Carbon::parse($orderCreatedDate);

        if ($orderCreatedDate < $currentPeriodStart) {
            return false;
        }

        return !Cache::get(BonusCacheKey::IS_IN_PROCESS->value, false);
    }
}

if (! function_exists('getCurrencyTypeLabel')) {
    function getCurrencyTypeLabel($currencyType): string
    {
        return ((int) $currencyType === TransactionCurrencyTypeEnum::CU->value ||
            (int) $currencyType === TransactionCurrencyTypeEnum::EXTERNAL->value) ?
            TransactionCurrencyTypeEnum::CU->label() :
            TransactionCurrencyTypeEnum::GFT->label();
    }
}

if (! function_exists('formatAddress')) {
    function formatAddress($setting): string
    {
        return implode(', ', array_filter([
            $setting?->street_name,
            $setting?->apartment,
            $setting?->floor,
        ]));
    }
}

if (! function_exists('calculateTotalToPay')) {
    function calculateTotalToPay($order, $roundValues): string
    {
        $currencyLabel = getCurrencyTypeLabel($order->order_payment_currency_type);

        $orderAmount = convertSiteCurrencyToEGP(
            $currencyLabel,
            $order->setting->local_country_id,
            $order->order_owing_amount
        );

        $shippingAmount = getLeftToPayForShipping($order, true);

        return convertToEasternArabic($roundValues($orderAmount + $shippingAmount));
    }
}

if (! function_exists('formatDateToEasternArabic')) {
    function formatDateToEasternArabic($date): string
    {
        return convertToEasternArabic(Carbon::parse($date)->format('Y/m/d'));
    }
}

if (! function_exists('translateMonth')) {
    function translateMonth($date): string
    {
        return translateMonthToArabic(Carbon::parse($date)->format('F'));
    }
}

if (! function_exists('formatContactNumber')) {
    function formatContactNumber($phoneNumber): string
    {
        return convertToEasternArabic($phoneNumber);
    }
}

if (! function_exists('calculateProductPrice')) {
    function calculateProductPrice($order, $priceCu, $priceGft): float
    {
        $currencyLabel = getCurrencyTypeLabel($order->order_payment_currency_type);

        $price = ((int) $order->order_payment_currency_type === TransactionCurrencyTypeEnum::CU->value ||
            (int) $order->order_payment_currency_type === TransactionCurrencyTypeEnum::EXTERNAL->value) ?
            $priceCu : $priceGft;

        return convertSiteCurrencyToEGP($currencyLabel, $order->setting->local_country_id, $price);
    }
}

if (! function_exists('calculateConvertedOrderAmount')) {
    function calculateConvertedOrderAmount($order): float
    {
        $currencyLabel = getCurrencyTypeLabel($order->order_payment_currency_type);
        $amount = ($currencyLabel === TransactionCurrencyTypeEnum::CU->label()) ?
            $order->order_amount :
            $order->order_amount_gft;

        return convertSiteCurrencyToEGP(
            $currencyLabel,
            $order->setting->local_country_id,
            $amount
        );
    }
}

if (! function_exists('calculateConvertedDeliveryAmount')) {
    function calculateConvertedDeliveryAmount($order): float
    {
        return convertSiteCurrencyToEGP(
            TransactionCurrencyTypeEnum::CU->label(),
            $order->setting->local_country_id,
            $order->combined_order_id ?
                getMainOrderDeliveryFee($order->combinedOrder, $order->id) :
                ($order->is_paid_for_delivery ? 0 : $order->shipping_owing_amount),
        );
    }
}

if (! function_exists('getConvertedCurrencyCode')) {
    function getConvertedCurrencyCode($localCountry): string
    {
        return $localCountry->currency_code ?? config('ecoway-conf.default_currency_code');
    }
}

if (! function_exists('isMainForCombine')) {
    function isMainForCombine(?object $combinedOrder, int $orderId): bool
    {
        return $combinedOrder?->main_order_id === $orderId;
    }
}

if (! function_exists('getMainOrderDeliveryFee')) {
    function getMainOrderDeliveryFee(?object $combinedOrder, int $orderId): float
    {
        if (! $combinedOrder) {
            return 0.0;
        }

        return $combinedOrder->main_order_id === $orderId
            ? (float) $combinedOrder->shipping_amount
            : 0.0;
    }
}

if (! function_exists('getOwingDeliveryFee')) {
    function getOwingDeliveryFee(object $order): float
    {
        if (isDeliveryPaid($order)) {
            return 0.0;
        }

        return $order->combined_order_id
            ? getMainOrderDeliveryFee($order->combinedOrder, $order->id)
            : (float) $order->shipping_owing_amount;
    }
}

if (! function_exists('getDeliveryPaidByWebsite')) {
    function getDeliveryPaidByWebsite(object $order): float
    {
        if (isDeliveryPaid($order)) {
            return $order->combined_order_id
                ? getMainOrderDeliveryFee($order->combinedOrder, $order->id)
                : (float) $order->shipping_amount;
        }

        return (float) $order->shipping_amount - (float) $order->shipping_owing_amount;
    }
}

if (! function_exists('isDeliveryPaid')) {
    function isDeliveryPaid(object $order): bool
    {
        return $order->is_paid_for_delivery
            || $order->combinedOrder?->is_paid_by_receiver_wallet
            || $order->combinedOrder?->is_paid_for_delivery;
    }
}

if (!function_exists('isValidForPaidDelivery')) {
    function isValidForPaidDelivery(object $order): bool
    {
        return !in_array($order->status, [
                OrderStatusEnum::CANCELED->value,
                OrderStatusEnum::DELIVERED->value,
            ], true)
            && !$order->is_paid_for_delivery
            && (float) $order->paid_for_shipping === 0.0
            && !$order->combined_order_id;
    }
}

if (!function_exists('isValidForPaidCombinedOrderDelivery')) {
    function isValidForPaidCombinedOrderDelivery(object $combinedOrder): bool
    {
        return !in_array($combinedOrder->status, [
                OrderStatusEnum::CANCELED->value,
                OrderStatusEnum::DELIVERED->value,
            ], true)
            && !$combinedOrder->is_paid_by_receiver_wallet
            && (float) $combinedOrder->shipping_amount !== 0.0
            && !$combinedOrder->is_paid_for_delivery;
    }
}

if (!function_exists('getLeftToPayForShipping')) {
    function getLeftToPayForShipping(object $order, bool $isNeedConvert = false): float
    {
        $isCombined = (bool) $order->combined_order_id;
        $isPaidByReceiver = $order->combinedOrder?->is_paid_by_receiver_wallet ?? false;
        $isPaidForDelivery = $order->combinedOrder?->is_paid_for_delivery ?? false;

        if ($isCombined && ($isPaidByReceiver || $isPaidForDelivery)) {
            return 0;
        }

        if ($isCombined) {
            $fee = getMainOrderDeliveryFee($order->combinedOrder, $order->id);
        } else {
            if ($order->is_paid_for_delivery || $isPaidByReceiver) {
                return 0;
            }

            $fee = (float) $order->shipping_owing_amount;
        }

        return $isNeedConvert
            ? convertSiteCurrencyToEGP(
                TransactionCurrencyTypeEnum::CU->label(),
                $order->setting->local_country_id,
                $fee
            )
            : $fee;
    }
}


if (! function_exists('getLeftToPayForCombinedOrderShipping')) {
    function getLeftToPayForCombinedOrderShipping(?object $combinedOrder): float
    {
        if (!$combinedOrder || $combinedOrder->is_paid_by_receiver_wallet || $combinedOrder->is_paid_for_delivery) {
            return 0;
        }

        return $combinedOrder->shipping_amount;
    }
}
