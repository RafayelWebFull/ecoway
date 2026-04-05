<?php

namespace App\Repository\Eloquent;

use App\Models\MarketingInfSubPage;
use App\Repository\MarketingInformationSubPageRepositoryInterface;

final class MarketingInformationSubPageRepository
    extends BaseRepository
    implements MarketingInformationSubPageRepositoryInterface
{
    public function __construct(
        MarketingInfSubPage $model
    ) {
        parent::__construct($model);
    }
}
