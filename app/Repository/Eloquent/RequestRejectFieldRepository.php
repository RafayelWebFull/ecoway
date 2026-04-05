<?php

declare(strict_types=1);

namespace App\Repository\Eloquent;

use App\Models\RequestRejectField;
use App\Repository\RequestRejectFieldRepositoryInterface;

final class RequestRejectFieldRepository extends BaseRepository implements RequestRejectFieldRepositoryInterface
{
    public function __construct(
        RequestRejectField $model
    ) {
        parent::__construct($model);
    }
}
