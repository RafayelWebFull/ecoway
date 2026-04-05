<?php

declare(strict_types=1);

namespace App\Repository\Eloquent;

use App\Models\UserReferral;
use App\Repository\UserReferralRepositoryInterface;

final class UserReferralRepository extends BaseRepository implements UserReferralRepositoryInterface
{
    public function __construct(
        UserReferral $model
    ) {
        parent::__construct($model);
    }
}
