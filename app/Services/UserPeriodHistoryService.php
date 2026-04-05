<?php

namespace App\Services;

use App\Models\User;
use App\Repository\Mongo\UserPeriodHistoryRepositoryInterface;
use App\Repository\PeriodRepositoryInterface;
use App\Repository\UserRepositoryInterface;

final readonly class UserPeriodHistoryService
{
    public function __construct(
        private UserPeriodHistoryRepositoryInterface $userPeriodHistoryRepository,
        private PeriodRepositoryInterface $periodRepository,
        private UserRepositoryInterface $userRepository
    ) {}

    public function saveCurrentPeriod(User $user): void
    {
        $period = $this->periodRepository->getCurrentPeriod();

        $currentPeriodHistoryData = [
            'period_id' => $period->id,
            'level' => $user->getLevel(),
            'rank_id' => $user->rank_id,
            'role_id' => $user->roles()->first()->id ?? null,
            'ssid' => $user->ssid,
            'parent_ssid' => $user->parent_ssid,
            'name' => $user->name,
            'email' => $user->email,
            'phone_number' => $user->phone_number,
            'pos' => $user->qualification->pos,
            'pv' => $user->point,
            'pgv' => $user->qualification->pgv,
            'tgv' => $user->qualification->tgv,
            'follower_count' => $user->qualification->follower_count,
            'new_follower_count' => $user->qualification->new_follower_count,
            'active_follower_count' => $user->qualification->active_follower_count,
            'is_blocked' => $user->is_blocked,
            'is_priority' => $user->is_priority,
            'is_blocked_for_priority' => $user->is_blocked_for_priority,
            'retired' => $user->retired,
            'registered_at' => $user->created_at,
        ];
        $this->userPeriodHistoryRepository->create($currentPeriodHistoryData);
    }

    public function saveHistory(int $periodId, array $userHistories): void
    {
        foreach ($userHistories as $userHistory) {
            $user = $this->userRepository->firstWhere(['ssid' => $userHistory['ssid']]);
            $historyData = [
                'period_id' => $periodId,
                'level' => $userHistory['level'],
                'rank_id' => $userHistory['rank'] ?? 0,
                'role_id' => $user?->roles()->first()->id ?? null,
                'ssid' => $userHistory['ssid'],
                'parent_ssid' => $userHistory['parent_ssid'],
                'name' => $userHistory['name'],
                'email' => $userHistory['email'],
                'phone_number' => $userHistory['phone_number'],
                'pos' => $userHistory['pos'],
                'pv' => $userHistory['points'] ?? 0,
                'pgv' => $userHistory['pgv'] ?? 0,
                'tgv' => $userHistory['tgv'] ?? 0,
                'follower_count' => $userHistory['follower_count'] ?? 0,
                'new_follower_count' => $userHistory['new_follower_count'] ?? 0,
                'active_follower_count' => $userHistory['active_follower_count'] ?? 0,
                'is_blocked' => $userHistory['is_blocked'] ?? 0,
                'is_priority' => $userHistory['is_priority'] ?? 0,
                'is_blocked_for_priority' => $userHistory['is_blocked_for_priority'] ?? 0,
                'retired' => $userHistory['retired'] ?? 0,
                'registered_at' => $userHistory['created_at'],
            ];
            $this->userPeriodHistoryRepository->create($historyData);
        }
    }
}
