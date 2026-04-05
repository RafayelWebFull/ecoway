<?php

namespace App\Repository\Eloquent;

use App\Models\OrderSetting;
use App\Repository\OrderSettingRepositoryInterface;

final class OrderSettingRepository extends BaseRepository implements OrderSettingRepositoryInterface
{
    public function __construct(
        OrderSetting $model
    ) {
        parent::__construct($model);
    }
}
