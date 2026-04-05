<?php

namespace App\Services;

use App\Enums\ReturnProductOrderStatusEnum;
use App\Enums\StockTypeEnum;
use App\Formatters\Interfaces\GetReturnProductOrderRequestFormatterInterface;
use App\Repository\ReturnProductOrderRepositoryInterface;
use App\Repository\StockRepositoryInterface;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final readonly class ReturnProductOrderService
{
    public function __construct(
        private ReturnProductOrderRepositoryInterface $returnProductOrderRepository,
        private GetReturnProductOrderRequestFormatterInterface $getReturnProductOrderRequestFormatter,
        private StockRepositoryInterface $stockRepository,
    ) {}

    public function create(array $validatedData): object|false
    {
        try {
            return DB::transaction(function () use ($validatedData) {
                $branchId = auth()->id();
                $stocks = $validatedData['stocks'];

                $returnProductOrder = $this->returnProductOrderRepository->create([
                    'branch_id' => $branchId,
                    'status' => ReturnProductOrderStatusEnum::NEW->value,
                ]);

                foreach ($stocks as $stock) {
                    $returnProductOrder->returnProductColors()->create([
                        'stock_id' => $stock['stock_id'],
                        'quantity' => $stock['quantity'],
                    ]);
                }

                return $returnProductOrder;
            });
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function index(array $filters): object|false
    {
        try {
            $formatedFilters = ($this->getReturnProductOrderRequestFormatter)($filters);
            $branchId = auth()->id();

            return $this->returnProductOrderRepository->getBranchReturnProductOrders($formatedFilters, $branchId);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getReturnProductOrders(array $filters): false|LengthAwarePaginator
    {
        try {
            $formatedFilters = ($this->getReturnProductOrderRequestFormatter)($filters);

            return $this->returnProductOrderRepository->getReturnProductOrders($formatedFilters);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function changeStatusForRole(array $validatedData): object|false
    {
        try {
            return DB::transaction(function () use ($validatedData) {
                $returnOrderId = $validatedData['return_product_order_id'];
                $status = $validatedData['status'];

                $returnProductOrder = $this->returnProductOrderRepository->find($returnOrderId);

                if ($returnProductOrder->status !== ReturnProductOrderStatusEnum::NEW->value) {
                    return false;
                }

                $returnProductOrder->status = $status;
                $returnProductOrder->save();

                if ((int) $status !== ReturnProductOrderStatusEnum::CANCELLED->value) {
                    $this->updateBranchStock($returnProductOrder->returnProductColors, $status);
                }

                return $returnProductOrder;
            });
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    private function updateBranchStock(object $returnProductColors, int $status): void
    {
        foreach ($returnProductColors as $returnProductColor) {
            $returnProductColor->stock->update([
                'count' => DB::raw('count - '.$returnProductColor->quantity),
            ]);

            $stockTypes = [
                ReturnProductOrderStatusEnum::COMPLETED_GENERAL->value => StockTypeEnum::GENERAL->value,
                ReturnProductOrderStatusEnum::COMPLETED_SERVICE->value => StockTypeEnum::SERVICE->value,
                ReturnProductOrderStatusEnum::COMPLETED_DEFECT->value => StockTypeEnum::DEFECT->value,
            ];

            if (isset($stockTypes[$status])) {
                $this->stockRepository->updateOrCreate(
                    [
                        'type' => $stockTypes[$status],
                        'product_color_id' => $returnProductColor->stock->product_color_id,
                    ],
                    [
                        'count' => DB::raw('count + '.$returnProductColor->quantity),
                    ]
                );
            }
        }
    }
}
