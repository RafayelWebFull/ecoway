<?php

declare(strict_types=1);

namespace App\Repository\Eloquent;

use App\Enums\RoleEnum;
use App\Models\UserSettings;
use App\Repository\UserSettingsRepositoryInterface;
use Illuminate\Support\Facades\DB;

final class UserSettingsRepository extends BaseRepository implements UserSettingsRepositoryInterface
{
    public function __construct(
        UserSettings $model
    ) {
        parent::__construct($model);
    }

    public function toggleUsersStorePageAvailability(array $usersList, bool $isAvailable): void
    {
        $query = $this->model
            ->whereHas('user', function ($query) {
                $query->whereDoesntHave('roles', function ($query) {
                    $query->where('id', RoleEnum::SUPER_ADMIN->value);
                });
            });
        if (empty($usersList)) {
            $query->update([
                'is_available_store_page' => (int) $isAvailable,
            ]);
        } else {
            $query->update([
                'is_available_store_page' => DB::raw('CASE
                    WHEN user_id IN ('.implode(',', $usersList).') THEN '.(int) ! $isAvailable.'
                    ELSE '.(int) $isAvailable.'
                END'),
            ]);
        }
    }

    public function UsersStorePageAvailability(bool $isAvailable): object
    {
        return $this->model
            ->where('is_available_store_page', $isAvailable)
            ->whereHas('user', function ($query) {
                $query->whereDoesntHave('roles', function ($query) {
                    $query->where('id', RoleEnum::SUPER_ADMIN->value);
                });
            })
            ->get();
    }

    public function closeForCalculating(): void
    {
        $this->model->newQuery()->update([
            'is_closed_for_bonus_calculation' => true,
        ]);
    }
}
