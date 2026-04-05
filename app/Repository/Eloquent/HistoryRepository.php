<?php

declare(strict_types=1);

namespace App\Repository\Eloquent;

use App\Enums\Rank\RanksEnum;
use App\Enums\WalletTypeEnum;
use App\Models\History;
use App\Repository\HistoryRepositoryInterface;
use Illuminate\Support\Facades\DB;

final class HistoryRepository extends BaseRepository implements HistoryRepositoryInterface
{
    public function __construct(
        History $model
    ) {
        parent::__construct($model);
    }

    public function getUserPeriodsCnt(int $userId): int
    {
        $result = DB::select("
            SELECT COUNT(*) AS cnt FROM
                         (
                             SELECT * FROM {$this->getTableName()}
                             WHERE user_id = $userId
                             GROUP BY period_id
                         ) as h;
        ");

        return $result[0]->cnt;
    }

    public function getUserHistoriesCountForSpecificPeriods(int $userId, array $periodIds): int
    {
        $activePoint = config('ecoway-conf.success_point');

        $result = DB::select("
            SELECT COUNT(*) AS cnt FROM
                         (
                             SELECT * FROM {$this->getTableName()}
                             WHERE user_id = $userId
                               AND period_id IN (".implode(',', $periodIds).")
                               AND point >= $activePoint
                             GROUP BY period_id
                         ) as h;
        ");

        return $result[0]->cnt;
    }

    public function checkUserActivePeriod(int $userId): bool
    {
        $activePoint = config('ecoway-conf.success_point');

        $result = DB::select("
            SELECT COUNT(*) AS cnt FROM
                         (
                             SELECT * FROM {$this->getTableName()}
                             WHERE user_id = $userId
                               AND point >= $activePoint
                             GROUP BY period_id
                         ) as h;
        ");

        return $result[0]->cnt > 0;
    }

    public function getUserPeriodHistory(int $userId, array $userPeriodIds): object
    {
        return $this->model->where('user_id', $userId)
            ->whereIn('period_id', $userPeriodIds)
            ->with('period')
            ->whereHas('wallets', function ($query) {
                $query->where('type', WalletTypeEnum::GENERAL->value);
            })
            ->get();
    }

    public function saveCurrentHistory(int $periodId, int $successPoint): void
    {
        DB::insert("
            INSERT INTO histories (
               user_id,
               period_id,
               rank_id,
               wallet_id,
               amount,
               point,
               pgv,
               tgv,
               is_active
            )
            SELECT
                wallets.user_id AS user_id,
                $periodId       AS period_id,
                rank_id,
                wallets.id      AS wallet_id,
                amount,
                point,
                pgv,
                tgv,
                (point > $successPoint) AS is_active
            FROM wallets
            LEFT JOIN users
                ON wallets.user_id = users.id
            LEFT JOIN user_qualifications
                ON users.id = user_qualifications.user_id;
        ");
    }

    public function getBestRank(int $userId): ?int
    {
        return $this->model->where('user_id', $userId)->orderBy('rank_id', 'desc')->first()?->rank_id;
    }

    public function getLastPeriodPV(int $userId): string
    {
        return $this->model->where('user_id', $userId)->orderBy('period_id', 'desc')->first()->point;
    }

    public function getUserMentorPeriodHistory(int $userId, array $filters)
    {
        return $this->model->where('user_id', $userId)
            ->where('rank_id', '>=', RanksEnum::MANAGER1_ID->value)
            ->orderByDesc('period_id')
            ->groupBy('period_id')
            ->paginate($filters['per_page'] ?? config('paginationCounts.defaultLimit'));
    }

    public function getActiveChildrenCount(int $userSsid, ?object $period, float $activePoint, bool $isNewChildren): int
    {
        return $this->model
            ->where('period_id', $period->id)
            ->where('point', '>=', $activePoint)
            ->whereHas('user', function ($query) use ($userSsid, $isNewChildren, $period) {
                $query->where('parent_ssid', $userSsid)
                    ->when($isNewChildren, function ($query) use ($period) {
                        $query->where('created_at', '>=', $period->start_date);
                    });
            })
            ->groupBy('user_id')
            ->pluck('user_id')
            ->count();
    }
}
