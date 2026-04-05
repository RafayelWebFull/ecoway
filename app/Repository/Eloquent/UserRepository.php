<?php

declare(strict_types=1);

namespace App\Repository\Eloquent;

use App\Enums\PriorityUserContactStatusEnum;
use App\Enums\Rank\RanksEnum;
use App\Enums\RetiredEnum;
use App\Enums\RoleEnum;
use App\Enums\UserActivityEnum;
use App\Enums\WalletTypeEnum;
use App\Formatters\Interfaces\CreateNewNotificationRequestFormatterInterface;
use App\Formatters\Interfaces\GetCourierRequestFormatterInterface;
use App\Formatters\Interfaces\GetMatchesUserRequestFormatterInterface;
use App\Formatters\Interfaces\GetPartnersListForAdminRequestFormatterInterface;
use App\Formatters\Interfaces\GetUserQualificationRequestFormatterInterface;
use App\Formatters\Interfaces\GetUsersGroupByRankRequestFormatterInterface;
use App\Formatters\Interfaces\GetUsersInNewPeriodForPartnerRequestFormatterInterface;
use App\Formatters\Interfaces\GetUserWalletByTypeRequestFormatterInterface;
use App\Formatters\Interfaces\GetUserWithChildrenRequestFormatterInterface;
use App\Formatters\Interfaces\PartnerWalletsForAdminRequestFormatterInterface;
use App\Formatters\Interfaces\UpdatePriorityContactRequestFormatterInterface;
use App\Models\UpdatePriorityContactRequest;
use App\Models\User;
use App\Repository\UserRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final class UserRepository extends BaseRepository implements UserRepositoryInterface
{
    public function __construct(
        User $model
    ) {
        parent::__construct($model);
    }

    public function getByEmail(string $email): User|bool
    {
        $user = $this->model->where('email', $email);

        if ($user->exists()) {
            return $user->first();
        }

        return false;
    }

    public function createUserWithSettings(array $data): object
    {
        $user = $this->model->create($data);
        $user->settings()->create($data);

        return $user->load('settings');
    }

    public function isSsidExists(int $userSsid): bool
    {
        return $this->model->where('ssid', $userSsid)->exists();
    }

    public function getUsersWithContact(
        UpdatePriorityContactRequestFormatterInterface $formatedFilters
    ): object {
        return $this->model
            ->addSelect(
                ['related_created_at' => UpdatePriorityContactRequest::select('created_at')
                    ->whereColumn('update_priority_contact_requests.user_id', 'users.id')
                    ->orderBy('created_at', 'desc')->limit(1)]
            )
            ->whereDoesntHave('priorityContactRequest', function ($query) {
                $query->where('status', '!=', PriorityUserContactStatusEnum::PENDING->value);
            })
            ->withWhereHas('priorityContactRequest', function ($query) {
                $query->where('status', PriorityUserContactStatusEnum::PENDING->value);
            })
            ->orderBy('related_created_at', 'desc')
            ->paginate($formatedFilters->getPerPage() ?: config('paginationCounts.defaultLimit'));
    }

    public function getParents(int $userId): array
    {
        return DB::select("
            WITH RECURSIVE cte (id, ssid, parent_ssid)
                AS (
                    SELECT     id,
                               ssid,
                               parent_ssid
                    FROM       users
                    WHERE id = $userId
                    UNION ALL
                    SELECT     users.id,
                               users.ssid,
                               users.parent_ssid
                    from       users
                    INNER JOIN cte ON users.ssid = cte.parent_ssid
                )
            SELECT * from cte;
        ");
    }

    public function getCountChildren(int $userId, ?string $currentPeriodDate = null, ?int $activePoint = null): int
    {
        $query = '
        WITH RECURSIVE cte (id, ssid, parent_ssid, point, created_at) AS (
            SELECT id, ssid, parent_ssid, point, created_at
            FROM users
            WHERE id = ?
            UNION ALL
            SELECT users.id, users.ssid, users.parent_ssid, users.point, users.created_at
            FROM users
            INNER JOIN cte ON users.parent_ssid = cte.ssid
            WHERE users.deleted_at IS NULL
        )
        SELECT COUNT(*) AS count FROM cte
        WHERE id != ?';

        // Adding conditions for isActive and isNew
        $params = [$userId, $userId];

        if ($activePoint !== null) {
            $query .= ' AND point >= ?';
            $params[] = $activePoint;
        }

        if ($currentPeriodDate !== null) {
            $query .= ' AND created_at >= ?';
            $params[] = $currentPeriodDate;
        }

        $result = DB::select($query, $params);

        return $result[0]->count ?? 0;
    }

    public function getParentIds(int $userId): array
    {
        return DB::select("
             WITH RECURSIVE cte (id, ssid, parent_ssid)
                AS (
                    SELECT     id,
                               ssid,
                               parent_ssid
                    FROM       users
                    WHERE id = $userId
                    UNION ALL
                    SELECT     users.id,
                               users.ssid,
                               users.parent_ssid
                    from       users
                    INNER JOIN cte ON users.ssid = cte.parent_ssid
                )
            SELECT id from cte WHERE id != $userId;
        ");
    }

    public function calculateUserTGV(int $userId): float
    {
        $result = DB::select("
            WITH RECURSIVE cte (id, ssid, parent_ssid, point)
                               AS (
                    SELECT     id,
                               ssid,
                               parent_ssid,
                               point
                    FROM       users
                    WHERE id = $userId
                    UNION ALL
                    SELECT     users.id,
                               users.ssid,
                               users.parent_ssid,
                               users.point
                    from       users
                                   INNER JOIN cte ON users.parent_ssid = cte.ssid
                )
            SELECT SUM(point) AS tgv from cte;
        ");

        return (float) $result[0]->tgv;
    }

    public function calculateUserPGV(int $userId): float
    {
        $rankId = RanksEnum::DIRECTOR_ID->value;
        $result = DB::select("
            WITH RECURSIVE users_cte AS (
                SELECT users.id as userId, ssid, parent_ssid, rank_id,
                       CASE WHEN rank_id >= $rankId AND id <> $userId
                       THEN 0 ELSE 1 END AS continue_recursion
                FROM users
                WHERE id = $userId
                UNION ALL
                SELECT u.id, u.ssid, u.parent_ssid, u.rank_id,
                       CASE
                           WHEN u.rank_id >= $rankId THEN 0
                           ELSE users_cte.continue_recursion
                           END AS continue_recursion
                FROM users u
                JOIN users_cte ON u.parent_ssid = users_cte.ssid
                WHERE users_cte.continue_recursion = 1
            )
            SELECT SUM(user_qualifications.tgv) AS tgv
            FROM users_cte
            LEFT JOIN user_qualifications
            ON users_cte.userId=user_qualifications.user_id
            WHERE rank_id >= $rankId AND users_cte.userId <> $userId;
        ");
        $user = $this->model->with('qualification')->find($userId);

        return $user->qualification->tgv - (float) $result[0]->tgv;
    }

    public function getParentsIdsWithRanks(int $userId): array
    {
        return DB::select("
            WITH RECURSIVE cte (id, ssid, parent_ssid, rank_id)
                AS (
                    SELECT     id,
                               ssid,
                               parent_ssid,
                               rank_id
                    FROM       users
                    WHERE id = $userId
                    UNION ALL
                    SELECT     users.id,
                               users.ssid,
                               users.parent_ssid,
                               users.rank_id
                    from       users
                    INNER JOIN cte ON users.ssid = cte.parent_ssid
                )
            SELECT cte.id, cte.rank_id from cte;
        ");
    }

    public function getUserTreeWithQualifications(
        int $userId,
        int $rankId = RanksEnum::NULL_ID->value
    ): array {
        return DB::select("
            WITH RECURSIVE users_cte AS (
                SELECT users.id as userId, ssid, parent_ssid, rank_id,
                       CASE WHEN rank_id >= $rankId AND id <> $userId
                       THEN 0 ELSE 1 END AS continue_recursion
                FROM users
                WHERE id = $userId
                UNION ALL
                SELECT u.id, u.ssid, u.parent_ssid, u.rank_id,
                       CASE
                           WHEN u.rank_id >= $rankId THEN 0
                           ELSE users_cte.continue_recursion
                           END AS continue_recursion
                FROM users u
                JOIN users_cte ON u.parent_ssid = users_cte.ssid
                WHERE users_cte.continue_recursion = 1
            )
            SELECT userId as id, ssid, rank_id, pgv, tgv
            FROM users_cte
            LEFT JOIN user_qualifications
            ON users_cte.userId=user_qualifications.user_id
            WHERE rank_id >= $rankId AND users_cte.userId <> $userId;
        ");
    }

    public function getChildrenRanks(int $ssid): array
    {
        return DB::select("
            WITH RECURSIVE UserCTE AS (
                SELECT
                    id, ssid, parent_ssid, rank_id, ssid AS root_ssid, ssid AS start_ssid
                FROM
                    users
                WHERE
                    parent_ssid = $ssid
                UNION ALL
                SELECT
                    u.id,
                    u.ssid,
                    u.parent_ssid,
                    u.rank_id,
                    r.root_ssid,
                    r.start_ssid
                FROM
                    users u
                        JOIN
                    UserCTE r ON u.parent_ssid = r.ssid
                WHERE
                    r.rank_id <= 3
            ), MaxRankCTE AS (
               SELECT
                   id, ssid, parent_ssid, rank_id, root_ssid, start_ssid
               FROM
                   UserCTE
               WHERE
                   rank_id > 3
               UNION ALL
               SELECT
                   u.id,
                   u.ssid,
                   u.parent_ssid,
                   u.rank_id,
                   m.root_ssid,
                   m.start_ssid
               FROM
                   users u
                       JOIN
                   MaxRankCTE m ON u.parent_ssid = m.ssid
            )
            SELECT
                id, ssid, parent_ssid, rank_id, root_ssid
            FROM (
                 SELECT
                     id, ssid, parent_ssid, rank_id, root_ssid,
                     ROW_NUMBER() OVER (PARTITION BY root_ssid ORDER BY rank_id DESC) as rn
                 FROM
                     MaxRankCTE
            ) ranked
            WHERE rn = 1
            ORDER BY rank_id DESC;
        ");
    }

    public function getUserWithChildren(
        array $filters,
        GetUserWithChildrenRequestFormatterInterface $formatedFilters,
        object $user,
        $currentPeriodStartDate,
    ) {
        $userSsid = $user->ssid;
        $userId = $user->id;
        $ssid = $formatedFilters->getSsid();
        $name = $formatedFilters->getName();
        $parentSsid = $formatedFilters->getParentSsid();
        $rankId = $formatedFilters->getRankId();
        $phoneNumber = $formatedFilters->getPhoneNumber();
        $activity = $formatedFilters->getActivity();
        $pvFrom = $formatedFilters->getPvFrom();
        $pvTo = $formatedFilters->getPvTo();
        $pgvFrom = $formatedFilters->getPgvFrom();
        $pgvTo = $formatedFilters->getPgvTo();
        $tgvFrom = $formatedFilters->getTgvFrom();
        $tgvTo = $formatedFilters->getTgvTo();
        $isNew = $formatedFilters->isNew();
        $currentPeriodStartDate = Carbon::parse($currentPeriodStartDate)->toDateTimeString();
        $activityPoint = config('ecoway-conf.success_point');

        $query = $this->model->with([
            'settings',
            'qualification',
        ])->whereDoesntHave('roles', function ($query) {
            $query->where('id', '!=', RoleEnum::SUPER_ADMIN->value);
        })->newQuery();

        $query->when(empty($filters), function ($query) use ($userSsid) {
            $query->where('ssid', $userSsid);
        })
            ->when($ssid !== null, function ($query) use ($ssid) {
                $query->where('ssid', $ssid);
            })
            ->when($name !== null, function ($query) use ($name) {
                $query->where('name', $name);
            })
            ->when($parentSsid !== null, function ($query) use ($parentSsid) {
                $query->where('parent_ssid', $parentSsid);
            })
            ->when($rankId !== null, function ($query) use ($rankId) {
                $query->where('rank_id', $rankId);
            })
            ->when($phoneNumber !== null, function ($query) use ($phoneNumber) {
                $query->where('phone_number', $phoneNumber);
            })
            ->when($activity !== null, function ($query) use ($activity, $activityPoint) {
                if (in_array($activity, [UserActivityEnum::ACTIVE->value, UserActivityEnum::INACTIVE->value])) {
                    $query->where('retired', '!=', UserActivityEnum::READY_TO_RETIRE->value);
                }

                switch ($activity) {
                    case UserActivityEnum::ACTIVE->value:
                        $query->where('point', '>=', $activityPoint);
                        break;

                    case UserActivityEnum::INACTIVE->value:
                        $query->where('point', '<=', $activityPoint);
                        break;

                    case UserActivityEnum::READY_TO_RETIRE->value:
                        $query->where('retired', '=', UserActivityEnum::READY_TO_RETIRE->value);
                        break;
                }
            })
            ->when($isNew, function ($query) use ($currentPeriodStartDate) {
                $query->where('created_at', '>=', $currentPeriodStartDate);
            })
            ->when($pvFrom !== null, function ($query) use ($pvFrom) {
                $query->where('point', '>=', $pvFrom);
            })
            ->when($pvTo !== null, function ($query) use ($pvTo) {
                $query->where('point', '<=', $pvTo);
            })
            ->when($pgvFrom !== null, function ($query) use ($pgvFrom) {
                $query->whereHas('qualification', function ($query) use ($pgvFrom) {
                    $query->where('pgv', '>=', $pgvFrom);
                });
            })
            ->when($pgvTo !== null, function ($query) use ($pgvTo) {
                $query->whereHas('qualification', function ($query) use ($pgvTo) {
                    $query->where('pgv', '<=', $pgvTo);
                });
            })
            ->when($tgvFrom !== null, function ($query) use ($tgvFrom) {
                $query->whereHas('qualification', function ($query) use ($tgvFrom) {
                    $query->where('tgv', '>=', $tgvFrom);
                });
            })
            ->when($tgvTo !== null, function ($query) use ($tgvTo) {
                $query->whereHas('qualification', function ($query) use ($tgvTo) {
                    $query->where('tgv', '<=', $tgvTo);
                });
            })
            ->when(
                !$user->hasRole(RoleEnum::SUPER_ADMIN->value) &&
                !$user->hasRole(RoleEnum::SUPPORT_MANAGER_ACCOUNT->value) &&
                count($filters),
                function ($query) use ($userId) {
                    $query->whereHas('qualification', function ($query) use ($userId) {
                        $query->where('pos', 'LIKE', "%.{$userId}.%");
                    });
                }
            );

        if ((count($filters) && $parentSsid === null) ||
            (count($filters) > 1 && $parentSsid !== null)) {
            return $query->paginate();
        }

        return $query->get();
    }

    public function getUserMentors(
        int $userId,
        int $childId,
        int $childLevel,
        string $profileImageFolder
    ): array {
        return DB::select("
            WITH RECURSIVE cte AS (
                SELECT
                    id,
                    ssid,
                    parent_ssid,
                    rank_id,
                    name,
                    $childLevel AS level
                FROM users
                WHERE users.id = $childId
                UNION ALL
                SELECT
                    users.id,
                    users.ssid,
                    users.parent_ssid,
                    users.rank_id,
                    users.name,
                    cte.level - 1
                    FROM       users
                               INNER JOIN cte ON users.ssid = cte.parent_ssid
                    WHERE users.id >= $userId
                )
            SELECT cte.*, files.name AS profile_image
            FROM cte
            LEFT JOIN files
                ON cte.id = files.fileable_id
               AND files.folder = '$profileImageFolder'
               ORDER BY cte.level ASC
        ");
    }

    public function getUserWithChildrenForExport(
        GetUserWithChildrenRequestFormatterInterface $formatedFilters,
        object $user,
        $currentPeriodStartDate,
        array $filters,
    ): Collection {
        $userSsid = $user->ssid;
        $currentPeriodStartDate = Carbon::parse($currentPeriodStartDate)->format('Y-m-d H:i:s');
        if ($formatedFilters->getSsid()) {
            $userSsid = $formatedFilters->getSsid();
        }

        $bindings = ['userSsid' => $userSsid];

        $activityPoint = config('ecoway-conf.success_point');

        $conditions = [];

        $conditions[] = 'cte.deleted_at IS NULL';

        if ($formatedFilters->getActivity() !== null) {
            switch ($formatedFilters->getActivity()) {
                case UserActivityEnum::ACTIVE->value:
                    $conditions[] = 'cte.activity = :active';
                    $bindings['active'] = UserActivityEnum::ACTIVE->value;
                    break;
                case UserActivityEnum::INACTIVE->value:
                    $conditions[] = 'cte.activity = :inactive';
                    $bindings['inactive'] = UserActivityEnum::INACTIVE->value;
                    break;
                case UserActivityEnum::READY_TO_RETIRE->value:
                    $conditions[] = 'cte.activity = :readyToRetire';
                    $bindings['readyToRetire'] = UserActivityEnum::READY_TO_RETIRE->value;
                    break;
            }
        }

        if ($formatedFilters->getRankId() !== null) {
            $conditions[] = 'cte.rank_id = :rankId';
            $bindings['rankId'] = $formatedFilters->getRankId();
        }

        if ($formatedFilters->getName() !== null) {
            $conditions[] = 'cte.name LIKE :name';
            $bindings['name'] = $formatedFilters->getName().'%';
        }

        if ($formatedFilters->getPhoneNumber() !== null) {
            $conditions[] = 'cte.phone_number LIKE :phoneNumber';
            $bindings['phoneNumber'] = $formatedFilters->getPhoneNumber().'%';
        }

        if ($formatedFilters->getPvFrom() !== null) {
            $conditions[] = 'cte.point >= :pointFrom';
            $bindings['pointFrom'] = $formatedFilters->getPvFrom();
        }

        if ($formatedFilters->getPvTo() !== null) {
            $conditions[] = 'cte.point <= :pointTo';
            $bindings['pointTo'] = $formatedFilters->getPvTo();
        }

        if ($formatedFilters->getPgvFrom() !== null) {
            $conditions[] = 'pgv >= :pgvFrom';
            $bindings['pgvFrom'] = $formatedFilters->getPgvFrom();
        }

        if ($formatedFilters->getPgvTo() !== null) {
            $conditions[] = 'pgv <= :pgvTo';
            $bindings['pgvTo'] = $formatedFilters->getPgvTo();
        }

        if ($formatedFilters->getTgvFrom() !== null) {
            $conditions[] = 'tgv >= :tgvFrom';
            $bindings['tgvFrom'] = $formatedFilters->getTgvFrom();
        }

        if ($formatedFilters->getTgvTo() !== null) {
            $conditions[] = 'tgv <= :tgvTo';
            $bindings['tgvTo'] = $formatedFilters->getTgvTo();
        }

        if ($formatedFilters->isNew()) {
            $conditions[] = 'cte.created_at >= :currentPeriodStartDate';
            $bindings['currentPeriodStartDate'] = $currentPeriodStartDate;
        }

        $shouldRestrictByPos =
            !$user->hasRole(RoleEnum::SUPER_ADMIN->value) &&
            !$user->hasRole(RoleEnum::SUPPORT_MANAGER_ACCOUNT->value) &&
            count($filters);

        if ($shouldRestrictByPos) {
            $conditions[] = 'user_qualifications.pos LIKE :pos';
            $bindings['pos'] = '%.'.$user->id.'.%';
        }

        $whereClause = implode(' AND ', $conditions);

        $query = $this->getUserWithChildrenForExportQuery($whereClause, $activityPoint);

        return collect(DB::select($query, $bindings));
    }

    public function getUsersInPeriodForPartner(
        $currentPeriodStartDate,
        GetUsersInNewPeriodForPartnerRequestFormatterInterface $formatedFilters,
        int $userSsid
    ): LengthAwarePaginator {
        $currentPeriodStartDate = Carbon::parse($currentPeriodStartDate)->format('Y-m-d H:i:s');

        $conditions = ['cte.created_at >= :currentPeriodStartDate', 'cte.ssid != :excludedSsid'];
        $bindings = [
            'currentPeriodStartDate' => $currentPeriodStartDate,
            'excludedSsid' => $userSsid,
        ];

        if ($formatedFilters->getLevel() !== null) {
            $conditions[] = 'cte.level = :level';
            $bindings['level'] = $formatedFilters->getLevel();
        }

        $activityPoint = config('ecoway-conf.success_point');

        if ($formatedFilters->getActivity() !== null) {
            switch ($formatedFilters->getActivity()) {
                case UserActivityEnum::ACTIVE->value:
                    $conditions[] = 'cte.activity = :active';
                    $bindings['active'] = UserActivityEnum::ACTIVE->value;
                    break;
                case UserActivityEnum::INACTIVE->value:
                    $conditions[] = 'cte.activity = :inactive';
                    $bindings['inactive'] = UserActivityEnum::INACTIVE->value;
                    break;
                case UserActivityEnum::READY_TO_RETIRE->value:
                    $conditions[] = 'cte.activity = :readyToRetire';
                    $bindings['readyToRetire'] = UserActivityEnum::READY_TO_RETIRE->value;
                    break;
            }
        }

        if ($formatedFilters->getSource() !== null) {
            $conditions[] = 'cte.source = :source';
            $bindings['source'] = $formatedFilters->getSource();
        }

        $whereClause = implode(' AND ', $conditions);

        $query = '
        WITH RECURSIVE cte AS (
            SELECT users.id, users.ssid, users.parent_ssid, users.name, users.phone_number, users.retired,
                   users.created_at, users.point, users.source, 1 AS level,
                   CASE
                       WHEN users.retired = 1 THEN '.UserActivityEnum::READY_TO_RETIRE->value."
                       WHEN users.point >= $activityPoint THEN ".UserActivityEnum::ACTIVE->value."
                       WHEN users.point < $activityPoint THEN ".UserActivityEnum::INACTIVE->value.'
                   END AS activity,
                   parent.name AS parent_name
            FROM users
            LEFT JOIN users parent ON users.parent_ssid = parent.ssid
            WHERE users.ssid = :userSsid
            UNION ALL
            SELECT users.id, users.ssid, users.parent_ssid, users.name, users.phone_number, users.retired,
                   users.created_at, users.point, users.source, level + 1,
                   CASE
                       WHEN users.retired = 1 THEN '.UserActivityEnum::READY_TO_RETIRE->value."
                       WHEN users.point >= $activityPoint THEN ".UserActivityEnum::ACTIVE->value."
                       WHEN users.point < $activityPoint THEN ".UserActivityEnum::INACTIVE->value.'
                   END AS activity,
                   parent.name AS parent_name
            FROM users
            LEFT JOIN users parent ON users.parent_ssid = parent.ssid
            INNER JOIN cte ON users.parent_ssid = cte.ssid
        )
        SELECT cte.id, cte.ssid, cte.name, cte.phone_number, cte.created_at, cte.level, cte.activity, cte.source,
               cte.parent_name
        FROM cte
        LEFT JOIN model_has_roles ON model_has_roles.model_id = cte.id
        WHERE '.$whereClause.' AND model_has_roles.role_id IS NULL
        ORDER BY cte.created_at DESC
    ';

        $results = collect(DB::select($query, array_merge($bindings, ['userSsid' => $userSsid])));

        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $perPage = $formatedFilters->getPerPage() ?: config('paginationCounts.defaultLimit');
        $currentPageResults = $results->slice(($currentPage - 1) * $perPage, $perPage)->values();

        return new LengthAwarePaginator(
            $currentPageResults,
            $results->count(),
            $perPage,
            $currentPage,
            ['path' => LengthAwarePaginator::resolveCurrentPath()]
        );
    }

    private function getUserWithChildrenForExportQuery(
        string $whereClause,
        int $activityPoint
    ): string {
        $whereString = '';
        if ($whereClause) {
            $whereString = 'WHERE '.$whereClause;
        }

        return 'WITH RECURSIVE cte AS (
            SELECT id, ssid, parent_ssid, name, phone_number, email, retired, point, source, rank_id, created_at, deleted_at,
             1 AS level,
                   CASE
                       WHEN retired = 1 THEN '.UserActivityEnum::READY_TO_RETIRE->value."
                       WHEN point >= $activityPoint THEN ".UserActivityEnum::ACTIVE->value."
                       WHEN point < $activityPoint THEN ".UserActivityEnum::INACTIVE->value.'
                   END AS activity
            FROM users
            WHERE ssid = :userSsid
            UNION ALL
            SELECT users.id, users.ssid, users.parent_ssid, users.name, users.phone_number, users.email,
             users.retired, users.point, users.source, users.rank_id, users.created_at, users.deleted_at, level + 1,
                   CASE
                       WHEN users.retired = 1 THEN '.UserActivityEnum::READY_TO_RETIRE->value."
                       WHEN users.point >= $activityPoint THEN ".UserActivityEnum::ACTIVE->value."
                       WHEN users.point < $activityPoint THEN ".UserActivityEnum::INACTIVE->value."
                   END AS activity
            FROM users
            INNER JOIN cte ON users.parent_ssid = cte.ssid
        )
        SELECT cte.ssid, cte.name, cte.level, cte.parent_ssid, cte.activity, cte.rank_id, cte.point, pgv, tgv,
         cte.email, cte.phone_number, address, cte.created_at
        FROM cte
         LEFT JOIN user_qualifications ON cte.id = user_qualifications.user_id
         LEFT JOIN user_settings ON cte.id = user_settings.user_id
        $whereString
    ";
    }

    public function getChildrenByUser(int $userSsid, ?string $nameOrSsid=null): array
    {
        $query = '
        WITH RECURSIVE cte AS (
            SELECT id, ssid, parent_ssid, name
            FROM users
            WHERE ssid = ?
            UNION ALL
            SELECT users.id, users.ssid, users.parent_ssid, users.name
            FROM users
            INNER JOIN cte ON users.parent_ssid = cte.ssid
        )
        SELECT cte.id, cte.ssid, cte.name
        FROM cte
    ';

        $params = [$userSsid];

        if ($nameOrSsid) {
            $query .= ' WHERE (cte.name LIKE ? OR cte.ssid LIKE ?)';
            $nameOrSsid = "%$nameOrSsid%";
            $params[] = $nameOrSsid;
            $params[] = $nameOrSsid;
        }

        return DB::select($query, $params);
    }

    public function getByReferralCode(string $referralCode): object
    {
        return $this->model->whereHas('referralCode', function ($query) use ($referralCode) {
            $query->where('referral_code', $referralCode);
        })->first(['id', 'ssid', 'name']);

    }

    public function getFirstLineChildrenCount(int $userSsid): int
    {
        return $this->model->whereDoesntHave('roles', function ($query) {
            $query->where('id', '!=', RoleEnum::SUPER_ADMIN->value);
        })->where('parent_ssid', $userSsid)->count();
    }

    public function getTopHighestPgvUsers(string $profileImageFolder): object
    {
        return $this->model
            ->whereDoesntHave('roles')
            ->select('users.id', 'users.name', 'users.ssid', 'user_settings.local_country_region_id',
                'users.created_at', 'users.is_priority', 'users.is_blocked_for_priority',
                'user_qualifications.pgv', 'files.name AS profile_image')
            ->join('user_qualifications', 'user_qualifications.user_id', '=', 'users.id')
            ->join('user_settings', 'user_settings.user_id', '=', 'users.id')
            ->leftJoin('files', function ($join) use ($profileImageFolder) {
                $join->on('files.fileable_id', '=', 'users.id')
                    ->where('files.folder', '=', $profileImageFolder);
            })
            ->where('user_settings.is_blocked_for_top_pgv', '!=', true)
            ->orderByDesc('user_qualifications.pgv')
            ->limit(config('userInfo.topUserLimit'))
            ->get();
    }

    public function getTopBestRecruiters(string $profileImageFolder): array
    {
        $topUserLimit = config('userInfo.topUserLimit');
        $successPoint = config('ecoway-conf.success_point');

        return DB::select('
        WITH FirstLineChildren AS (
            SELECT
                parent_ssid AS user_ssid,
                COUNT(ssid) AS direct_children_count
            FROM
                users
            WHERE
                parent_ssid IS NOT NULL
                AND point >= ?
            GROUP BY
                parent_ssid
        )
        SELECT
            u.id,
            u.name,
            u.ssid,
            u.is_priority,
            u.is_blocked_for_priority,
            flc.direct_children_count,
            us.local_country_region_id,
            lcr.name as region_name,
            f.name as profile_image
        FROM
            users u
        INNER JOIN
            FirstLineChildren flc ON u.ssid = flc.user_ssid
        INNER JOIN
            user_settings us ON u.id = us.user_id
        LEFT JOIN
            local_country_regions lcr ON us.local_country_region_id = lcr.id
        LEFT JOIN
            files f ON (u.id = f.fileable_id AND f.folder = ?)
        LEFT JOIN
            model_has_roles mhr ON u.id = mhr.model_id AND mhr.model_type = ?
        WHERE
            us.is_blocked_for_top_recruiter != true
            AND mhr.model_id IS NULL
        ORDER BY
            flc.direct_children_count DESC
        LIMIT ?;
    ', [$successPoint, $profileImageFolder, User::class, $topUserLimit]);
    }

    public function getTopMentors(string $profileImageFolder): array
    {
        $topUserLimit = config('userInfo.topUserLimit');
        $successPoint = config('ecoway-conf.success_point');

        return DB::select('
        WITH ChildCount AS (
            SELECT
                u.parent_ssid,
                COUNT(*) AS child_count
            FROM
                users u
            WHERE
                u.rank_id > 0
                AND u.parent_ssid IS NOT NULL
                AND u.point >= ?
            GROUP BY
                u.parent_ssid
        )
        SELECT
            u.id,
            u.name,
            u.ssid,
            u.is_priority,
            u.is_blocked_for_priority,
            us.local_country_region_id,
            lcr.name as region_name,
            uq.pgv,
            f.name as profile_image,
            cc.child_count
        FROM
            users u
        INNER JOIN
            ChildCount cc ON u.ssid = cc.parent_ssid
        LEFT JOIN
            user_qualifications uq ON uq.user_id = u.id
        LEFT JOIN
            user_settings us ON u.id = us.user_id
        LEFT JOIN
            local_country_regions lcr ON us.local_country_region_id = lcr.id
        LEFT JOIN
            files f ON (u.id = f.fileable_id AND f.folder = ?)
        LEFT JOIN
            model_has_roles mhr ON u.id = mhr.model_id AND mhr.model_type = ?
        WHERE
            us.is_blocked_for_top_mentor != true
            AND mhr.model_id IS NULL
        ORDER BY
            cc.child_count DESC,
            uq.pgv DESC
        LIMIT ?;
    ', [$successPoint, $profileImageFolder, User::class, $topUserLimit]);
    }

    public function searchUserByNameSsid(string $search): object
    {
        return $this->model
            ->whereDoesntHave('roles', function ($query) {
                $query->where('id', RoleEnum::SUPER_ADMIN->value);
            })
            ->where('name', 'like', '%'.$search.'%')
            ->orWhere('ssid', 'like', '%'.$search.'%')
            ->get();
    }

    public function getUsersGroupByRank(
        GetUsersGroupByRankRequestFormatterInterface $formattedFilters,
        int $userSsid
    ): object {

        $query = "
            WITH RECURSIVE user_hierarchy AS (
                SELECT id, ssid, parent_ssid, rank_id, name
                FROM users
                WHERE ssid = ?

                UNION ALL

                SELECT u.id, u.ssid, u.parent_ssid, u.rank_id, u.name
                FROM users u
                INNER JOIN user_hierarchy uh ON u.parent_ssid = uh.ssid
            )
            SELECT
                uh.*,
                f.name AS profile_image,
                settings.local_country_region_id,
                lcr.name AS region_name
            FROM user_hierarchy uh
            LEFT JOIN files f
                ON (uh.id = f.fileable_id AND f.folder = ?)
            LEFT JOIN user_settings settings
                ON uh.id = settings.user_id
            LEFT JOIN local_country_regions lcr
                ON settings.local_country_region_id = lcr.id
            WHERE uh.rank_id > 0
              AND (uh.rank_id = ? OR ? IS NULL)
              AND (
                  EXISTS (
                      SELECT 1
                      FROM local_countries lc
                      WHERE lc.id = ?
                        AND lc.id = settings.local_country_id
                  ) OR ? IS NULL
              )
              AND (
                  EXISTS (
                      SELECT 1
                      FROM local_country_regions lr
                      WHERE lr.id = ?
                        AND lr.id = settings.local_country_region_id
                  ) OR ? IS NULL
              )
              AND (
                  uh.name LIKE CONCAT('%', ?, '%') OR ? IS NULL
              )
            ORDER BY uh.rank_id DESC;
";

        $params = [
            $userSsid,
            config('storageFolder.user_profile'),
            $formattedFilters->getRankId(),
            $formattedFilters->getRankId(),
            $formattedFilters->getLocalCountryId(),
            $formattedFilters->getLocalCountryId(),
            $formattedFilters->getLocalCountryRegionId(),
            $formattedFilters->getLocalCountryRegionId(),
            $formattedFilters->getName(),
            $formattedFilters->getName(),
        ];

        $results = DB::select($query, $params);

        return collect($results)->groupBy('rank_id');
    }

    public function getUsersInCurrentPeriodForAdmin(
        $currentPeriodStartDate,
        GetUsersInNewPeriodForPartnerRequestFormatterInterface $formattedFilters,
        $userSsid
    ): LengthAwarePaginator {
        $query = $this->model->newQuery()
            ->where('created_at', '>=', $currentPeriodStartDate);

        if ($formattedFilters->getActivity() !== null) {
            $query->where('point', $formattedFilters->getActivity() ? '>=' : '<', config('ecoway-conf.success_point'));
        }

        if ($formattedFilters->getSource() !== null) {
            $query->where('source', $formattedFilters->getSource());
        }

        if ($formattedFilters->getLevel() !== null) {
            $level = $formattedFilters->getLevel();
            $query->whereHas('qualification', function ($query) use ($level) {
                $query->whereRaw('LENGTH(pos) - LENGTH(REPLACE(pos, ".", "")) + 1 = ?', [$level]);
            });
        }

        return $query->orderBy('created_at', 'desc')
            ->paginate($formattedFilters->getPerPage() ?: config('paginationCounts.defaultLimit'));
    }

    public function getUsersForAdmin(
        GetPartnersListForAdminRequestFormatterInterface $formattedFilters
    ): LengthAwarePaginator {
        $roleId = $formattedFilters->getRoleId();
        $createdAt = $formattedFilters->getCreatedAt();
        $rankId = $formattedFilters->getRankId();
        $email = $formattedFilters->getEmail();
        $countryId = $formattedFilters->getCountryId();
        $regionId = $formattedFilters->getRegionId();
        $searchNameOrSsid = $formattedFilters->getSearchPartnerNameOrSsid();
        $searchMentorNameOrSsid = $formattedFilters->getSearchMentorNameOrSsid();
        $status = $formattedFilters->getStatus();
        $socialMedia = $formattedFilters->getSocialMedia();
        $link = $formattedFilters->getLink();
        $nickname = $formattedFilters->getNickname();
        $phoneNumber = $formattedFilters->getPhoneNumber();
        $rankMoreThanZero = $formattedFilters->getRankMoreThanZero();
        $roleMoreThanZero = $formattedFilters->getRoleMoreThanZero();
        $isPriority = $formattedFilters->getIsPriority();
        $isActive = $formattedFilters->getIsActive();
        $isBlocked = $formattedFilters->getIsBlocked();
        $perPage = $formattedFilters->getPerPage();
        $query = $this->model->newQuery()
            ->whereNotNull('parent_ssid')
            ->with(['settings', 'parent', 'priorityContactRequest'])
            ->when($roleId !== null, function ($query) use ($roleId) {
                $roleName = RoleEnum::from($roleId)->label();

                $query->whereHas('roles', function ($query) use ($roleName) {
                    $query->where('name', $roleName);
                });
            })
            ->when($createdAt !== null, function ($query) use ($createdAt) {
                $query->whereDate('created_at', '=', $createdAt);
            })
            ->when($rankId !== null, function ($query) use ($rankId) {
                $query->where('rank_id', $rankId);
            })
            ->when($email !== null, function ($query) use ($email) {
                $query->where('email', $email);
            })
            ->when($countryId !== null, function ($query) use ($countryId) {
                $query->whereHas('settings', function ($query) use ($countryId) {
                    $query->whereHas('localCountry', function ($query) use ($countryId) {
                        $query->where('id', $countryId);
                    });
                });
            })
            ->when($regionId !== null, function ($query) use ($regionId) {
                $query->whereHas('settings', function ($query) use ($regionId) {
                    $query->whereHas('localRegion', function ($query) use ($regionId) {
                        $query->where('id', $regionId);
                    });
                });
            })
            ->when($searchMentorNameOrSsid !== null, function ($query) use ($searchMentorNameOrSsid) {
                $query->whereHas('parent', function ($query) use ($searchMentorNameOrSsid) {
                    $query->where('name', 'like', '%'.$searchMentorNameOrSsid.'%')
                        ->orWhere('ssid', 'like', '%'.$searchMentorNameOrSsid.'%');
                });
            })
            ->when($status !== null, function ($query) use ($status) {
                if ($status === UserActivityEnum::ACTIVE->value) {
                    $query->where('point', '>=', config('ecoway-conf.success_point'));
                }

                if ($status === UserActivityEnum::INACTIVE->value) {
                    $query->where('point', '<', config('ecoway-conf.success_point'));
                }

                if ($status === UserActivityEnum::READY_TO_RETIRE->value) {
                    $query->where('retired', true);
                }
            })
            ->when($socialMedia !== null, function ($query) use ($socialMedia) {
                $query->whereHas('priorityContact', function ($query) use ($socialMedia) {
                    $query->where('sub_type', $socialMedia);
                });
            })
            ->when($link !== null, function ($query) use ($link) {
                $query->whereHas('priorityContact', function ($query) use ($link) {
                    $query->where('contact', $link);
                });
            })
            ->when($nickname !== null, function ($query) use ($nickname) {
                $query->whereHas('priorityContact', function ($query) use ($nickname) {
                    $query->where('nick_name', $nickname);
                });
            })
            ->when($phoneNumber !== null, function ($query) use ($phoneNumber) {
                $query->where('phone_number', $phoneNumber);
            })
            ->when($rankMoreThanZero !== null, function ($query) {
                $query->where('rank_id', '>', 0);
            })
            ->when($roleMoreThanZero !== null, function ($query) {
                $query->whereHas('roles');
            })
            ->when($isPriority !== null, function ($query) use ($isPriority) {
                $query->where('is_priority', $isPriority);
            })
            ->when($isActive !== null, function ($query) {
                $query->where('point', '>=', config('ecoway-conf.success_point'));
            })
            ->when($isBlocked !== null, function ($query) use ($isBlocked) {
                $query->where('is_blocked', $isBlocked);
            })
            ->when($searchNameOrSsid !== null, function ($query) use ($searchNameOrSsid) {
                $query->where('name', 'like', '%'.$searchNameOrSsid.'%')
                    ->orWhere('ssid', 'like', '%'.$searchNameOrSsid.'%');
            });

        return $query->orderBy('created_at', 'desc')
            ->paginate($perPage ?: config('paginationCounts.defaultLimit'));
    }

    public function getMatchesUsers(
        GetMatchesUserRequestFormatterInterface $formattedFilters
    ): object {
        $phoneNumber = $formattedFilters->getPhoneNumber();
        $documentNumber = $formattedFilters->getDocumentNumber();

        $query = $this->model->newQuery();

        $query->when($phoneNumber, function ($query) use ($phoneNumber) {
            $query->orWhere('phone_number', $phoneNumber);
        });

        $query->when($documentNumber !== null, function ($query) use ($documentNumber) {
            $query->orWhereHas('settings', function ($query) use ($documentNumber) {
                $query->where('document_number', $documentNumber);
            });
        });

        return $query->get();
    }

    public function getUserWithCredential(string $credential): ?object
    {
        return $this->model->where('email', $credential)->orWhere('ssid', $credential)->first();
    }

    public function getPartnerWalletsForAdminFilters(
        PartnerWalletsForAdminRequestFormatterInterface $formattedFilters,
        $query
    ) {
        $partnerNameOrSsid = $formattedFilters->getPartnerNameOrSsid();
        $mentorNameOrSsid = $formattedFilters->getMentorNameOrSsid();
        $amountFrom = $formattedFilters->getAmountFrom();
        $amountTo = $formattedFilters->getAmountTo();
        $rankMoreZero = $formattedFilters->getRankMoreThanZero();
        $roleMoreZero = $formattedFilters->getRoleMoreThanZero();
        $isPriority = $formattedFilters->getIsPriority();
        $isBlocked = $formattedFilters->getIsBlocked();
        $isActive = $formattedFilters->getIsActive();
        $isWalletBlocked = $formattedFilters->getIsWalletBlocked();

        $query->whereHas('wallet', function ($query) use ($amountFrom, $amountTo, $isWalletBlocked) {
            $query->when($amountFrom, function ($query) use ($amountFrom) {
                $query->where('amount', '>=', $amountFrom);
            })
                ->when($amountTo, function ($query) use ($amountTo) {
                    $query->where('amount', '<=', $amountTo);
                })
                ->when($isWalletBlocked, function ($query) {
                    $query->where('is_active', 0);
                });
        });

        if ($rankMoreZero !== null) {
            $query->where('rank_id', '>', 0);
        }

        if ($roleMoreZero !== null) {
            $query->whereHas('roles');
        }

        if ($isPriority !== null) {
            $query->where('is_priority', $isPriority);
        }

        if ($isActive !== null) {
            $query->where('point', '>=', config('ecoway-conf.success_point'));
        }

        if ($isBlocked !== null) {
            $query->where('is_blocked', $isBlocked);
        }

        if ($partnerNameOrSsid !== null) {
            $query->where('users.name', 'like', '%'.$partnerNameOrSsid.'%')
                ->orWhere('ssid', 'LIKE', '%'.$partnerNameOrSsid.'%');
        }

        if ($mentorNameOrSsid !== null) {
            $query->whereHas('parent', function ($query) use ($mentorNameOrSsid) {
                $query->where('name', 'LIKE', '%'.$mentorNameOrSsid.'%')
                    ->orWhere('ssid', 'LIKE', '%'.$mentorNameOrSsid.'%');
            });
        }

        return $query;
    }

    public function getPartnerWalletsForAdmin(PartnerWalletsForAdminRequestFormatterInterface $formattedFilters)
    {
        $query = $this->model
            ->with(['settings', 'wallet'])->select('users.*')
            ->selectRaw(('IF((SELECT COUNT(*) FROM wallets WHERE wallets.user_id = users.id AND wallets.is_active = 0) >= 3, TRUE, FALSE)
                as is_wallets_block'));
        $query = $this->getPartnerWalletsForAdminFilters($formattedFilters, $query);

        return $query->orderBy('created_at', 'desc')
            ->paginate($formattedFilters->getPerPage() ?: config('paginationCounts.defaultLimit'));
    }

    public function getPartnerWalletsForAdminWalletsSum(
        PartnerWalletsForAdminRequestFormatterInterface $formattedFilters,
        int $type
    ): object {
        $query = $this->model->newQuery();

        $query->join('wallets', 'wallets.user_id', '=', 'users.id')
            ->where('wallets.type', $type);

        $query = $this->getPartnerWalletsForAdminFilters($formattedFilters, $query);

        $query->selectRaw('SUM(CASE WHEN wallets.type = ? THEN wallets.amount ELSE 0 END) AS amount', [$type]);

        return $query->get();
    }

    public function getPartnerWalletsForAdminExport(PartnerWalletsForAdminRequestFormatterInterface $formattedFilters)
    {
        $query = $this->model->with(['settings' => function ($setting) {
            $setting->with(['localRegion']);
        }, 'wallet'])->newQuery();
        $query = $this->getPartnerWalletsForAdminFilters($formattedFilters, $query);

        return $query->get();
    }

    private function getUsersWalletByTypeQuery(
        int $walletType,
        ?float $amountFrom = null,
        ?float $amountTo = null,
        array $withdrawalIds = [],
        array $withdrawalWithoutIds = [],
    ) {
        return $this->model->with(['wallet' => function ($query) use ($walletType) {
            $query->where('type', $walletType);
        }])
            ->when(count($withdrawalIds), function ($query) use ($withdrawalIds) {
                $query->whereIn('id', $withdrawalIds);
            })
            ->when(count($withdrawalWithoutIds), function ($query) use ($withdrawalWithoutIds) {
                $query->whereNotIn('id', $withdrawalWithoutIds);
            })
            ->whereHas('wallet', function ($query) use (
                $walletType,
                $amountFrom,
                $amountTo
            ) {
                $query->where('type', $walletType)
                    ->when($amountFrom !== null, function ($query) use ($amountFrom) {
                        $query->where('amount', '>=', $amountFrom);
                    })
                    ->when($amountTo !== null, function ($query) use ($amountTo) {
                        $query->where('amount', '<=', $amountTo);
                    });
            });
    }

    public function getUsersWalletByType(
        GetUserWalletByTypeRequestFormatterInterface $formattedFilters
    ): LengthAwarePaginator {
        $walletType = $formattedFilters->getWalletType();
        $amountFrom = $formattedFilters->getAmountFrom();
        $amountTo = $formattedFilters->getAmountTo();
        $query = $this->getUsersWalletByTypeQuery($walletType, $amountFrom, $amountTo);

        return $query->orderByDesc('created_at')
            ->paginate($formattedFilters->getPerPage() ?: config('paginationCounts.defaultLimit'));
    }

    public function getNotValidUserIds(
        GetUserWalletByTypeRequestFormatterInterface $formattedFilters,
    ): array {
        $walletType = $formattedFilters->getWalletType();
        $amountFrom = $formattedFilters->getAmountFrom();
        $withdrawalAmount = $formattedFilters->getWithdrawalAmount();
        $withdrawalIds = $formattedFilters->getWithdrawalIds();
        $withdrawalWithoutIds = $formattedFilters->getWithdrawalWithoutIds();

        if ($withdrawalAmount <= $amountFrom) {
            return [];
        }

        $query = $this->getUsersWalletByTypeQuery(
            $walletType,
            $amountFrom,
            $withdrawalAmount,
            $withdrawalIds,
            $withdrawalWithoutIds
        );

        return $query->orderByDesc('created_at')->pluck('ssid')->toArray();
    }

    public function bulkWithdrawAmount(GetUserWalletByTypeRequestFormatterInterface $formattedFilters): array
    {
        $walletType = $formattedFilters->getWalletType();
        $amountFrom = $formattedFilters->getAmountFrom();
        $amountTo = $formattedFilters->getAmountTo();
        $withdrawalIds = $formattedFilters->getWithdrawalIds();
        $withdrawalWithoutIds = $formattedFilters->getWithdrawalWithoutIds();

        $query = $this->getUsersWalletByTypeQuery(
            $walletType,
            $amountFrom,
            $amountTo,
            $withdrawalIds,
            $withdrawalWithoutIds
        );

        return $query->orderByDesc('created_at')->pluck('id')->toArray();
    }

    public function getUsersWalletByTypeExport(GetUserWalletByTypeRequestFormatterInterface $formattedFilters)
    {
        $walletType = $formattedFilters->getWalletType();
        $amountFrom = $formattedFilters->getAmountFrom();
        $amountTo = $formattedFilters->getAmountTo();
        $withdrawalIds = $formattedFilters->getWithdrawalIds();
        $withdrawalWithoutIds = $formattedFilters->getWithdrawalWithoutIds();

        $query = $this->getUsersWalletByTypeQuery($walletType, $amountFrom, $amountTo, $withdrawalIds, $withdrawalWithoutIds);

        return $query->orderByDesc('created_at')->get();
    }

    private function getUserQualificationQuery(GetUserQualificationRequestFormatterInterface $formattedFilters)
    {
        $pvFrom = $formattedFilters->getPvFrom();
        $pvTo = $formattedFilters->getPvTo();
        $pgvFrom = $formattedFilters->getPgvFrom();
        $pgvTo = $formattedFilters->getPgvTo();
        $tgvFrom = $formattedFilters->getTgvFrom();
        $tgvTo = $formattedFilters->getTgvTo();
        $activity = $formattedFilters->getActivity();
        $activityPoint = config('ecoway-conf.success_point');

        return $this->model->with(['qualification'])
            ->when(($pvFrom !== null), function ($query) use ($pvFrom) {
                $query->where('point', '>=', $pvFrom);
            })
            ->when(($pvTo !== null), function ($query) use ($pvTo) {
                $query->where('point', '<=', $pvTo);
            })
            ->when(($activity !== null), function ($query) use ($activity, $activityPoint) {
                switch ($activity) {
                    case UserActivityEnum::ACTIVE->value:
                        $query->where('point', '>=', $activityPoint);
                        break;
                    case UserActivityEnum::INACTIVE->value:
                        $query->where('point', '<', $activityPoint);
                        break;
                    case UserActivityEnum::READY_TO_RETIRE->value:
                        $query->where('retired', '=', true);
                        break;
                }
            })
            ->whereHas('qualification', function ($query) use ($pgvFrom, $pgvTo, $tgvFrom, $tgvTo) {
                $query->when(($pgvFrom !== null), function ($query) use ($pgvFrom) {
                    $query->where('pgv', '>=', $pgvFrom);
                })->when(($pgvTo !== null), function ($query) use ($pgvTo) {
                    $query->where('pgv', '<=', $pgvTo);
                })->when(($tgvFrom !== null), function ($query) use ($tgvFrom) {
                    $query->where('tgv', '>=', $tgvFrom);
                })->when(($tgvTo !== null), function ($query) use ($tgvTo) {
                    $query->where('tgv', '<=', $tgvTo);
                });
            });
    }

    public function getUserQualifications(
        GetUserQualificationRequestFormatterInterface $formattedFilters
    ): LengthAwarePaginator {
        $perPage = $formattedFilters->getPerPage();
        $query = $this->getUserQualificationQuery($formattedFilters);

        return $query->paginate($perPage ?: config('paginationCounts.defaultLimit'));
    }

    public function getReceiverIdsForTransfer(GetUserQualificationRequestFormatterInterface $formattedFilters): array
    {
        $isSelectAll = $formattedFilters->getIsSelectAll();
        $receiverIds = $formattedFilters->getReceiverIds();
        $receiverWithoutIds = $formattedFilters->getReceiverWithoutIds();
        $query = $this->getUserQualificationQuery($formattedFilters);
        if ($isSelectAll && $receiverWithoutIds) {
            $query->whereNotIn('id', $receiverWithoutIds);
        }
        if ($receiverIds) {
            $query->whereIn('id', $receiverIds);
        }

        return $query->pluck('id')->toArray();
    }

    public function getUsersQualificationByFilterExport(GetUserQualificationRequestFormatterInterface $formattedFilters)
    {
        $query = $this->getUserQualificationQuery($formattedFilters);

        return $query->orderByDesc('created_at')->get();
    }

    public function getActiveUsers(): object
    {
        $activePoint = config('ecoway-conf.success_point');

        return $this->model->with(
            ['qualification', 'generalWallet', 'bonusWallet', 'travelWallet']
        )->where('point', '>=', $activePoint)->get();
    }

    public function getAllUsersWithQualificaiton(): object
    {
        return $this->model->with('qualification')->get();
    }

    public function getReversedActiveUsers(): object
    {
        return $this->model->where('retired', RetiredEnum::ACTIVE->value)->orderByDesc('created_at')->get();
    }

    public function birthdayUsers(): object
    {
        return $this->model
            ->whereHas('settings', function ($query) {
                $query->whereRaw("DATE_FORMAT(birthdate, '%m-%d') = DATE_FORMAT(NOW(), '%m-%d')");
            })
            ->with(['settings'])
            ->get();
    }

    public function getUsersForNewNotification(CreateNewNotificationRequestFormatterInterface $formattedFilters, int $creatorId): object
    {
        $isActive = $formattedFilters->getIsActive();
        $isInactive = $formattedFilters->getIsInactive();
        $isPriority = $formattedFilters->getIsPriority();
        $roles = $formattedFilters->getRoles();
        $ranks = $formattedFilters->getRanks();
        $regions = $formattedFilters->getRegions();

        return $this->model
            ->where('id', '!=', $creatorId)
            ->when($ranks, function ($query) use ($ranks) {
                $query->whereIn('rank_id', $ranks);
            })
            ->when($roles, function ($query) use ($roles) {
                $query->whereHas('roles', function ($query) use ($roles) {
                    $query->whereIn('id', $roles);
                });
            })
            ->when($isPriority !== null, function ($query) {
                $query->where('is_priority', true);
            })
            ->when($isActive !== null, function ($query) {
                $query->where('point', '>=', config('ecoway-conf.success_point'));
            })
            ->when($isInactive !== null, function ($query) {
                $query->where('point', '<', config('ecoway-conf.success_point'));
            })
            ->when($regions, function ($query) use ($regions) {
                $query->whereHas('settings', function ($query) use ($regions) {
                    $query->whereIn('local_country_region_id', $regions);
                });
            })
            ->get();
    }

    public function getTopHighestPgvBlockedUsers(): object
    {
        return $this->model
            ->whereHas('settings', function ($query) {
                $query->where('is_blocked_for_top_pgv', true);
            })
            ->get();
    }

    public function getTopBestBlockedRecruiters(): object
    {
        return $this->model
            ->whereHas('settings', function ($query) {
                $query->where('is_blocked_for_top_recruiter', true);
            })
            ->get();
    }

    public function getTopBlockedMentors(): object
    {
        return $this->model
            ->whereHas('settings', function ($query) {
                $query->where('is_blocked_for_top_mentor', true);
            })
            ->get();
    }

    public function getNeverActiveUsersForSetReadyToRetired(): object
    {
        $successPoint = config('ecoway-conf.success_point');
        $retirementReadyMonths = config('ecoway-conf.retirement_ready_months');
        $cutOffDate = now()->subMonths($retirementReadyMonths);

        $users = $this->model
            ->whereDoesntHave('roles')
            ->whereDate('created_at', '<=', $cutOffDate)
            ->where('retired', '!=', UserActivityEnum::READY_TO_RETIRE->value)
            ->whereHas('histories', function ($query) {
                $query->whereHas('wallets', function ($wallet) {
                    $wallet->where('type', WalletTypeEnum::GENERAL->value);
                });
            })
            ->get();

        return $users->filter(function ($user) use ($successPoint, $retirementReadyMonths) {
            $histories = $user->histories()
                ->whereHas('wallets', function ($wallet) {
                    $wallet->where('type', WalletTypeEnum::GENERAL->value);
                })
                ->get();

            if ($histories->count() < $retirementReadyMonths) {
                return false;
            }

            foreach ($histories as $history) {
                if ($history->point >= $successPoint) {
                    return false;
                }
            }

            return true;
        });
    }

    public function getRecentlyNonactiveUsersForSetReadyToRetired(): object
    {
        $successPoint = config('ecoway-conf.success_point');
        $inactiveMonths = config('ecoway-conf.retirement_nonactive_months');

        return $this->model
            ->whereDoesntHave('roles')
            ->where('retired', '!=', UserActivityEnum::READY_TO_RETIRE->value)
            ->whereHas('histories', function ($history) use ($successPoint) {
                $history->whereHas('wallets', function ($wallet) {
                    $wallet->where('type', WalletTypeEnum::GENERAL->value);
                })->where('point', '>=', $successPoint);
            })
            ->get()
            ->filter(function (User $user) use ($successPoint, $inactiveMonths) {
                $histories = $user->histories()
                    ->whereHas('wallets', function ($wallet) {
                        $wallet->where('type', WalletTypeEnum::GENERAL->value);
                    })
                    ->orderByDesc('id')
                    ->limit($inactiveMonths)
                    ->get();

                if ($histories->count() < $inactiveMonths) {
                    return false;
                }

                foreach ($histories as $history) {
                    if ($history->point >= $successPoint) {
                        return false;
                    }
                }

                return true;
            });
    }

    public function setRetired(object $users): void
    {
        $this->model->whereIn('id', $users->pluck('id')->toArray())->update([
            'retired' => UserActivityEnum::READY_TO_RETIRE->value,
        ]);
    }

    public function getCouriers(GetCourierRequestFormatterInterface $formattedFilters): object
    {
        $name = $formattedFilters->getName();
        $countryId = $formattedFilters->getCountryId();
        $regionId = $formattedFilters->getRegionId();

        return $this->model
            ->with(['settings', 'details'])
            ->role(RoleEnum::DELIVERY_ACCOUNT->label())
            ->when($name, function ($query) use ($name) {
                $query->where('name', 'LIKE', "%$name%");
            })
            ->when($countryId, function ($query) use ($countryId) {
                $query->whereHas('settings', function ($query) use ($countryId) {
                    $query->whereHas('localCountry', function ($query) use ($countryId) {
                        $query->where('id', $countryId);
                    });
                });
            })
            ->when($regionId, function ($query) use ($regionId) {
                $query->whereHas('settings', function ($query) use ($regionId) {
                    $query->whereHas('localRegion', function ($query) use ($regionId) {
                        $query->where('id', $regionId);
                    });
                });
            })
            ->get();
    }

    public function getRoleUsers(string $roleName): object
    {
        return $this->model
            ->whereHas('roles', function ($query) use ($roleName) {
                $query->where('id', '!=', RoleEnum::SUPER_ADMIN->value)->where('name', $roleName);
            })
            ->get();
    }

    public function getUsersByRoles(array $roles): object
    {
        return $this->model
            ->whereHas('roles', function ($query) use ($roles) {
                $query->whereIn('name', $roles);
            })
            ->get();
    }

    public function getReadyUsersForRemove(): Builder
    {
        return $this->model
            ->select('users.*')
            ->join('user_qualifications', 'user_qualifications.user_id', '=', 'users.id')
            ->whereDoesntHave('roles')
            ->where('retired', UserActivityEnum::READY_TO_RETIRE->value)
            ->orderByDesc(DB::raw('LENGTH(user_qualifications.pos) - LENGTH(REPLACE(user_qualifications.pos, ".", "")) + 1'));
    }

    public function reactivateUsersReachedSuccessPoint(int $successPoint): int
    {
        return $this->model
            ->where('retired', UserActivityEnum::READY_TO_RETIRE->value)
            ->where('point', '>=', $successPoint)
            ->update(['retired' => UserActivityEnum::ACTIVE->value]);
    }

    public function getUsersForRetirementByIds(array $ids): Collection
    {
        if (empty($ids)) {
            return collect();
        }

        $orderExpression = 'FIELD(users.id, ' . implode(',', $ids) . ')';

        return $this->model
            ->select('users.*')
            ->whereIn('users.id', $ids)
            ->where('retired', UserActivityEnum::READY_TO_RETIRE->value)
            ->whereDoesntHave('roles')
            ->with([
                'parent:id,ssid,name',
                'qualification:id,user_id,pos',
                'settings:id,user_id,document_number',
            ])
            ->orderByRaw($orderExpression)
            ->get();
    }

    public function valueExists(string $field, string $value): bool
    {
        return $this->model->where($field, $value)->exists();
    }

    public function valueExistsWithRelation(string $field, string $value, string $relation): bool
    {
        return $this->model
            ->whereHas($relation, function ($query) use ($field, $value) {
                $query->where($field, $value);
            })
            ->exists();
    }
}
