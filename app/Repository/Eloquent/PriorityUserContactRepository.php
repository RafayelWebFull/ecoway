<?php

declare(strict_types=1);

namespace App\Repository\Eloquent;

use App\Models\PriorityUserContact;
use App\Repository\PriorityUserContactRepositoryInterface;

final class PriorityUserContactRepository extends BaseRepository implements PriorityUserContactRepositoryInterface
{
    public function __construct(
        PriorityUserContact $model
    ) {
        parent::__construct($model);
    }

    public function getUserPriorityContacts(int $userId): object
    {
        return $this->model->where('user_id', $userId)->get();
    }
}
