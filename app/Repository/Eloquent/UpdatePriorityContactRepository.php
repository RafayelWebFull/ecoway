<?php

declare(strict_types=1);

namespace App\Repository\Eloquent;

use App\Models\UpdatePriorityContactRequest;
use App\Repository\UpdatePriorityContactRepositoryInterface;

final class UpdatePriorityContactRepository extends BaseRepository implements UpdatePriorityContactRepositoryInterface
{
    public function __construct(
        UpdatePriorityContactRequest $model
    ) {
        parent::__construct($model);
    }
}
