<?php

namespace App\Repository\Eloquent;

use App\Enums\OrderStatusEnum;
use App\Formatters\Interfaces\GetStockAnalyticsRequestFormatterInterface;
use App\Models\OrderProductColorLog;
use App\Repository\OrderProductColorLogRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

final class OrderProductColorLogRepository extends BaseRepository implements OrderProductColorLogRepositoryInterface
{
    public function __construct(
        OrderProductColorLog $model
    ) {
        parent::__construct($model);
    }

    public function updateOrderProducts(array $data): void
    {
        foreach ($data as $productColorId => $quantity) {
            $this->model->where('product_color_id', $productColorId)->update(['quantity' => $quantity]);
        }
    }

    public function deleteProductColors(array $data, int $orderId): void
    {
        $this->model->where('order_id', $orderId)->whereIn('product_color_id', $data)->delete();
    }

    public function getOrderAmount(int $orderId): float
    {
        $response = $this->model->where('order_id', $orderId)
                                ->select(DB::raw('SUM(price_cu * quantity) as total_amount'))
                                ->first();
        return $response->total_amount;
    }

    public function getOrderPoint(int $orderId): float
    {
        $response = $this->model->where('order_id', $orderId)
                                ->select(DB::raw('SUM(point * quantity) as total_point'))
                                ->first();
        return $response->total_point;
    }

    public function getStockAnalyticsWithCurrencyForExport(GetStockAnalyticsRequestFormatterInterface $filters, int $languageId): array
    {
        ['sql' => $sql, 'bindings' => $bindings] = $this->buildStockAnalyticsQuery($filters, $languageId);
        return DB::select($sql, $bindings);
    }

    public function buildStockAnalyticsWhereClause(GetStockAnalyticsRequestFormatterInterface $filters): array
    {
        $whereClauses = ["opcl.deleted_at IS NULL", "o.deleted_at IS NULL"];
        $bindings = [];

        if ($filters->getStartDate() && $filters->getEndDate()) {
            $whereClauses[] = "o.created_at BETWEEN ? AND ?";
            $bindings[] = $filters->getStartDate();
            $bindings[] = $filters->getEndDate();
        }

        $productIds = $filters->getProducts();
        if (!empty($productIds)) {
            $placeholders = implode(',', array_fill(0, count($productIds), '?'));
            $whereClauses[] = "pc.id IN ($placeholders)";
            $bindings = array_merge($bindings, $productIds);
        }

        $brandIds = $filters->getBrands();
        if (!empty($brandIds)) {
            $placeholders = implode(',', array_fill(0, count($brandIds), '?'));
            $whereClauses[] = "p.brand_id IN ($placeholders)";
            $bindings = array_merge($bindings, $brandIds);
        }

        $warehouseId = $filters->getWarehouseId();
        if (!is_null($warehouseId)) {
            if ($warehouseId == -1) {
                $whereClauses[] = "o.warehouse_id IS NULL";
            } else {
                $whereClauses[] = "o.warehouse_id = ?";
                $bindings[] = $warehouseId;
            }
        }

        return [
            'whereClause' => implode(' AND ', $whereClauses),
            'bindings' => $bindings,
        ];
    }

    public function buildStockAnalyticsQuery(
        GetStockAnalyticsRequestFormatterInterface $filters,
        int                                        $languageId
    ): array
    {
        ['whereClause' => $whereClause, 'bindings' => $filterBindings] = $this->buildStockAnalyticsWhereClause($filters);

        $whereClause .= " AND o.status != ?";
        $filterBindings[] = OrderStatusEnum::CANCELED->value;

        $bindings = [$languageId, $languageId, $languageId];
        $bindings = array_merge($bindings, $filterBindings);

        $sql = "
            SELECT
                COALESCE(u.name, 'STORE') AS branch_name,
                COALESCE(pct.color_name, pc.code) AS product_color_name,
                COALESCE(pt.name, 'Unnamed') AS product_name,
                COALESCE(bt.name, 'Unknown') AS brand_name,
                pc.code AS product_color_code,
                SUM(opcl.quantity) AS total_sold,
                SUM(CASE WHEN o.order_payment_currency_type != 1 THEN opcl.quantity ELSE 0 END) AS cu_count,
                SUM(CASE WHEN o.order_payment_currency_type = 1 THEN opcl.quantity ELSE 0 END) AS gft_count
            FROM order_product_color_logs opcl
            INNER JOIN orders o ON o.id = opcl.order_id
            INNER JOIN product_colors pc ON pc.id = opcl.product_color_id
            INNER JOIN products p ON p.id = pc.product_id
            LEFT JOIN brands b ON b.id = p.brand_id
            LEFT JOIN brand_translations bt ON bt.brand_id = b.id
                AND bt.deleted_at IS NULL
                AND bt.language_id = ?
            LEFT JOIN product_color_translations pct ON pct.product_color_id = pc.id
                AND pct.deleted_at IS NULL
                AND pct.language_id = ?
            LEFT JOIN product_translations pt ON pt.product_id = p.id
                AND pt.deleted_at IS NULL
                AND pt.language_id = ?
            LEFT JOIN users u ON u.id = o.warehouse_id
            WHERE $whereClause
            GROUP BY branch_name, product_color_name, brand_name, product_color_code
            ORDER BY branch_name ASC, brand_name ASC, product_color_name ASC, product_color_code ASC
    ";

        return compact('sql', 'bindings');
    }

    public function getStockAnalyticsWithCurrency(GetStockAnalyticsRequestFormatterInterface $filters, int $languageId): array
    {
        $perPage = $filters->getPerPage() ?: config('paginationCounts.defaultLimit');
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $offset = ($currentPage - 1) * $perPage;

        ['sql' => $baseSql, 'bindings' => $bindings] = $this->buildStockAnalyticsQuery($filters, $languageId);
        $paginatedSql = $baseSql . " LIMIT $perPage OFFSET $offset";

        ['whereClause' => $whereClause, 'bindings' => $countBindings] = $this->buildStockAnalyticsWhereClause($filters);

        $countSql = "
            SELECT COUNT(*) AS total FROM (
                SELECT 1
                FROM order_product_color_logs opcl
                INNER JOIN orders o ON o.id = opcl.order_id
                INNER JOIN product_colors pc ON pc.id = opcl.product_color_id
                INNER JOIN products p ON p.id = pc.product_id
                LEFT JOIN users u ON u.id = o.warehouse_id
                WHERE $whereClause
                GROUP BY u.name, pc.code, p.brand_id
            ) AS sub
    ";

        $total = DB::selectOne($countSql, $countBindings)->total;

        return [
            'data' => collect(DB::select($paginatedSql, $bindings)),
            'total' => $total,
        ];
    }

}
