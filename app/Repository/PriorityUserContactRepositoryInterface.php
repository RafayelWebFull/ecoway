<?php

declare(strict_types=1);

namespace App\Repository;

interface PriorityUserContactRepositoryInterface extends BaseRepositoryInterface
{

    public function getUserPriorityContacts(int $userId): object;
}
