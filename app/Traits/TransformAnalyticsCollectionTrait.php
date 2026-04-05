<?php

namespace App\Traits;

use App\Enums\OrderStatusEnum;
use Illuminate\Support\Collection;

trait TransformAnalyticsCollectionTrait
{
    public function transformAnalyticsCollection(Collection $productColors): Collection
    {
        return $productColors->map(function ($productColor) {
            $productColorName = optional($productColor->translations->first())->color_name ?? $productColor->code;
            $productName = optional($productColor->product->translations->first())->name ?? 'N/A';
            $brandName = optional($productColor->product->brand->translations->first())->name ?? 'Unknown';

            $branches = [];
            $totalSold = 0;

            foreach ($productColor->orderProductColorLog as $log) {
                $order = $log->order;

                if (!$order || $order->status === OrderStatusEnum::CANCELED->value) {
                    continue;
                }

                $warehouseId = $order->warehouse_id;
                $key = $warehouseId ?? '-1';

                $branches[$key] = ($branches[$key] ?? 0) + $log->quantity;
                $totalSold += $log->quantity;
            }

            return [
                    'product_color_id' => $productColor->id,
                    'product_color_code' => $productColor->code,
                    'product_color_name' => $productColorName,
                    'product_name' => $productName,
                    'brand_name' => $brandName,
                    'total_sold' => $totalSold,
                ] + $branches;
        });
    }

    public function transformAnalyticsWithCurrencyCollection(Collection $productColors): Collection
    {
        return $productColors->map(function ($productColor) {
            $productColorName = optional($productColor->translations->first())->color_name ?? $productColor->code;
            $productName = optional($productColor->product->translations->first())->name ?? 'N/A';
            $brandName = optional($productColor->product->brand->translations->first())->name ?? 'Unknown';

            $branches = [];
            $totalSold = 0;

            foreach ($productColor->orderProductColorLog as $log) {
                $warehouseId = optional($log->order)->warehouse_id;
                $key = $warehouseId ?? '-1';

                $branches[$key] = ($branches[$key] ?? 0) + $log->quantity;
                $totalSold += $log->quantity;
            }

            return [
                    'product_color_id' => $productColor->id,
                    'product_color_code' => $productColor->code,
                    'product_color_name' => $productColorName,
                    'product_name' => $productName,
                    'brand_name' => $brandName,
                    'total_sold' => $totalSold,
                ] + $branches;
        });
    }
}
