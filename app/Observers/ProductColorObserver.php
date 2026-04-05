<?php

namespace App\Observers;

use App\Models\ProductColor;

final class ProductColorObserver
{
    public function creating(ProductColor $productColor): void
    {
        $productColor->created_by = auth()->id();
        $productColor->updated_at = null;
    }

    public function updating(ProductColor $productColor): void
    {
        $productColor->updated_by = auth()->id();
    }
}
