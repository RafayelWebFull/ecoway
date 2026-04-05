<?php

declare(strict_types=1);

namespace App\Repository\Eloquent;

use App\Enums\PeriodCompleteEnum;
use App\Formatters\Interfaces\GetPeriodListRequestFormatterInterface;
use App\Models\Period;
use App\Repository\PeriodRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

final class PeriodRepository extends BaseRepository implements PeriodRepositoryInterface
{
    public function __construct(
        Period $model
    ) {
        parent::__construct($model);
    }

    public function getCurrentPeriod(): object
    {
        return $this->model->latest()->first();
    }

    public function getLastPeriodIds(int $periodsCnt): array
    {
        return $this->model->whereNotNull('end_date')
            ->orderBy('id', 'DESC')
            ->limit($periodsCnt)
            ->pluck('id')
            ->toArray();
    }

    public function getLastPeriodId(): int
    {
        return $this->model->where('is_completed', PeriodCompleteEnum::NOT_CALCULATED->value)
            ->orderByDesc('id')
            ->pluck('id')
            ->first();
    }

    public function getCurrentPeriodStartDate(): string
    {
        return $this->model->orderByDesc('start_date')->first()->start_date;
    }

    public function getUserPeriodIds($userCreatedAt): array
    {
        return $this->model->where([
            ['start_date', '>=', $userCreatedAt],
            ['end_date', '<>', null],
        ])->orderByDesc('created_at')->limit(12)->pluck('id')->toArray();
    }

    public function endCurrentPeriod(): int
    {
        return $this->model->whereNull('end_date')
            ->update([
                'name' => date('F').' '.date('Y'),
                'end_date' => now(),
            ]);
    }

    public function createNewPeriod(): Period
    {
        return $this->model
            ->create([
                'name' => date('F').' '.date('Y'),
                'budget' => config('bonus.period_budget'),
                'start_date' => now(),
            ]);
    }

    public function getPeriodForDates(string $createdDate): ?object
    {
        return $this->model
            ->where(DB::raw('DATE(created_at)'), '<=', Carbon::parse($createdDate)->format('Y-m-d'))
            ->orderBy('id', 'DESC')
            ->first();
    }

    public function getPeriods(): object
    {
        return $this->model
            ->where('is_completed', PeriodCompleteEnum::CALCULATED->value)
            ->orderByDesc('id')
            ->get();
    }

    public function getPeriodList(GetPeriodListRequestFormatterInterface $formatedFilters, int $adminId): LengthAwarePaginator
    {
        $query = $this->buildPeriodQuery($adminId);
        $perPage = $formatedFilters->getPerPage();

        return $query->paginate($perPage ?: config('paginationCounts.defaultLimit'));
    }

    public function getPeriodsForExport(int $adminId): object
    {
        return $this->buildPeriodQuery($adminId)->get();
    }

    public function getLastCompletedPeriodId(): int
    {
        return $this->model->where('is_completed', PeriodCompleteEnum::CALCULATED->value)
            ->orderByDesc('id')
            ->pluck('id')
            ->first();
    }

    private function buildPeriodQuery(int $adminId)
    {
        return $this->model
            ->with([
                'histories' => function ($query) use ($adminId) {
                    $query->where('user_id', $adminId)
                        ->select('period_id', 'tgv', 'user_id');
                },
            ])
            ->orderByDesc('id');
    }

    public function updateCurrentPeriodCompletedStatus(): int
    {
        return $this->model->where('is_completed', PeriodCompleteEnum::NOT_CALCULATED->value)
            ->update([
                'is_completed' => PeriodCompleteEnum::CALCULATED->value,
            ]);
    }

    public function getNextPeriodId(int $periodId): ?int
    {
        $nextPeriod = $this->model
            ->where('id', '>', $periodId)
            ->first();

        return $nextPeriod?->id;
    }
}
