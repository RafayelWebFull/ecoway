<?php

namespace App\Services;

use App\Enums\BranchStockTypeEnum;
use App\Enums\StockTypeEnum;
use App\Formatters\Interfaces\GeneralStockTransactionRequestFormatterInterface;
use App\Formatters\Interfaces\GetAllProductsForBranchRequestFormatterInterface;
use App\Formatters\Interfaces\GetBranchStockBalanceRequestFormatterInterface;
use App\Formatters\Interfaces\GetProductFromBranchStockRequestFormatterInterface;
use App\Formatters\Interfaces\GetProductsFromGeneralRequestFormatterInterface;
use App\Jobs\ExportBranchStockBalanceJob;
use App\Jobs\ExportGeneralStockTransactionJob;
use App\Jobs\ExportProductsFromBranchStockJob;
use App\Repository\ProductRepositoryInterface;
use App\Repository\ProductStockTransactionRepositoryInterface;
use App\Repository\StockRepositoryInterface;
use App\Repository\UserRepositoryInterface;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final readonly class StockService
{
    public function __construct(
        private StockRepositoryInterface $stockRepository,
        private GetProductsFromGeneralRequestFormatterInterface $getProductsFromGeneralRequestFormatter,
        private ProductStockTransactionRepositoryInterface $productStockTransactionRepository,
        private GeneralStockTransactionRequestFormatterInterface $generalStockTransactionRequestFormatter,
        private GetBranchStockBalanceRequestFormatterInterface $getBranchStockBalanceRequestFormatter,
        private GetAllProductsForBranchRequestFormatterInterface $getAllProductsForBranchRequestFormatter,
        private GetProductFromBranchStockRequestFormatterInterface $getProductFromBranchStockRequestFormatter,
        private UserRepositoryInterface $userRepository,
        private ProductRepositoryInterface $productRepository,
    ) {}

    public function getProductsFromGeneral(array $filters): false|LengthAwarePaginator
    {
        try {
            $formatedFilters = ($this->getProductsFromGeneralRequestFormatter)($filters);

            return $this->stockRepository->getProductsFromGeneral($formatedFilters);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function moveProductAnotherStock(array $data): bool
    {
        try {
            $productColorId = $data['product_color_id'];
            $userId = $data['user_id'] ?? null;
            $typeFrom = $data['type_from'] ?? null;
            $typeTo = $data['type_to'];
            $count = $data['count'];
            DB::beginTransaction();
            $stockTo = $this->loadProductToStock($productColorId, $typeTo, $count, $userId);
            $stockFrom = null;
            if ($typeFrom !== null) {
                $stockFrom = $this->unloadProductFromStock($productColorId, $typeFrom, $count);
            }
            $this->createTransactionForMove($productColorId, $count, $stockTo->id, $stockFrom->id ?? null);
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

    private function loadProductToStock(int $productColorId, int $typeTo, int $count, ?int $userId = null): object
    {
        return $this->stockRepository->updateOrCreate(
            [
                'product_color_id' => $productColorId,
                'type' => $typeTo,
            ],
            [
                'product_color_id' => $productColorId,
                'user_id' => $userId,
                'type' => $typeTo,
                'count' => DB::raw('count + '.$count),
            ]
        );
    }

    private function unloadProductFromStock(int $productColorId, int $typeFrom, int $count): object
    {
        $stockFrom = $this->stockRepository->firstWhere([
            'product_color_id' => $productColorId,
            'type' => $typeFrom,
        ]);
        $stockFrom->update([
            'count' => DB::raw('count - '.$count),
        ]);

        return $stockFrom;
    }

    public function createTransactionForMove(
        int $productColorId,
        int $count,
        int $stockToId,
        ?int $stockFromId
    ): void {
        $this->productStockTransactionRepository->create([
            'product_color_id' => $productColorId,
            'stock_id_to' => $stockToId,
            'stock_id_from' => $stockFromId,
            'count' => $count,
        ]);
    }

    public function getGeneralStockTransactions(array $filters): false|LengthAwarePaginator
    {
        try {
            $formatedFilters = ($this->generalStockTransactionRequestFormatter)($filters);

            return $this->productStockTransactionRepository->getGeneralStockTransactions($formatedFilters);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function unloadItemFromStock(array $data): bool
    {
        try {
            $productColorId = $data['product_color_id'];
            $type = $data['type'];
            $count = $data['count'];
            $stock = $this->stockRepository->firstWhere([
                'product_color_id' => $productColorId,
                'type' => $type,
            ]);
            DB::beginTransaction();
            $stock->update([
                'count' => DB::raw('count - '.$count),
            ]);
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

    public function exportGeneralStockTransactions(array $filters): bool
    {
        try {
            $formattedFilters = ($this->generalStockTransactionRequestFormatter)($filters);
            $user = auth()->user();
            dispatch(new ExportGeneralStockTransactionJob($formattedFilters, $user))->onQueue('export');

            return true;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getProductsForStockOrder(array $filters): object|false
    {
        try {
            $languageCode = $filters['language_code'];
            $numberOrName = $filters['product_code_or_name'];
            return $this->stockRepository->getProductsForStockOrder($languageCode, $numberOrName);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getProductsForBranchOrder(array $filters): object|false
    {
        try {
            $branchId = auth()->id();
            $languageCode = $filters['language_code'];
            $productCodeOrName = $filters['product_code_or_name'];
            $branchStockType = $filters['branch_stock_type'];
            $orderUserId = $filters['user_id'];
            $orderUser = $this->userRepository->find($orderUserId);

            return $this->stockRepository->getProductsForBranchOrder($branchId, $languageCode, $productCodeOrName, $branchStockType, $orderUser);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getBranchStockBalances(array $filters): false|LengthAwarePaginator
    {
        try {
            $branchId = auth()->id();
            $formattedFilters = ($this->getBranchStockBalanceRequestFormatter)($filters);

            return $this->stockRepository->getBranchStockBalances($formattedFilters, $branchId);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function updateBranchStockBalanceCount(array $filters): bool
    {
        try {
            $branchId = auth()->id();
            $productColorId = $filters['product_id'];
            $branchStockTypeTo = (int) $filters['branch_stock_type_to'];
            $count = (int) $filters['count'];

            $branchStockTypeFrom = ($branchStockTypeTo === BranchStockTypeEnum::MAIN->value)
                ? BranchStockTypeEnum::PICKUP->value
                : BranchStockTypeEnum::MAIN->value;

            return DB::transaction(function () use ($branchId, $productColorId, $branchStockTypeFrom, $branchStockTypeTo, $count) {
                $branchFromStock = $this->stockRepository->firstWhere([
                    'user_id' => $branchId,
                    'product_color_id' => $productColorId,
                    'branch_stock_type' => $branchStockTypeFrom,
                ]);

                if (! $branchFromStock || $branchFromStock->count < $count) {
                    return false;
                }

                $branchFromStock->decrement('count', $count);

                $this->stockRepository->updateOrCreate(
                    [
                        'user_id' => $branchId,
                        'product_color_id' => $productColorId,
                        'branch_stock_type' => $branchStockTypeTo,
                        'type' => StockTypeEnum::BRANCH->value,
                    ],
                    [
                        'count' => DB::raw("count + {$count}"),
                    ]
                );

                return true;
            });
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function exportBranchStockBalances(mixed $filters): bool
    {
        try {
            $user = auth()->user();
            $formattedFilters = ($this->getBranchStockBalanceRequestFormatter)($filters);
            dispatch(new ExportBranchStockBalanceJob($formattedFilters, $user))->onQueue('export');

            return true;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getAllProductsForBranchOrder(array $filters): object|false
    {
        try {
            $branchId = auth()->id();
            $formattedFilters = ($this->getAllProductsForBranchRequestFormatter)($filters);

            return $this->productRepository->getAllProductsForBranchOrder($formattedFilters, $branchId);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getProductsFromBranchStock(array $filters): false|LengthAwarePaginator
    {
        try {
            $formattedFilters = ($this->getProductFromBranchStockRequestFormatter)($filters);

            return $this->stockRepository->getProductsFromBranchStock($formattedFilters);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function exportProductsFromBranchStock(array $filters): bool
    {
        try {
            $user = auth()->user();
            $formattedFilters = ($this->getProductFromBranchStockRequestFormatter)($filters);
            dispatch(new ExportProductsFromBranchStockJob($formattedFilters, $user))->onQueue('export');

            return true;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }
}
