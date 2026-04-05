<?php

declare(strict_types=1);

namespace App\Repository\Mongo\Eloquent;

use App\Enums\RoleEnum;
use App\Enums\UserActivityEnum;
use App\Enums\UserTreeArchiveType;
use App\Formatters\Interfaces\GetUserWithChildrenRequestFormatterInterface;
use App\Models\Mongo\UserPeriodHistory;
use App\Repository\Mongo\UserPeriodHistoryRepositoryInterface;
use Carbon\Carbon;
use MongoDB\BSON\Regex;

final class UserPeriodHistoryRepository extends MongoBaseRepository implements UserPeriodHistoryRepositoryInterface
{
    public function __construct(
        UserPeriodHistory $model
    ) {
        parent::__construct($model);
    }

    private function applyFilters(
        $query,
        array $filters,
        GetUserWithChildrenRequestFormatterInterface $formattedFilters,
        $userSsid,
        $periodStartDate,
        array $childrenSsids,
        int $forType,
    ): void {
        $activityPoint = (float) config('ecoway-conf.success_point');
        $periodId = $formattedFilters->getPeriodId();
        $ssid = $formattedFilters->getSsid();
        $name = $formattedFilters->getName();
        $parentSsid = $formattedFilters->getParentSsid();
        $rankId = $formattedFilters->getRankId();
        $phoneNumber = $formattedFilters->getPhoneNumber();
        $activity = $formattedFilters->getActivity();
        $pvFrom = (float) $formattedFilters->getPvFrom();
        $pvTo = (float) $formattedFilters->getPvTo();
        $pgvFrom = (float) $formattedFilters->getPgvFrom();
        $pgvTo = (float) $formattedFilters->getPgvTo();
        $tgvFrom = (float) $formattedFilters->getTgvFrom();
        $tgvTo = (float) $formattedFilters->getTgvTo();
        $isNew = $formattedFilters->isNew();
        $periodStartDate = Carbon::parse($periodStartDate)->format('Y-m-d H:i:s');

        $query->where('period_id', $periodId)
            ->where(function ($query) {
                $query->where('role_id', '=', RoleEnum::SUPER_ADMIN->value)
                    ->orWhereNull('role_id');
            });

        if (count($filters) === 1) {
            if ($forType === UserTreeArchiveType::FOR_EXPORT->value) {
                $query->whereIn('ssid', $childrenSsids);
            } else {
                $query->where('ssid', $userSsid);
            }
        }

        $query->when($ssid, function ($query) use ($ssid) {
            $query->where(function ($query) use ($ssid) {
                $query->where('ssid', $ssid);
            });
        })
            ->when($name, function ($query) use ($name) {
                $query->where(function ($query) use ($name) {
                    $query->where('name', 'regexp', new Regex(".*{$name}.*", 'i'));
                });
            })
            ->when($parentSsid, function ($query) use ($parentSsid) {
                $query->where('parent_ssid', $parentSsid);
            })
            ->when($rankId, function ($query) use ($rankId) {
                $query->where('rank_id', $rankId);
            })
            ->when($phoneNumber, function ($query) use ($phoneNumber) {
                $query->where('name', 'regexp', new Regex(".*{$phoneNumber}.*", 'i'));
            })
            ->when($activity !== null, function ($query) use ($activity, $activityPoint) {
                if (in_array($activity, [UserActivityEnum::ACTIVE->value, UserActivityEnum::INACTIVE->value])) {
                    $query->where('retired', '!=', UserActivityEnum::READY_TO_RETIRE->value);
                }
                switch ($activity) {
                    case UserActivityEnum::ACTIVE->value:
                        $query->whereRaw(['$expr' => ['$gte' => [['$toDouble' => '$pv'], $activityPoint]]]);
                        break;
                    case UserActivityEnum::INACTIVE->value:
                        $query->whereRaw(['$expr' => ['$lte' => [['$toDouble' => '$pv'], $activityPoint]]]);
                        break;
                    case UserActivityEnum::READY_TO_RETIRE->value:
                        $query->where('retired', UserActivityEnum::READY_TO_RETIRE->value);
                        break;
                }
            })
            ->when($isNew, function ($query) use ($periodStartDate) {
                $query->where('registered_at', '>=', $periodStartDate);
            })
            ->when($pvFrom, function ($query) use ($pvFrom) {
                $query->whereRaw(['$expr' => ['$gte' => [['$toDouble' => '$pv'], $pvFrom]]]);
            })
            ->when($pvTo, function ($query) use ($pvTo) {
                $query->whereRaw(['$expr' => ['$lte' => [['$toDouble' => '$pv'], $pvTo]]]);
            })
            ->when($pgvFrom, function ($query) use ($pgvFrom) {
                $query->whereRaw(['$expr' => ['$gte' => [['$toDouble' => '$pgv'], $pgvFrom]]]);
            })
            ->when($pgvTo, function ($query) use ($pgvTo) {
                $query->whereRaw(['$expr' => ['$lte' => [['$toDouble' => '$pgv'], $pgvTo]]]);
            })
            ->when($tgvFrom, function ($query) use ($tgvFrom) {
                $query->whereRaw(['$expr' => ['$gte' => [['$toDouble' => '$tgv'], $tgvFrom]]]);
            })
            ->when($tgvTo, function ($query) use ($tgvTo) {
                $query->whereRaw(['$expr' => ['$lte' => [['$toDouble' => '$tgv'], $tgvTo]]]);
            })
            ->orderBy('level')
            ->whereIn('ssid', $childrenSsids);
    }

    public function getUserWithChildrenFromArchive(
        array $filters,
        GetUserWithChildrenRequestFormatterInterface $formattedFilters,
        $userSsid,
        $periodStartDate,
        array $childrenSsids,
    ): object {
        $query = $this->model->newQuery();
        $this->applyFilters(
            $query,
            $filters,
            $formattedFilters,
            $userSsid,
            $periodStartDate,
            $childrenSsids,
            UserTreeArchiveType::FOR_DATA->value,
        );

        if ((count($filters) > 1 && $formattedFilters->getParentSsid() === null) ||
            (count($filters) > 2 && $formattedFilters->getParentSsid() !== null)) {
            return $query->paginate(config('paginationCounts.defaultLimit'));
        }

        return $query->get();
    }

    public function getUserWithChildrenForExportInArchive(
        GetUserWithChildrenRequestFormatterInterface $formatedFilters,
        int $userSsid,
        array $filters,
        $periodStartDate,
        array $childrenSsids,
    ): object {
        $query = $this->model->newQuery();
        $this->applyFilters(
            $query,
            $filters,
            $formatedFilters,
            $userSsid,
            $periodStartDate,
            $childrenSsids,
            UserTreeArchiveType::FOR_EXPORT->value,
        );

        return $query->get();
    }
}
