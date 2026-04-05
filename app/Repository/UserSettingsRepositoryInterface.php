<?php

declare(strict_types=1);

namespace App\Repository;

interface UserSettingsRepositoryInterface extends BaseRepositoryInterface
{

    public function toggleUsersStorePageAvailability(array $usersList, bool $isAvailable): void;

    public function UsersStorePageAvailability(bool $isAvailable): object;

    public function closeForCalculating(): void;
}
