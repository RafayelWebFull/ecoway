<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Helpers\Helpers;
use App\Models\ProductCategory;
use App\Repository\ProductCategoryRepositoryInterface;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final class GetProductCategoriesFromLastDbCommand extends Command
{
    protected $signature = 'product-categories:get-from-last-db';

    protected $description = 'Get Product Categories from last db';

    public function __construct(
        private readonly Helpers $helpers,
        private readonly ProductCategoryRepositoryInterface $productCategoryRepository,
    )
    {
        parent::__construct();
    }

    public function handle(): int
    {
        try {
            $categories = DB::connection('old-db')->select("
                SELECT *
                FROM categories
                WHERE 1;
            ");

            DB::select("DELETE FROM product_categories WHERE 1");

            foreach ($categories as $key => $category) {
                $categoryData = [
                    'slug' => $this->helpers->generateSlug(new ProductCategory(), $category->name),
                    'is_active' => 1,
                    'priority_status' => $key,
                    'is_top' => $key === 1
                ];
                $productCategory = $this->productCategoryRepository->create($categoryData);

                $translationData = [
                    'product_category_id' => $productCategory->id,
                    'language_id' => 1,
                    'name' => $category->name
                ];
                $productCategory->translations()->create($translationData);
            }

            DB::select("SET FOREIGN_KEY_CHECKS=1;");


        } catch (\Exception $e) {
            Log::error($e->getMessage());
        }

        return 0;
    }
}
