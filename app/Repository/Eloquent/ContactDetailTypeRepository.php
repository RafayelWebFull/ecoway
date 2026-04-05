<?php

namespace App\Repository\Eloquent;

use App\Models\ContactDetailType;
use App\Repository\ContactDetailTypeRepositoryInterface;

final class ContactDetailTypeRepository extends BaseRepository implements ContactDetailTypeRepositoryInterface
{
    public function __construct(
        ContactDetailType $model
    ) {
        parent::__construct($model);
    }
}
