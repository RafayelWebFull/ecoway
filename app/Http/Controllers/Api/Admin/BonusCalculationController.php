<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\BonusCacheKey;
use App\Http\Controllers\Controller;
use App\Services\BonusCalculationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

final class BonusCalculationController extends Controller
{
    public function __construct(
        private readonly BonusCalculationService $bonusCalculationService
    ) {}

    public function startCalculation(): JsonResponse
    {
        $isStarted = $this->bonusCalculationService->startCalculation();

        if ($isStarted) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function checkStatus(): JsonResponse
    {
        $userCount = Cache::get(BonusCacheKey::USERS_COUNT->value, 0);
        $processed = Cache::get(BonusCacheKey::PROCESSED_COUNT->value, 0);
        $startTime = Cache::get(BonusCacheKey::START_TIME->value, 0);
        $endTime = Cache::get(BonusCacheKey::END_TIME->value, 0);

        $progress = $userCount > 0
            ? floor(($processed / $userCount) * 100)
            : 0;

        $time = $endTime ?: now();

        $processTime = $startTime
            ? $time->diff(Carbon::parse($startTime))->format('%H:%I:%S')
            : '00:00:00';

        return response()->json([
            'progress_percent' => $progress,
            'process_time'     => $processTime,
            'is_in_process'    => Cache::get(BonusCacheKey::IS_IN_PROCESS->value, false),
            'is_failed'        => Cache::get(BonusCacheKey::IS_FAILED->value, false),
        ]);
    }

    public function finalize(): JsonResponse
    {
        $keys = [
            BonusCacheKey::USERS_COUNT->value,
            BonusCacheKey::START_TIME->value,
            BonusCacheKey::PROCESSED_COUNT->value,
            BonusCacheKey::IS_IN_PROCESS->value,
            BonusCacheKey::IS_FAILED->value,
            BonusCacheKey::END_TIME->value,
        ];

        foreach ($keys as $key) {
            Cache::forget($key);
        }

        return $this->response200();
    }
}
