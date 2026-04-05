<?php

declare(strict_types=1);

namespace App\Repository\Eloquent;

use App\Models\Invoice;
use App\Repository\InvoiceRepositoryInterface;

final class InvoiceRepository extends BaseRepository implements InvoiceRepositoryInterface
{
    public function __construct(
        Invoice $model
    ) {
        parent::__construct($model);
    }

    public function getSingleInvoice(int $orderId, string $languageCode): object
    {
        return $this->model
            ->where('order_id', $orderId)
            ->with([
                'order' => function ($query) use ($languageCode) {
                    $query->with([
                        'orderLogs' => function ($query) use ($languageCode) {
                            $query->with([
                                'productColor' => function ($query) use ($languageCode) {
                                    $query->withTrashed()->with([
                                        'translations' => function ($query) use ($languageCode) {
                                            $query->when($languageCode, function ($query) use ($languageCode) {
                                                $query->whereHas('language', function ($query) use ($languageCode) {
                                                    $query->where('locale', $languageCode);
                                                });
                                            });
                                        },
                                    ]);
                                },
                            ]);
                        },
                        'setting',
                        'productColorTranslationHistories' => function ($query) use ($languageCode) {
                            $query->whereHas('language', function ($query) use ($languageCode) {
                                $query->where('locale', $languageCode);
                            });
                        },
                        'products' => function ($query) {
                            $query->withTrashed()->with([
                                'productColor' => function ($query) {
                                    $query->withTrashed();
                                }
                            ]);
                        }
                    ]);
                },
                'user',
            ])->first();
    }

    public function getGroupInvoice(int $combinedOrderId): object
    {
        return $this->model
            ->where('combined_order_id', $combinedOrderId)
            ->with([
                'invoices' => function ($query) {
                    $query->with([
                        'order' => function ($query) {
                            $query->with([
                                'orderLogs',
                            ]);
                        },
                    ]);
                },
                'user',
            ])
            ->first();
    }
}
