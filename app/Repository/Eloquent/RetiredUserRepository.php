<?php

declare(strict_types=1);

namespace App\Repository\Eloquent;

use App\Models\RetiredUser;
use App\Repository\RetiredUserRepositoryInterface;

final class RetiredUserRepository
    extends BaseRepository
    implements RetiredUserRepositoryInterface
{
    public function __construct(
        RetiredUser $model
    )
    {
        parent::__construct($model);
    }
}
