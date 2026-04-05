<?php

declare(strict_types=1);

namespace App\Repository;

use App\Formatters\UpdateProfileRequestFormatter;

interface UpdateProfileRequestRepositoryInterface extends BaseRepositoryInterface
{

    public function getUpdateRequests(UpdateProfileRequestFormatter $formatedFilters): object;
}
