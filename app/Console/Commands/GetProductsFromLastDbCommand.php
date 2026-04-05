<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\StockTypeEnum;
use App\Helpers\Helpers;
use App\Models\File;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductColor;
use App\Models\ProductColorTranslation;
use App\Models\Stock;
use App\Repository\ProductRepositoryInterface;
use App\Services\ProductService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

final class GetProductsFromLastDbCommand extends Command
{
    protected $signature = 'products:get-from-last-db';

    protected $description = 'Get Products From Last db';

    public function __construct(
        private readonly ProductRepositoryInterface $productRepository
    )
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $oldProductProcessedIds = [];

        try {
            $products = DB::connection('old-db')->select("
                SELECT *
                FROM products
                WHERE article REGEXP '^[0-9]+$';
            ");

            DB::select("DELETE FROM products WHERE 1");
            DB::select("SET FOREIGN_KEY_CHECKS=0;");
            DB::select("ALTER TABLE product_colors ADD COLUMN old_product_id BIGINT;");
            $progressBar = $this->output->createProgressBar();
            $progressBar->setMaxSteps(count($products));
            $progressBar->start();
            foreach ($products as $product) {
                if(in_array($product->id, $oldProductProcessedIds)) {
                    continue;
                }
                $dbProduct = $this->startCreateProduct($product);

                $relatedProducts = DB::connection('old-db')->select("
                    SELECT *
                    FROM products
                    WHERE article LIKE '$product->article%' AND article <> '$product->article';
                ");

                foreach ($relatedProducts as $relatedProduct) {
                    if(in_array($product->id, $oldProductProcessedIds)) {
                        continue;
                    }
                    $this->createProductColor($dbProduct->id, $relatedProduct);

                    $oldProductProcessedIds[] = $relatedProduct->id;
                }
                $progressBar->advance();
                $oldProductProcessedIds[] = $product->id;
            }
            $progressBar->finish();
            echo PHP_EOL;

            //Todo get products where article dont only numbers, and not numbrs relateds
            $remainingProducts = DB::connection('old-db')->select("
                SELECT *
                FROM products
                WHERE id NOT IN (" . implode(',', $oldProductProcessedIds) . ");
            ");
            $remainingProgressBar = $this->output->createProgressBar();
            $remainingProgressBar->setMaxSteps(count($remainingProducts));
            $remainingProgressBar->start();
            foreach ($remainingProducts as $remainingProduct) {
                $this->startCreateProduct($remainingProduct);
                $remainingProgressBar->advance();
            }
            $remainingProgressBar->finish();
            echo PHP_EOL;

            DB::select("SET FOREIGN_KEY_CHECKS=1;");

            //TODO Run after finish this command
//            Artisan::call('orders:get-from-last-db');

        } catch (\Exception $e) {
            Log::error($e->getMessage());
        }

        return 0;
    }

    private function startCreateProduct(object $product): Product
    {
        $dbProduct = $this->createProduct($product);

        $this->createProductRelations($dbProduct, $product);

        return $dbProduct;
    }

    private function createProduct(object $product): Product
    {
        $dbProduct = $this->productRepository->firstWhere([
            'code' => $product->article,
        ]);
        if ($dbProduct) {
            return $dbProduct;
        }
        $productData = [
            'price_cu'           => $product->price_cu,
            'price_gft'          => $product->price_gft,
            'code'               => $product->article,
            'point'              => $product->points,
            'slug'               => Helpers::generateSlug($this->productRepository->model, $product->name),
            'brand_id'           => 1, //Todo ???? cant find in old db
            'is_available'       => $product->status === 'active',
            'created_at'         => $product->created_at,
            'updated_at'         => $product->updated_at,
        ];

        return $this->productRepository->create($productData);
    }

    private function createProductColor(int $dbProductId, object $relatedProduct): void
    {
        $dbProductColor = ProductColor::query()->firstWhere([
            'code' => $relatedProduct->article,
        ]);
        if ($dbProductColor) {
            return ;
        }
        DB::insert("INSERT INTO
            product_colors (
                color_code,
                code,
                available_quantity,
                is_priority_color,
                available_gft,
                product_id,
                created_by,
                updated_by,
                is_available,
                created_at,
                updated_at,
                old_product_id
            )
            values (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [
                "#000000",
                $relatedProduct->article,
                $relatedProduct->purchase_limit ?? 0,
                1,
                1,
                $dbProductId,
                ($relatedProduct->creator_id ?? 1),
                ($relatedProduct->editor_id ?? 1),
                ($relatedProduct->status === 'active'),
                $relatedProduct->created_at,
                $relatedProduct->updated_at,
                $relatedProduct->id
            ]
        );
        $dbProductColor = DB::select('SELECT id FROM product_colors ORDER BY id DESC LIMIT 1');
        $dbProductColorId = $dbProductColor[0]->id;
        $productColorTranslationData = [
            'product_color_id' => $dbProductColorId,
            'language_id'      => 1,
            'color_name'       => $relatedProduct->name,
        ];
        ProductColorTranslation::query()->create($productColorTranslationData);

        $this->getAndSaveProductColorImages($dbProductColorId, $relatedProduct->id);
        $this->createGeneralStockForProductColor($dbProductColorId);
    }

    private function createProductRelations(Product $dbProduct, object $product): void
    {
        $productTranslations[0] = [
            'product_id'            => $dbProduct->id,
            'language_id'           => 1,
            'name'                  => $product->name,
            'section_title_1'       => $product->short_description,
            'section_description_1' => $product->description,
            'created_at'            => $product->created_at,
            'updated_at'            => $product->updated_at,
        ];
        $productTranslations[1] = [
            'product_id'            => $dbProduct->id,
            'language_id'           => 1,
            'name'                  => $product->name,
            'section_title_1'       => $product->short_description_eg,
            'section_description_1' => $product->description_eg,
            'created_at'            => $product->created_at,
            'updated_at'            => $product->updated_at,
        ];
        $dbProduct->translations()->createMany($productTranslations);

        //Todo save product categories
        $this->createProductCategories($dbProduct, $product);
    }

    private function createProductCategories(object $dbProduct, object $product): void
    {
        $productCategories = DB::connection('old-db')->select("
            SELECT * FROM category_product
            LEFT JOIN categories ON category_product.category_id = categories.id
            WHERE product_id = $product->id;
        ");

        foreach ($productCategories as $productCategory) {
            $categoryIds = ProductCategory::whereHas('translations', function ($query) use ($productCategory) {
                $query->where('name', $productCategory->name);
            })->get()->pluck('id')->toArray();

            $dbProduct->productCategories()->attach($categoryIds);
        }
    }

    private function getAndSaveProductColorImages(int $productColorId, int $oldProductId): void
    {
        if(empty($oldProductId) || empty($productColorId)) {
            return;
        }
        $oldDbProductImages = DB::connection('old-db')->select("
                SELECT * FROM product_images WHERE product_id = $oldProductId;
            ");
        $url = 'https://ecoway.group';
        foreach ($oldDbProductImages as $oldDbProductImage) {
            $path = explode('/', $oldDbProductImage->url);

            $imageName = end($path);
            $storageBasePath = Storage::disk('public')->path('');
            try {
                file_put_contents(
                    "{$storageBasePath}product_colors/$imageName",
                    fopen($url.$oldDbProductImage->url, 'r')
                );

                $newFile = new File();
                $newFile->name = "/storage/product_colors/$imageName";

                $newFile->priority_status = $oldDbProductImage->pos;

                $productColor = ProductColor::query()->find($productColorId);
                $productColor->files()->save($newFile);
            } catch (\Exception $e) {
                Log::error($e->getMessage());
            }
        }
    }

    private function createGeneralStockForProductColor(int $dbProductColorId): void
    {
        Stock::query()->create([
            'product_color_id' => $dbProductColorId,
            'type' => StockTypeEnum::GENERAL,
        ]);
    }
}
