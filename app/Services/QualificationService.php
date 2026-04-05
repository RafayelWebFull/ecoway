<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Rank\RankPGVEnum;
use App\Enums\Rank\RanksEnum;
use App\Enums\Rank\RankShortsEnum;
use App\Enums\Rank\RankTGVEnum;
use App\Jobs\UpdateUserQualificationJob;
use App\Repository\PeriodRepositoryInterface;
use App\Repository\UserQualificationRepositoryInterface;
use App\Repository\UserRepositoryInterface;
use Illuminate\Support\Facades\Log;

final readonly class QualificationService
{
    public function __construct(
        private UserRepositoryInterface $userRepository,
        private UserQualificationRepositoryInterface $userQualificationRepository,
        private PeriodRepositoryInterface $periodRepository,
    ) {}

    public function updateUserQualification(int $userId): void
    {
        dispatch(new UpdateUserQualificationJob($userId))->onQueue('qualifications');
    }

    public function updateUpwardsTreeQualifications(int $userId): void
    {
        $parents = $this->userRepository->getParents($userId);
        foreach ($parents as $parent) {
            $this->checkAndUpdateUserQualifications($parent->id);
        }
    }

    public function checkAndUpdateUserQualifications(int $userId): void
    {
        $tgv = $this->userRepository->calculateUserTGV($userId);
        $this->userQualificationRepository->updateWhere(
            ['user_id' => $userId],
            ['tgv' => $tgv]
        );

        $pgv = $this->userRepository->calculateUserPGV($userId);

        $this->userQualificationRepository->updateWhere(
            ['user_id' => $userId],
            ['pgv' => $pgv]
        );

        $this->updateUserRank($userId);
    }

    /**
     * Recalculate and update user rank (public wrapper for commands)
     */
    public function recalculateUserRank(int $userId): void
    {
        $this->updateUserRank($userId);
    }

    /**
     * Update User Rank
     */
    private function updateUserRank(int $userId): void
    {
        $currentUser = $this->userRepository->find($userId);
        if (! $currentUser) {
            return;
        }
        Log::info('Before Update rank');
        $newRankId = 0;

        if ($currentUser->point < config('ecoway-conf.success_point')) {
            $currentUser->update(['rank_id' => $newRankId]);
            Log::info('User Rank updated');

            return;
        }

        $ranksTree = $this->getChildRanks($currentUser->ssid);

        $userQualification = $this->userQualificationRepository->firstWhere(['user_id' => $userId]);
        $userPGV = $userQualification->pgv;
        $userTGV = $userQualification->tgv;

        //Todo This logs for developer mode
        Log::info("Update User Rank - $currentUser->ssid");
        Log::info("User PGV is - $userPGV");
        Log::info("User TGV is - $userTGV");

        $rankConditions = [
            ['rank' => RanksEnum::MANAGER1_ID->value, 'conditions' => [
                $userPGV >= RankPGVEnum::M1->value(),
            ]],
            ['rank' => RanksEnum::MANAGER2_ID->value, 'conditions' => [
                $userPGV >= RankPGVEnum::M2->value(),
            ]],
            ['rank' => RanksEnum::MANAGER3_ID->value, 'conditions' => [
                $userPGV >= RankPGVEnum::M3->value(),
            ]],
            ['rank' => RanksEnum::DIRECTOR_ID->value, 'conditions' => [
                $userPGV >= RankPGVEnum::D->value(),
            ]],
            ['rank' => RanksEnum::DIRECTOR1_ID->value, 'conditions' => [
                $ranksTree[RanksEnum::DIRECTOR1_ID->value][RankShortsEnum::D->value] > 0,
                $userPGV >= RankPGVEnum::D1->value(),
            ]],
            ['rank' => RanksEnum::DIRECTOR2_ID->value, 'conditions' => [
                $ranksTree[RanksEnum::DIRECTOR2_ID->value][RankShortsEnum::D->value] >= 2,
                $userPGV >= RankPGVEnum::D2->value(),
            ]],
            ['rank' => RanksEnum::DIRECTOR3_ID->value, 'conditions' => [
                $ranksTree[RanksEnum::DIRECTOR3_ID->value][RankShortsEnum::D->value] >= 3,
                $userPGV >= RankPGVEnum::D3->value(),
            ]],
            ['rank' => RanksEnum::LEADER_ID->value, 'conditions' => [
                $ranksTree[RanksEnum::LEADER_ID->value][RankShortsEnum::D->value] >= 4,
                $userPGV >= RankPGVEnum::L->value(),
            ]],
            ['rank' => RanksEnum::LEADER1_ID->value, 'conditions' => [
                $ranksTree[RanksEnum::LEADER1_ID->value][RankShortsEnum::D->value] >= 3,
                ($ranksTree[RanksEnum::LEADER1_ID->value][RankShortsEnum::D3->value] ?? 0) > 0,
                $userPGV >= RankPGVEnum::L1->value(),
                $userTGV >= RankTGVEnum::L1->value(),
            ]],
            ['rank' => RanksEnum::LEADER2_ID->value, 'conditions' => [
                $ranksTree[RanksEnum::LEADER2_ID->value][RankShortsEnum::D->value] >= 2,
                ($ranksTree[RanksEnum::LEADER2_ID->value][RankShortsEnum::D3->value] ?? 0) >= 2,
                $userPGV >= RankPGVEnum::L2->value(),
                $userTGV >= RankTGVEnum::L2->value(),
            ]],
            ['rank' => RanksEnum::LEADER3_ID->value, 'conditions' => [
                $ranksTree[RanksEnum::LEADER3_ID->value][RankShortsEnum::D->value] >= 1,
                ($ranksTree[RanksEnum::LEADER3_ID->value][RankShortsEnum::D3->value] ?? 0) >= 3,
                $userPGV >= RankPGVEnum::L3->value(),
                $userTGV >= RankTGVEnum::L3->value(),
            ]],
            ['rank' => RanksEnum::ELITE_LEADER_ID->value, 'conditions' => [
                $ranksTree[RanksEnum::ELITE_LEADER_ID->value][RankShortsEnum::L->value] >= 4,
                $userPGV >= RankPGVEnum::EL->value(),
                $userTGV >= RankTGVEnum::EL->value(),
            ]],
            ['rank' => RanksEnum::ELITE_LEADER1_ID->value, 'conditions' => [
                $ranksTree[RanksEnum::ELITE_LEADER1_ID->value][RankShortsEnum::L->value] >= 2,
                $ranksTree[RanksEnum::ELITE_LEADER1_ID->value][RankShortsEnum::L3->value] > 0,
                $ranksTree[RanksEnum::ELITE_LEADER1_ID->value][RankShortsEnum::EL->value] > 0,
                $userPGV >= RankPGVEnum::EL1->value(),
                $userTGV >= RankTGVEnum::EL1->value(),
            ]],
            ['rank' => RanksEnum::ELITE_LEADER2_ID->value, 'conditions' => [
                $ranksTree[RanksEnum::ELITE_LEADER2_ID->value][RankShortsEnum::L->value] >= 2,
                $ranksTree[RanksEnum::ELITE_LEADER2_ID->value][RankShortsEnum::EL->value] >= 2,
                $userPGV >= RankPGVEnum::EL2->value(),
                $userTGV >= RankTGVEnum::EL2->value(),
            ]],
            ['rank' => RanksEnum::ELITE_LEADER3_ID->value, 'conditions' => [
                $ranksTree[RanksEnum::ELITE_LEADER3_ID->value][RankShortsEnum::L->value] >= 1,
                $ranksTree[RanksEnum::ELITE_LEADER3_ID->value][RankShortsEnum::EL->value] >= 3,
                $userPGV >= RankPGVEnum::EL3->value(),
                $userTGV >= RankTGVEnum::EL3->value(),
            ]],
        ];
        foreach ($rankConditions as $condition) {
            if (array_reduce($condition['conditions'], fn ($carry, $item) => $carry && $item, true)) {
                $newRankId = $condition['rank'];
            }
        }

        $currentUser->update(['rank_id' => $newRankId]);
        Log::info('User Rank updated');
    }

    public function getChildRanks(int $userId): array
    {
        $childrenRanks = $this->userRepository->getChildrenRanks($userId);

        $childrenRanksArr = [];
        foreach ($childrenRanks as $item) {
            $rank = $item->rank_id;
            if (isset($childrenRanksArr[$rank])) {
                $childrenRanksArr[$rank]++;
            } else {
                $childrenRanksArr[$rank] = 1;
            }
        }

        $issetRanks = [
            RanksEnum::ELITE_LEADER3_ID->value => [
                RankShortsEnum::EL->value => 3,
                RankShortsEnum::L->value => 0,
            ],
            RanksEnum::ELITE_LEADER2_ID->value => [
                RankShortsEnum::EL->value => 2,
                RankShortsEnum::L->value => 0,
            ],
            RanksEnum::ELITE_LEADER1_ID->value => [
                RankShortsEnum::EL->value => 1,
                RankShortsEnum::L3->value => 1,
                RankShortsEnum::L->value => 0,
            ],
            RanksEnum::ELITE_LEADER_ID->value => [
                RankShortsEnum::L->value => 0,
            ],
            RanksEnum::LEADER3_ID->value => [
                RankShortsEnum::D3->value => 3,
                RankShortsEnum::D->value => 0,
            ],
            RanksEnum::LEADER2_ID->value => [
                RankShortsEnum::D3->value => 2,
                RankShortsEnum::D->value => 0,
            ],
            RanksEnum::LEADER1_ID->value => [
                RankShortsEnum::D3->value => 1,
                RankShortsEnum::D->value => 0,
            ],
            RanksEnum::LEADER_ID->value => [
                RankShortsEnum::D->value => 0,
            ],
            RanksEnum::DIRECTOR3_ID->value => [
                RankShortsEnum::D->value => 0,
            ],
            RanksEnum::DIRECTOR2_ID->value => [
                RankShortsEnum::D->value => 0,
            ],
            RanksEnum::DIRECTOR1_ID->value => [
                RankShortsEnum::D->value => 0,
            ],
        ];

        foreach ($issetRanks as $key => $value) {
            if ($key > RanksEnum::ELITE_LEADER1_ID->value) {
                $maxRankElCnt = $issetRanks[$key][RankShortsEnum::EL->value];

                $sumEl = 0;
                $sumL = 0;
                foreach ($childrenRanksArr as $r => $cnt) {
                    if ($r >= RanksEnum::LEADER_ID->value && $r <= RanksEnum::LEADER3_ID->value) {
                        $sumL += $cnt;
                    }
                    if ($r > RanksEnum::LEADER3_ID->value) {
                        $sumEl += $cnt;
                    }
                }

                if ($sumEl > $maxRankElCnt) {
                    $overEl = $sumEl - $maxRankElCnt;
                    $sumEl = $maxRankElCnt;

                    $sumL = $sumL + $overEl;
                }

                $issetRanks[$key][RankShortsEnum::EL->value] = $sumEl;
                $issetRanks[$key][RankShortsEnum::L->value] = $sumL;
            }
            if ($key === RanksEnum::ELITE_LEADER1_ID->value) {

                $maxRankElCnt = $issetRanks[$key][RankShortsEnum::EL->value];

                $maxRankL3Cnt = $issetRanks[$key][RankShortsEnum::L3->value];

                $issetRanks[$key][RankShortsEnum::EL->value] = 0;
                $issetRanks[$key][RankShortsEnum::L3->value] = 0;

                $sumEL = 0;
                $sumL3 = 0;
                $sumL = 0;
                foreach ($childrenRanksArr as $r => $cnt) {
                    if ($r >= RanksEnum::LEADER_ID->value && $r < RanksEnum::LEADER3_ID->value) {
                        $sumL += $cnt;
                    }
                    if ($r >= RanksEnum::LEADER3_ID->value && $r < RanksEnum::ELITE_LEADER_ID->value) {
                        $sumL3 += $cnt;
                    }
                    if ($r >= RanksEnum::ELITE_LEADER_ID->value) {
                        $sumEL += $cnt;
                    }
                }
                if ($sumEL > $maxRankElCnt) {
                    $overEl = $sumEL - $maxRankElCnt;
                    $sumEL = $maxRankElCnt;
                    $sumL3 = $sumL3 + $overEl;

                    if ($sumL3 > $maxRankL3Cnt) {
                        $overL3 = $sumL3 - $maxRankL3Cnt;
                        $sumL3 = $maxRankL3Cnt;
                        $sumL = $sumL + $overL3;
                    }
                }

                $issetRanks[$key][RankShortsEnum::EL->value] = $sumEL;
                $issetRanks[$key][RankShortsEnum::L3->value] = $sumL3;
                $issetRanks[$key][RankShortsEnum::L->value] = $sumL;
            }
            if ($key === RanksEnum::ELITE_LEADER_ID->value) {
                $sumL = 0;
                foreach ($childrenRanksArr as $r => $cnt) {
                    if ($r >= RanksEnum::LEADER_ID->value) {
                        $sumL += $cnt;
                    }
                }

                $issetRanks[$key][RanksEnum::LEADER_ID->value] = $sumL;
            }
            if ($key >= RanksEnum::LEADER1_ID->value && $key <= RanksEnum::LEADER3_ID->value) {
                // Handle Leader 1, 2, and 3 (all require Director 3 branches)
                // Store required Director 3 count before resetting
                $maxRankD3Cnt = $issetRanks[$key][RankShortsEnum::D3->value] ?? 0;

                $sumD3 = 0;
                $sumD = 0;
                foreach ($childrenRanksArr as $r => $cnt) {
                    if ($r === RanksEnum::DIRECTOR3_ID->value) {
                        $sumD3 += $cnt;
                    }
                    if ($r >= RanksEnum::DIRECTOR_ID->value && $r < RanksEnum::LEADER_ID->value) {
                        $sumD += $cnt;
                    }
                }

                // Director 3 branches count towards both D3 and D requirements
                // If we have more D3 than needed, overflow goes to D
                if ($sumD3 > $maxRankD3Cnt) {
                    $overD3 = $sumD3 - $maxRankD3Cnt;
                    $sumD += $overD3;
                    $sumD3 = $maxRankD3Cnt;
                }

                // Update with calculated values
                $issetRanks[$key][RankShortsEnum::D3->value] = $sumD3;
                $issetRanks[$key][RanksEnum::DIRECTOR_ID->value] = $sumD;
            }
            if ($key >= RanksEnum::DIRECTOR1_ID->value && $key <= RanksEnum::LEADER_ID->value) {
                $sumD = 0;
                foreach ($childrenRanksArr as $r => $cnt) {
                    if ($r >= RanksEnum::DIRECTOR_ID->value) {
                        $sumD += $cnt;
                    }
                }
                $issetRanks[$key][RankShortsEnum::D->value] = $sumD;
            }
        }

        return $issetRanks;
    }

    public function updateUsersChildrenCountAfterChangeUserMentor(int $newParentId, int $oldParentId): void
    {
        $oldParents = $this->userRepository->getParents($oldParentId);
        $newParents = $this->userRepository->getParents($newParentId);

        foreach ($oldParents as $oldParent) {
            $this->updateUserChildrenCount($oldParent->id);
        }

        foreach ($newParents as $newParent) {
            $this->updateUserChildrenCount($newParent->id);
        }
    }

    public function updateUserChildrenCount(int $userId): void
    {
        $currentPeriodStartDate = $this->periodRepository->getCurrentPeriodStartDate();
        $activePoint = config('ecoway-conf.success_point');
        $allUserChildrenCount = $this->userRepository->getCountChildren($userId);
        $newUserChildrenCount = $this->userRepository->getCountChildren($userId, $currentPeriodStartDate);
        $activeUserChildrenCount = $this->userRepository->getCountChildren($userId, null, (int) $activePoint);
        $this->userQualificationRepository->updateWhere(
            [
                'user_id' => $userId,
            ],
            [
                'follower_count' => $allUserChildrenCount,
                'new_follower_count' => $newUserChildrenCount,
                'active_follower_count' => $activeUserChildrenCount,
            ]
        );
    }

    public function updateUserChildrenCountAfterBonusCalculation(int $userId): void
    {
        $allUserChildrenCount = $this->userRepository->getCountChildren($userId);

        $this->userQualificationRepository->updateWhere(
            [
                'user_id' => $userId,
            ],
            [
                'follower_count' => $allUserChildrenCount,
            ]
        );
    }
}
