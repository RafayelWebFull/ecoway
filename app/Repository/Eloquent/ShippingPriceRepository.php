<?php

namespace App\Repository\Eloquent;

use App\Models\ShippingPrice;
use App\Repository\ShippingPriceRepositoryInterface;

final class ShippingPriceRepository extends BaseRepository implements ShippingPriceRepositoryInterface
{
    public function __construct(
        ShippingPrice $model
    ) {
        parent::__construct($model);
    }

    /**
     * @param array $data
     * @return object
     */
    public function getShippingAreas(array $data): object
    {
        return $this->model->whereHas('localRegion', function ($query) use ($data) {
            $query->where('local_country_id', $data['local_country_id']);
        })->orderByDesc('created_at')->get();
    }
}
