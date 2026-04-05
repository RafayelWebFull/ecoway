<?php

declare(strict_types=1);

namespace App\Repository\Eloquent;

use App\Formatters\Interfaces\UserCommentRequestFormatterInterface;
use App\Models\UserComment;
use App\Repository\UserCommentRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

final class UserCommentRepository extends BaseRepository implements UserCommentRepositoryInterface
{
    public function __construct(
        UserComment $model
    ) {
        parent::__construct($model);
    }

    public function getCommentsList(UserCommentRequestFormatterInterface $formattedFilters): LengthAwarePaginator
    {
        $commentatorNameOrSsid = $formattedFilters->getCommentatorNameOrSsid();
        $userNameOrSsid = $formattedFilters->getUserNameOrSsid();
        $characteristic = $formattedFilters->getCharacteristic();
        $userId = $formattedFilters->getUserId();
        $perPage = $formattedFilters->getPerPage();
        $query = $this->model->with(['user', 'commentator'])->newQuery();

        $query
            ->when($userId != null, function ($query) use ($userId) {
                $query->where('user_id', $userId);
            })
            ->when($userNameOrSsid !== null, function ($query) use ($userNameOrSsid) {
                $query->whereHas('user', function ($query) use ($userNameOrSsid) {
                    $query->where('name', 'LIKE', '%'.$userNameOrSsid.'%')
                        ->orWhere('ssid', 'LIKE', '%'.$userNameOrSsid.'%');
                });
            })
            ->when($commentatorNameOrSsid !== null, function ($query) use ($commentatorNameOrSsid) {
                $query->whereHas('commentator', function ($query) use ($commentatorNameOrSsid) {
                    $query->where('name', 'LIKE', '%'.$commentatorNameOrSsid.'%')
                        ->orWhere('ssid', 'LIKE', '%'.$commentatorNameOrSsid.'%');
                });
            })
            ->when($characteristic !== null, function ($query) use ($characteristic) {
                $query->where('characteristic', $characteristic);
            });

        return $query->orderByDesc('created_at')
            ->paginate($perPage ?: config('paginationCounts.defaultLimit'));
    }

    public function getUserComments(int $userId): object
    {
        return $this->model->where('user_id', $userId)->get();
    }
}
