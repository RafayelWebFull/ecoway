<?php

namespace App\Http\Resources\Product;

use App\Http\Resources\ProductCategory\ProductCategoryResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ProductResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'product_basic_info' => BasicInfoResource::make($this),
            'translatable_info' => ProductTranslationResource::collection($this->translations),
            'color_info' => ProductColorResource::collection($this->colors),
            'categories' => ProductCategoryResource::collection($this->productCategories),
            'related_products' => GetForCreateProductResource::collection($this->relatedProducts),
        ];
    }
}
