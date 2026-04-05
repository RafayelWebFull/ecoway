<?php

namespace App\Repository\Eloquent;

use App\Models\PageSetting;
use App\Repository\PageSettingRepositoryInterface;

final class PageSettingRepository extends BaseRepository implements PageSettingRepositoryInterface
{
    public function __construct(
        PageSetting $model
    ) {
        parent::__construct($model);
    }
}
