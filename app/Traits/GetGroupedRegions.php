<?php

namespace App\Traits;

trait GetGroupedRegions
{
    public function getGroupedRegions($regions): object
    {
        return $regions->groupBy('country_id')?->map(function ($item) {
            return $item->map(function ($item) {
                return $item->region_id;
            });
        });
    }
}
