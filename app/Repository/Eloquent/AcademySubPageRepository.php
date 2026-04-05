<?php

namespace App\Repository\Eloquent;

use App\Models\AcademySubPage;
use App\Repository\AcademySubPageRepositoryInterface;

final class AcademySubPageRepository
    extends BaseRepository
    implements AcademySubPageRepositoryInterface
{
    public function __construct(
        AcademySubPage $model
    ) {
        parent::__construct($model);
    }
}
