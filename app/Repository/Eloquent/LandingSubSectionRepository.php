<?php

declare(strict_types=1);

namespace App\Repository\Eloquent;

use App\Models\LandingSubSection;
use App\Repository\LandingSubSectionRepositoryInterface;

final class LandingSubSectionRepository extends BaseRepository implements LandingSubSectionRepositoryInterface
{
    public function __construct(
        LandingSubSection $model
    ) {
        parent::__construct($model);
    }
}
