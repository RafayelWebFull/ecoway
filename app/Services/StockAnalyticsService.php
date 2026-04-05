<?php

namespace App\Services;

use App\Formatters\Interfaces\GetStockAnalyticsRequestFormatterInterface;
use App\Jobs\ExportStockAnalyticsJob;
use App\Jobs\ExportStockAnalyticsWithCurrencyJob;
use App\Repository\LanguageRepositoryInterface;
use App\Repository\OrderProductColorLogRepositoryInterface;
use App\Repository\OrderRepositoryInterface;
use App\Repository\ProductColorRepositoryInterface;
use App\Repository\UserRepositoryInterface;
use App\Traits\TransformAnalyticsCollectionTrait;
use Exception;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

final readonly class StockAnalyticsService
{
    use TransformAnalyticsCollectionTrait;

    public function __construct(
        private ProductColorRepositoryInterface $productColorRepository,
        private UserRepositoryInterface $userRepository,
        private OrderRepositoryInterface $orderRepository,
        private GetStockAnalyticsRequestFormatterInterface $getStockAnalyticsRequestFormatter,
        private OrderProductColorLogRepositoryInterface $orderProductColorLogRepository,
        private LanguageRepositoryInterface $languageRepository,
    ) {}


    public function getStockAnalytics(array $filters): false|JsonResponse
    {
        try {
            $formatedFilters = ($this->getStockAnalyticsRequestFormatter)($filters);

            // Step 1: Fetch paginated ProductColors with orderProductColorLogs
            $products = $this->productColorRepository->getProductsForStockAnalytics($formatedFilters);
            $collection = $products->getCollection();

            // Step 2: Extract and flatten all logs
            $logs = $collection->pluck('orderProductColorLog')->flatten();

            // Step 3: Get unique non-null order_ids
            $orderIds = $logs->pluck('order_id')
                ->filter()
                ->unique()
                ->values();

            // Step 4: Chunked fetch of orders
            $orders = collect();
            $orderIds->chunk(5000)->each(function ($chunk) use (&$orders) {
                $orders = $orders->merge(
                    $this->orderRepository->newQuery()
                        ->select(['id', 'warehouse_id', 'status'])
                        ->whereIn('id', $chunk)
                        ->get()
                );
            });

            $orders = $orders->keyBy('id');

            // Step 5: Attach orders back to logs
            $logs->each(function ($log) use ($orders) {
                if ($log->order_id && $orders->has($log->order_id)) {
                    $log->setRelation('order', $orders->get($log->order_id));
                }
            });

            $missingCount = $logs
                ->filter(fn($log) => $log->order_id && !$log->relationLoaded('order'))
                ->count();

            if ($missingCount > 0) {
                Log::warning('StockAnalytics: Some logs missing order relation', [
                    'missing_count' => $missingCount,
                ]);
            }

            // Step 6: Transform and return
            $transformed = $this->transformAnalyticsData($products);
            return response()->json($transformed);

        } catch (Exception $e) {
            Log::error('Stock Analytics Error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        }

        return false;
    }

    public function transformAnalyticsData(LengthAwarePaginator $paginator): LengthAwarePaginator
    {
        $transformed = $this->transformAnalyticsCollection($paginator->getCollection());

        return new LengthAwarePaginator(
            $transformed,
            $paginator->total(),
            $paginator->perPage(),
            $paginator->currentPage(),
            ['path' => LengthAwarePaginator::resolveCurrentPath()]
        );
    }

    public function exportStockAnalytics(array $filters): bool
    {
        try {
            $formattedFilters = ($this->getStockAnalyticsRequestFormatter)($filters);
            $user = auth()->user();
            dispatch(new ExportStockAnalyticsJob($formattedFilters, $user))->onQueue('export');

            return true;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getStockAnalyticsWithCurrency(array $filters): false|LengthAwarePaginator
    {
        try {
            $formatedFilters = ($this->getStockAnalyticsRequestFormatter)($filters);
            $perPage = $formatedFilters->getPerPage() ?: config('paginationCounts.defaultLimit');
            $currentPage = LengthAwarePaginator::resolveCurrentPage();
            $languageCode = $formatedFilters->getLanguageCode();
            $languageId = $this->languageRepository->firstWhere(['locale' => $languageCode])->id;

            $productsData = $this->orderProductColorLogRepository->getStockAnalyticsWithCurrency($formatedFilters, $languageId);

            return new LengthAwarePaginator(
                $productsData['data'],
                $productsData['total'],
                $perPage,
                $currentPage,
                ['path' => LengthAwarePaginator::resolveCurrentPath()]
            );

        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function exportStockAnalyticsWithCurrency(array $filters): bool
    {
        try {
            $formattedFilters = ($this->getStockAnalyticsRequestFormatter)($filters);
            $user = auth()->user();
            dispatch(new ExportStockAnalyticsWithCurrencyJob($formattedFilters, $user))->onQueue('export');

            return true;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }
}
