<?php

declare(strict_types=1);

namespace App\Repository\Eloquent;

use App\Models\TransferredUser;
use App\Repository\TransferredUserRepositoryInterface;

final class TransferredUserRepository extends BaseRepository implements TransferredUserRepositoryInterface
{
    public function __construct(
        TransferredUser $model
    ) {
        parent::__construct($model);
    }
}
