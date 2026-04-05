<?php

declare(strict_types=1);

namespace App\Repository;

use App\Formatters\Interfaces\UserCommentRequestFormatterInterface;
use Illuminate\Pagination\LengthAwarePaginator;

interface UserCommentRepositoryInterface extends BaseRepositoryInterface
{
    public function getCommentsList(UserCommentRequestFormatterInterface $formattedFilters): LengthAwarePaginator;

    public function getUserComments(int $userId): object;
}
