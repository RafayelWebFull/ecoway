<?php

namespace App\Repository\Eloquent;

use App\Models\Nationality;
use App\Repository\NationalityRepositoryInterface;

final class NationalityRepository extends BaseRepository implements NationalityRepositoryInterface
{
    public function __construct(Nationality $model)
    {
        parent::__construct($model);
    }
}
