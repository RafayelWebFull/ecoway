<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\NotificationTypeEnum;
use App\Enums\UserActivityEnum;
use App\Repository\UserRepositoryInterface;
use App\Services\NotificationService;
use App\Services\Retired\RetiredUserService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

final class RemoveUsersWhenRetiredCommand extends Command
{
    protected $signature = 'users:remove-when-retired';

    protected $description = 'Remove users when retired';

    private const CHUNK_SIZE = 500;

    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
        private readonly RetiredUserService $retiredUserService,
        private readonly NotificationService $notificationService,
    )
    {
        parent::__construct();
    }

    public function handle(): void
    {
        $startedAt = microtime(true);
        $successPoint = (int) config('ecoway-conf.success_point');

        $bulkReactivated = $this->userRepository->reactivateUsersReachedSuccessPoint($successPoint);

        $readyUsersQuery = $this->userRepository->getReadyUsersForRemove();
        $candidateIds = (clone $readyUsersQuery)->pluck('users.id')->all();
        $totalCandidates = count($candidateIds);

        $reactivatedCount = 0;
        $removedCount = 0;
        $skippedWithoutParent = 0;

        foreach (array_chunk($candidateIds, self::CHUNK_SIZE) as $chunkIds) {
            $readyUsers = $this->userRepository->getUsersForRetirementByIds($chunkIds);

            foreach ($readyUsers as $readyUser) {
                if ($readyUser->point >= $successPoint) {
                    $readyUser->update([
                        'retired' => UserActivityEnum::ACTIVE->value
                    ]);
                    ++$reactivatedCount;
                    continue;
                }

                if (!$readyUser->parent) {
                    ++$skippedWithoutParent;
                    continue;
                }

                $this->sendRemoveRetiredNotification(NotificationTypeEnum::NEW_PARTNER_VIA_RETIRED_MENTOR->value, $readyUser->parent);
                $this->retiredUserService->removeRetiredUsers($readyUser);
                ++$removedCount;
            }
        }

        $processedCount = $removedCount + $reactivatedCount + $skippedWithoutParent;
        $missedCount = max($totalCandidates - $processedCount, 0);
        $durationMs = (int) round((microtime(true) - $startedAt) * 1000);

        if ($missedCount > 0 || $skippedWithoutParent > 0) {
            Log::channel('bonus')->warning('users:remove-when-retired discrepancies detected', [
                'candidates' => $totalCandidates,
                'bulk_reactivated' => $bulkReactivated,
                'reactivated_during_iteration' => $reactivatedCount,
                'removed' => $removedCount,
                'skipped_without_parent' => $skippedWithoutParent,
                'missed_after_processing' => $missedCount,
                'duration_ms' => $durationMs,
            ]);

            return;
        }

        Log::channel('bonus')->info('users:remove-when-retired completed', [
            'candidates' => $totalCandidates,
            'bulk_reactivated' => $bulkReactivated,
            'reactivated_during_iteration' => $reactivatedCount,
            'removed' => $removedCount,
            'duration_ms' => $durationMs,
        ]);
    }

    private function sendRemoveRetiredNotification(int $notificationType, object $user): void
    {
        $this->notificationService->createNotification($user, $notificationType);
    }
}
