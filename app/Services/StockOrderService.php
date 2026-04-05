<?php

namespace App\Services;

use App\Enums\BranchStockTypeEnum;
use App\Enums\StockOrderStatusEnum;
use App\Enums\StockTypeEnum;
use App\Formatters\Interfaces\GetStockOrderRequestFormatterInterface;
use App\Jobs\ExportStockOrderJob;
use App\Repository\StockOrderProductColorRepositoryInterface;
use App\Repository\StockOrderRepositoryInterface;
use App\Repository\StockRepositoryInterface;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

final readonly class StockOrderService
{
    public function __construct(
        private StockOrderRepositoryInterface $stockOrderRepository,
        private StockRepositoryInterface $stockRepository,
        private StockOrderProductColorRepositoryInterface $stockOrderProductColorRepository,
        private GetStockOrderRequestFormatterInterface $getStockOrderRequestFormatter,
        private StockService $stockService,
    ) {}

    public function createStockOrder(array $data)
    {
        try {
            $from = (int) $data['stock_type_from'];
            $to = (int) $data['stock_type_to'];
            $isReturned = $from !== StockTypeEnum::GENERAL->value;
            if($isReturned) {
                $userId = $from !== StockTypeEnum::STORE->value ? $from : null;
                $type = $userId ? StockTypeEnum::BRANCH->value : StockTypeEnum::STORE->value;
                $status = StockOrderStatusEnum::COMPLETED->value;
                DB::beginTransaction();
                $totalAmount = 0;
                $stockOrder = $this->stockOrderRepository->create([
                    'user_id' => $userId,
                    'is_return' => true,
                ]);
                foreach ($data['stocks'] as $stockData) {
                    $stock = $this->stockRepository->findSelectedStock($from, $stockData['product_color_id'], $userId);
                    $totalAmount += $stock->productColor->product->price_cu * $stockData['count'];
                    $stockOrder->stockOrderProductColors()->create([
                        'stock_order_id' => $stockOrder->id,
                        'stock_id' => $stock['id'],
                        'count' => $stockData['count'],
                    ]);
                    $stockTo = $this->stockRepository->firstWhere([
                        'product_color_id' => $stock->productColor->id,
                        'type' => StockTypeEnum::GENERAL->value,
                    ]);
                    if ($type === StockTypeEnum::STORE->value) {
                        $stock->count -= $stockData['count'];
                        $this->stockService->createTransactionForMove(
                            $stock->productColor->id,
                            $stockData['count'],
                            $stockTo->id,
                            $stock['id'],
                        );
                    }
                    else{
                        if ($stock->count <= $stockData['count']) {
                            $takenFromMain = $stock->count;
                            $stock->count = 0;

                            $leftCount = $stockData['count'] - $takenFromMain;

                            $reserveStock = $this->stockRepository->findWhereFirst([
                                'user_id' => $from,
                                'branch_stock_type' => BranchStockTypeEnum::PICKUP->value,
                                'product_color_id' => $stock->product_color_id,
                            ]);

                            $reserveStock->count -= $leftCount;

                            if ($takenFromMain > 0) {
                                $this->stockService->createTransactionForMove(
                                    $stock->productColor->id,
                                    $takenFromMain,
                                    $stockTo->id,
                                    $stock->id,
                                );
                            }

                            $this->stockService->createTransactionForMove(
                                $stock->productColor->id,
                                $leftCount,
                                $stockTo->id,
                                $reserveStock->id,
                            );

                            $reserveStock->save();
                        } else {
                            $stock->count -= $stockData['count'];

                            $this->stockService->createTransactionForMove(
                                $stock->productColor->id,
                                $stockData['count'],
                                $stockTo->id,
                                $stock->id,
                            );
                        }
                    }
                        $stock->save();
                        $this->addProductInStock(StockTypeEnum::GENERAL->value, $stock->productColor->id, $stockData['count']);
                }

                $stockOrder->status = $status;
                $stockOrder->total_amount = $totalAmount;
                $stockOrder->save();

                DB::commit();
                return $stockOrder;
            }
            else{
                $userId = $to !== StockTypeEnum::STORE->value ? $to : null;
                $type = $userId ? StockTypeEnum::BRANCH->value : StockTypeEnum::STORE->value;
                $status = $userId ? StockOrderStatusEnum::NEW->value : StockOrderStatusEnum::COMPLETED->value;

                DB::beginTransaction();
                $totalAmount = 0;
                $stockOrder = $this->stockOrderRepository->create([
                    'user_id' => $userId,
                ]);

                foreach ($data['stocks'] as $stockData) {
                    $stock = $this->stockRepository->find($stockData['stock_id']);
                    $totalAmount += $stock->productColor->product->price_cu * $stockData['count'];
                    $stockOrder->stockOrderProductColors()->create([
                        'stock_order_id' => $stockOrder->id,
                        'stock_id' => $stockData['stock_id'],
                        'count' => $stockData['count'],
                    ]);
                    $stock->count -= $stockData['count'];
                    $stock->save();

                    if ($type === StockTypeEnum::STORE->value) {
                        $this->addProductInStock($type, $stock->productColor->id, $stockData['count']);

                        $stockTo = $this->stockRepository->firstWhere([
                            'product_color_id' => $stock->productColor->id,
                            'type' => StockTypeEnum::STORE->value,
                        ]);

                        $this->stockService->createTransactionForMove(
                            $stock->productColor->id,
                            $stockData['count'],
                            $stockTo->id,
                            $stockData['stock_id'],
                        );
                    }
                }

                $stockOrder->status = $status;
                $stockOrder->total_amount = $totalAmount;
                $stockOrder->save();

                DB::commit();
                return $stockOrder;
            }


        } catch (Exception $e) {
            DB::rollback();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getStockOrders(array $filters): false|LengthAwarePaginator
    {
        try {
            $formatedFilters = ($this->getStockOrderRequestFormatter)($filters);

            return $this->stockOrderRepository->getStockOrders($formatedFilters);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function exportStockOrders(array $filters): bool
    {
        try {
            $formattedFilters = ($this->getStockOrderRequestFormatter)($filters);
            $user = auth()->user();
            dispatch(new ExportStockOrderJob($formattedFilters, $user))->onQueue('export');

            return true;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function cancelOrder(int $stockOrderId): int
    {
        try {
            $stockOrder = $this->stockOrderRepository->find($stockOrderId);
            if ($stockOrder->status !== StockOrderStatusEnum::RETURNED->value) {
                return ResponseAlias::HTTP_CONFLICT;
            }
            DB::beginTransaction();

            foreach ($stockOrder->stockOrderProductColors as $stockOrderProductColor) {
                $stock = $this->stockRepository->find($stockOrderProductColor->stock_id);
                $stock->count += $stockOrderProductColor['count'];
                $stock->save();
            }

            $stockOrder->status = StockOrderStatusEnum::CANCELLED;
            $stockOrder->save();
            DB::commit();

            return ResponseAlias::HTTP_OK;
        } catch (Exception $e) {
            DB::rollback();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return ResponseAlias::HTTP_BAD_REQUEST;
    }

    public function getSingleStockOrder(int $stockOrderId, array $data): object|false
    {
        try {
            $languageCode = $data['language_code'] ?? null;

            return $this->stockOrderRepository->getSingleStockOrder($stockOrderId, $languageCode);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function updateStockOrder(int $stockOrderId, array $data)
    {
        try {
            $userId = $data['is_for_store'] ?? false ? null : $data['user_id'] ?? null;
            $totalAmount = 0;

            DB::beginTransaction();

            $stockOrder = $this->stockOrderRepository->find($stockOrderId);
            if (isset($data['user_id']) || ($data['is_for_store'] ?? false)) {
                $stockOrder->update(['user_id' => $userId]);
            }

            foreach ($data['stocks'] as $stockData) {
                $stockOrderProductColor = $this->stockOrderProductColorRepository
                    ->getStockOrderProductColor($stockOrder->id, $stockData['stock_id']);
                $stock = $this->stockRepository->find($stockData['stock_id']);

                $differenceCount = $stockData['count'] - ($stockOrderProductColor->count ?? 0);
                if ($differenceCount !== 0) {
                    $stock->count -= $differenceCount;
                    $totalAmount += $stock->productColor->product->price_cu * $differenceCount;
                }

                if ($stockOrderProductColor) {
                    $stockOrderProductColor->count = $stockData['count'];
                    $stockOrderProductColor->save();
                } else {
                    $stockOrder->stockOrderProductColors()->create([
                        'stock_order_id' => $stockOrder->id,
                        'stock_id' => $stockData['stock_id'],
                        'count' => $stockData['count'],
                    ]);
                }
                $stock->save();
            }

            if (isset($data['deleted_stocks'])) {
                foreach ($data['deleted_stocks'] as $stockOrderProductColorId) {
                    $stockOrderProductColor = $this->stockOrderProductColorRepository
                        ->getStockOrderProductColor($stockOrder->id, $stockOrderProductColorId);
                    if ($stockOrderProductColor) {
                        $stock = $this->stockRepository->find($stockOrderProductColorId);
                        $stock->count += $stockOrderProductColor->count;
                        $totalAmount -= $stock->productColor->product->price_cu * $stockOrderProductColor->count;
                        $stock->save();
                        $stockOrderProductColor->delete();
                    }
                }
            }

            $stockOrder->status = StockOrderStatusEnum::NEW->value;

            if ($totalAmount) {
                $stockOrder->total_amount += $totalAmount;
                $stockOrder->save();
            }

            DB::commit();

            return $stockOrder;
        } catch (Exception $e) {
            DB::rollback();
            Log::error('error', ['message' => $e->getMessage()]);
        }

        return false;
    }

    private function addProductInStock(int $type, int $productColorId, int $count): void
    {
        $this->stockRepository->updateOrCreate(
            [
                'type' => $type,
                'product_color_id' => $productColorId,
            ],
            [
                'count' => DB::raw('count+'.$count),
            ]
        );
    }

    public function getBranchStockOrders(array $filters): false|LengthAwarePaginator
    {
        try {
            $formatedFilters = ($this->getStockOrderRequestFormatter)($filters);
            $formatedFilters->userId = auth()->id();

            return $this->stockOrderRepository->getStockOrders($formatedFilters);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function changeStockOrderStatusByBranch(array $validated): bool
    {
        try {
            $branchId = auth()->id();
            $stockId = $validated['stock_order_id'];
            $status = $validated['status'];

            $stockOrder = $this->stockOrderRepository->find($stockId);

            if (
                $stockOrder->status !== StockOrderStatusEnum::NEW->value ||
                $stockOrder->user_id !== $branchId
            ) {
                return false;
            }

            DB::beginTransaction();
            $stockOrder->status = $status;
            $stockOrder->save();

            if ((int) $status === StockOrderStatusEnum::COMPLETED->value) {
                $this->updateBranchStock($branchId, $stockOrder->stockOrderProductColors);
            }

            DB::commit();

            return true;
        } catch (Exception $e) {
            DB::rollback();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    private function updateBranchStock(int $branchId, object $stockOrderProductColors): void
    {
        foreach ($stockOrderProductColors as $stockOrderProductColor) {
            $productColorId = $stockOrderProductColor->stock->productColor->id;
            $count = $stockOrderProductColor->count;
            $stockId = $stockOrderProductColor->stock_id;

            $stockTo = $this->stockRepository->firstWhere([
                'user_id' => $branchId,
                'product_color_id' => $productColorId,
                'branch_stock_type' => BranchStockTypeEnum::MAIN->value,
                'type' => StockTypeEnum::BRANCH->value,
            ]);

            if ($stockTo) {
                $stockTo->increment('count', $count);
            } else {
                $stockTo = $this->stockRepository->create([
                    'user_id' => $branchId,
                    'product_color_id' => $productColorId,
                    'branch_stock_type' => BranchStockTypeEnum::MAIN->value,
                    'type' => StockTypeEnum::BRANCH->value,
                    'count' => $count,
                ]);
            }

            $this->stockService->createTransactionForMove(
                $productColorId,
                $count,
                $stockTo->id,
                $stockId
            );
        }
    }

    public function getBranchSingleStockOrder(int $stockOrderId, array $filters): object|false
    {
        try {
            $languageCode = $filters['language_code'] ?? null;

            return $this->stockOrderRepository->getSingleStockOrder($stockOrderId, $languageCode);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function exportBranchStockOrders(array $filters): bool
    {
        try {
            $formattedFilters = ($this->getStockOrderRequestFormatter)($filters);
            $user = auth()->user();
            $formattedFilters->userId = $user->id;

            dispatch(new ExportStockOrderJob($formattedFilters, $user))->onQueue('export');

            return true;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }
}
