<?php

declare(strict_types=1);

namespace App\Repository;

interface ContactDetailRepositoryInterface
{
    public function getContacts(?string $languageCode): object;
}
