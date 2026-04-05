<?php

namespace App\Http\Resources\Banner;

use App\Enums\BannerTypeEnum;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

final class BannerCollection extends ResourceCollection
{
    /**
     * Transform the resource collection into an array.
     *
     * @param Request $request
     * @return array
     */
    public function toArray(Request $request): array
    {
        $grouped = [];

        foreach ($this->collection as $banner) {
            $typeKey = BannerTypeEnum::from($banner->type)->label();
            if (! isset($grouped[$typeKey])) {
                $grouped[$typeKey] = [];
            }
            $grouped[$typeKey][] = [
                'id' => $banner->id,
                'file' => url($banner->file->name),
                'priority_status' => $banner->priority_status,
            ];
        }

        return $grouped;
    }
}
