<?php

namespace App\Services;

use App\Enums\AccountActivityTrackingTypeEnum;
use App\Enums\NotificationTypeEnum;
use App\Enums\Rank\RankPGVEnum;
use App\Enums\Rank\RanksEnum;
use App\Enums\Rank\RankShortsEnum;
use App\Enums\Rank\RankTGVEnum;
use App\Enums\RoleEnum;
use App\Enums\UserTopTypeEnum;
use App\Formatters\Interfaces\GetMatchesUserRequestFormatterInterface;
use App\Formatters\Interfaces\GetPartnersListForAdminRequestFormatterInterface;
use App\Formatters\Interfaces\GetUsersGroupByRankRequestFormatterInterface;
use App\Formatters\Interfaces\GetUsersInNewPeriodForPartnerRequestFormatterInterface;
use App\Formatters\Interfaces\GetUserWithChildrenRequestFormatterInterface;
use App\Jobs\ExportUserJob;
use App\Jobs\UpdateUserQualificationsAndFollowersAfterMentorChangeJob;
use App\Repository\FileRepositoryInterface;
use App\Repository\HistoryRepositoryInterface;
use App\Repository\Mongo\UserPeriodHistoryRepositoryInterface;
use App\Repository\OrderRepositoryInterface;
use App\Repository\PeriodRepositoryInterface;
use App\Repository\RetiredUserRepositoryInterface;
use App\Repository\UpdateProfileRequestRepositoryInterface;
use App\Repository\UserQualificationRepositoryInterface;
use App\Repository\UserRepositoryInterface;
use App\Repository\UserSettingsRepositoryInterface;
use App\Repository\UserShippingAddressRepositoryInterface;
use App\Traits\HandlesUserRetirement;
use App\Traits\RoundsFloats;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

final class UserService extends BaseService
{
    use RoundsFloats, HandlesUserRetirement;

    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
        private readonly UserShippingAddressRepositoryInterface $userShippingAddressRepository,
        private readonly UpdateProfileRequestRepositoryInterface $updateProfileRequestRepository,
        private readonly FileRepositoryInterface $fileRepository,
        private readonly GetUserWithChildrenRequestFormatterInterface $getUserWithChildrenRequestFormatter,
        private readonly OrderRepositoryInterface $orderRepository,
        private readonly RetiredUserRepositoryInterface $retiredUserRepository,
        private readonly UserSettingsRepositoryInterface $userSettingsRepository,
        private readonly UserQualificationRepositoryInterface $userQualificationRepository,
        private readonly HistoryRepositoryInterface $historyRepository,
        private readonly GetUsersInNewPeriodForPartnerRequestFormatterInterface $getUsersInNewPeriodForPartnerRequestFormatter,
        private readonly PeriodRepositoryInterface $periodRepository,
        private readonly GetUsersGroupByRankRequestFormatterInterface $getChildrenGroupByRankRequestFormatter,
        private readonly GetPartnersListForAdminRequestFormatterInterface $getPartnersListForAdminRequestFormatter,
        private readonly GetMatchesUserRequestFormatterInterface $getMatchesUserRequestFormatter,
        private readonly UserPeriodHistoryRepositoryInterface $userPeriodHistoryRepository,
        private readonly NotificationService $notificationService,
        private readonly AccountActivityService $accountActivityService,
        private readonly QualificationService $qualificationService,
    ) {}

    public function profile(int $userId): object
    {
        return $this->userRepository->find($userId);
    }

    public function getShippingAddress(): mixed
    {
        $address = $this->userShippingAddressRepository->firstWhere(['user_id' => auth()->id()]);

        if ($address) {
            return $address;
        }

        return [];
    }

    public function update(array $data): object|false
    {
        try {
            DB::beginTransaction();
            $user = $this->userRepository->firstWhere(['id' => $data['user_id']]);
            $user->update($data);
            if (isset($data['profile_image'])) {
                $profileFolder = config('storageFolder.user_profile');
                $file = $this->uploadMedia(
                    $data['profile_image'],
                    $profileFolder,
                )['name'];
                $this->fileRepository->uploadFile(
                    $file,
                    $user,
                    $profileFolder,
                    $profileFolder,
                );
            }

            if (isset($data['document_image'])) {
                $documentFolder = config('storageFolder.user_document');
                $file = $this->uploadMedia(
                    $data['document_image'],
                    $documentFolder,
                )['name'];
                $this->fileRepository->uploadFile(
                    $file,
                    $user,
                    $documentFolder,
                    $documentFolder,
                );
            }
            $user->settings->update($data);
            $updateRequests = $this->updateProfileRequestRepository->findWhere(['user_id' => $user->id]);

            $updateRequests->each(function ($updateRequest) {
                $updateRequest->delete();
            });
            $this->notificationService->createNotification($user, NotificationTypeEnum::ACCOUNT_DETAILS_CHANGED->value);
            DB::commit();

            return $user;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getUserWithChildren(array $filters): array|false
    {
        try {
            $authUser = auth()->user();
            $userSsid = $authUser->ssid;

            if ($authUser->hasRole(RoleEnum::SUPPORT_MANAGER_ACCOUNT->label())) {
                $userSsid = config('transactionInfo.user_ssid');
            }

            $formatedFilters = ($this->getUserWithChildrenRequestFormatter)($filters);
            $periodId = $formatedFilters->getPeriodId();
            $currentPeriodStartDate = $this->periodRepository->getCurrentPeriodStartDate();
            $result['isPeriod'] = false;

            $childrenSsids = array_column($this->userRepository->getChildrenByUser($userSsid), 'ssid');

            if ($periodId) {
                $periodStartDate = $this->periodRepository->find($periodId)->start_date;
                $result['isPeriod'] = true;
                $result['data'] = $this->userPeriodHistoryRepository->getUserWithChildrenFromArchive($filters, $formatedFilters, $userSsid, $periodStartDate, $childrenSsids);
            } else {
                $result['data'] = $this->userRepository->getUserWithChildren($filters, $formatedFilters, $authUser, $currentPeriodStartDate);
            }

            return $result;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }


    public function getUserMentors(array $validatedData): array
    {
        $userId = auth()->id();
        $childId = $validatedData['child_id'];
        $childLevel = $this->getLevelById($childId, $userId);
        $profileImageFolder = config('storageFolder.user_profile');

        return $this->userRepository->getUserMentors($userId, $childId, $childLevel, $profileImageFolder);
    }

    public function exportUserTree(array $filters): bool
    {
        try {
            $formattedFilters = ($this->getUserWithChildrenRequestFormatter)($filters);
            $user = auth()->user();

            dispatch(new ExportUserJob($formattedFilters, $user, $filters))->onQueue('export');

            return true;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getUsersInCurrentPeriodForPartner(array $filters): LengthAwarePaginator|false
    {
        try {
            $formatedFilters = ($this->getUsersInNewPeriodForPartnerRequestFormatter)($filters);
            $userSsid = auth()->user()->ssid;
            $currentPeriodStartDate = $this->periodRepository->getCurrentPeriodStartDate();

            return $this->userRepository->getUsersInPeriodForPartner(
                $currentPeriodStartDate,
                $formatedFilters,
                $userSsid
            );
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getLevelById(int $childId, int $userId): int
    {
        $pos = $this->userQualificationRepository->getUserPos($childId);

        // Ensure $userId exists in $pos and split the string
        $positions = explode('.', $pos);

        // Find the position of $userId in the hierarchy
        $userIndex = array_search($userId, $positions);

        // Calculate the level count from $userId to $childId
        return count(array_slice($positions, $userIndex));
    }

    public function getChildrenByUser(array $data): array|false
    {
        try {
            return $this->userRepository->getChildrenByUser(auth()->user()->ssid, $data['search'] ?? null);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getUserByReferralCode(array $data): object|false
    {
        try {
            return $this->userRepository->getByReferralCode($data['referral_code']);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getTopUsers(): array|false
    {
        try {
            $profileImageFolder = config('storageFolder.user_profile');
            $data['top_highest_pgv'] = $this->userRepository->getTopHighestPgvUsers($profileImageFolder);
            $data['top_best_recruiter'] = $this->userRepository->getTopBestRecruiters($profileImageFolder);
            $data['top_best_mentor'] = $this->userRepository->getTopMentors($profileImageFolder);

            $data['blocked_users_for_top_highest_pgv'] = $this->userRepository->getTopHighestPgvBlockedUsers();
            $data['blocked_users_for_top_best_recruiter'] = $this->userRepository->getTopBestBlockedRecruiters();
            $data['blocked_users_for_top_best_mentor'] = $this->userRepository->getTopBlockedMentors();

            return $data;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getUserBySsid(array $data): object|false
    {
        try {
            return $this->userRepository->firstWhere([
                'ssid' => $data['ssid'],
            ]);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function searchUserByNameSsid(array $data): object|false
    {
        try {
            return $this->userRepository->searchUserByNameSsid($data['search']);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getUserForBranchOrder(array $data): object|false
    {
        try {
            $user = $this->userRepository->find($data['user_id']);

            $user->is_in_top = $this->checkUserInTop($user);
            $user->is_first_activation = ! $user->firstActivationHistory?->created_at;
            $user->best_rank = $this->historyRepository->getBestRank($user->id) ?: 0;
            $user->characteristics_count = $user->comments->count();

            return $user;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getOneYearData(): object|false
    {
        try {
            $user = auth()->user();
            $userPeriodIds = $this->periodRepository->getUserPeriodIds($user->created_at);

            return $this->historyRepository->getUserPeriodHistory($user->id, $userPeriodIds);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getUserTeam(): array
    {
        $user = auth()->user();
        $userQualification = $this->userQualificationRepository->firstWhere(['user_id' => $user->id]);

        $data['total_children_count'] = $userQualification->follower_count;
        $data['current_period_children_count'] = $userQualification->new_follower_count;
        $data['active_children_count'] = $userQualification->active_follower_count;
        $data['first_line_children_count'] = $this->userRepository->getFirstLineChildrenCount($user->ssid);

        return $data;
    }

    public function getActivityInfo(): array|false
    {
        try {
            $user = auth()->user();
            $activePoint = config('ecoway-conf.success_point');
            $data['bestRank'] = $this->historyRepository->getBestRank($user->id) ?: 0;
            $data['activeThisMonth'] = $user->point >= $activePoint;

            return $data;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getUsersGroupByRank(array $filters): array|false
    {
        try {
            $formattedFilters = ($this->getChildrenGroupByRankRequestFormatter)($filters);
            $authUser = auth()->user();

            $userSsid = ! $authUser->roles->isEmpty() ? config('transactionInfo.user_ssid') : $authUser->ssid;
            $users = $this->userRepository->getUsersGroupByRank($formattedFilters, $userSsid);
            $result = [];
            foreach ($users as $rankId => $userGroup) {
                $result[] = [
                    'rank_id' => $rankId,
                    'users' => $userGroup,
                ];
            }

            return $result;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getUsersInCurrentPeriodForAdmin(array $filters): LengthAwarePaginator|false
    {
        try {
            $formattedFilters = ($this->getUsersInNewPeriodForPartnerRequestFormatter)($filters);
            $userSsid = auth()->user()->ssid;
            $currentPeriodStartDate = $this->periodRepository->getCurrentPeriodStartDate();

            return $this->userRepository->getUsersInCurrentPeriodForAdmin(
                $currentPeriodStartDate,
                $formattedFilters,
                $userSsid
            );
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getUserById(array $data): object|false
    {
        try {
            return $this->userRepository->find($data['user_id']);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getUsersForAdmin(array $filters): LengthAwarePaginator|false
    {
        try {
            $formattedFilters = ($this->getPartnersListForAdminRequestFormatter)($filters);

            return $this->userRepository->getUsersForAdmin($formattedFilters);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getMatchesUsers(array $filters): array|object|false
    {
        try {
            $formattedFilters = ($this->getMatchesUserRequestFormatter)($filters);

            if (count($filters)) {
                return $this->userRepository->getMatchesUsers($formattedFilters);
            }

            return [];
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getLongestLevel(): int|false
    {
        try {
            return $this->userQualificationRepository->getLongestLevel()->level;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function updateByAdmin(array $data): object|false
    {
        try {
            DB::beginTransaction();
            $user = $this->userRepository->find($data['user_id']);

            // Ensure settings is loaded before storing old data
            $user->load('settings');
            $oldData = $user->toArray();

            if (! empty($data['parent_ssid'])) {
                $oldParentId = $user->parent->id;
                $newParentUser = $this->userRepository->findWhereFirst(['ssid' => $data['parent_ssid']]);
            }

            $user->update($data);
            $user->settings->update($data);

            // Ensure settings is loaded after update for correct comparison
            $user->load('settings');
            $updatedFields = $this->getChangedFields($oldData, $user->toArray());

            if (! empty($updatedFields)) {
                $this->accountActivityService->createChangeUserDataAccountActivities(
                    AccountActivityTrackingTypeEnum::UPDATE_USER_DATA->value,
                    $user,
                    $updatedFields
                );
            }

            if (isset($data['is_blocked']) && $data['is_blocked']) {
                $this->notificationService->createNotification($user, NotificationTypeEnum::BLOCKED_ACCOUNT->value);
            }

            if (isset($data['parent_ssid'])) {
                $this->changeUserMentor($user, $data['parent_ssid']);
            }

            if (isset($data['role'])) {
                $user->syncRoles(RoleEnum::from($data['role'])->label());
            }

            DB::commit();

            if (! empty($newParentUser) && ! empty($oldParentId)) {
                dispatch(new UpdateUserQualificationsAndFollowersAfterMentorChangeJob($newParentUser->id, $oldParentId))
                    ->onQueue('qualifications');
            }

            return $user->refresh();
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    private function getChangedFields(array $oldData, array $newData, string $parentKey = ''): array
    {
        $changes = [];

        foreach ($newData as $key => $newValue) {
            $fullKey = $parentKey ? "{$parentKey}.{$key}" : $key;
            $oldValue = $oldData[$key] ?? null;

            if ($key === 'updated_at') {
                continue;
            }

            if (is_array($newValue) && is_array($oldValue)) {
                // Recursively check nested arrays (e.g., settings fields)
                $nestedChanges = $this->getChangedFields($oldValue, $newValue, $fullKey);
                $changes = array_merge($changes, $nestedChanges);
            } elseif (is_array($newValue)) {
                // If old value is NULL but new value is an array, check only fields that were explicitly updated
                foreach ($newValue as $nestedKey => $nestedValue) {
                    $nestedOldValue = $oldValue[$nestedKey] ?? null;

                    // Only log this field if it's actually different
                    if ($nestedOldValue !== $nestedValue && isset($oldData[$key])) {
                        $changes["{$fullKey}.{$nestedKey}"] = [
                            'old' => $nestedOldValue ?? 'N/A',
                            'new' => $nestedValue,
                        ];
                    }
                }
            } elseif ($oldValue !== $newValue && isset($oldData[$key])) {
                // Log only if values are different and the field was originally present
                $changes[$fullKey] = [
                    'old' => $oldValue ?? 'N/A',
                    'new' => $newValue,
                ];
            }
        }

        return $changes;
    }

    private function changeUserMentor(object $user, int $newParentSsid): void
    {
        // Find the current parent based on the user's current parent ssid
        $oldParent = $this->userRepository->firstWhere(['ssid' => $user->parent->ssid]);

        // Find the new parent based on the new ssid provided
        $newParent = $this->userRepository->firstWhere(['ssid' => $newParentSsid]);

        // Get the positions (pos) of the old and new parents
        $oldParentPos = $this->userQualificationRepository->getUserPos($oldParent->id);
        $newParentPos = $this->userQualificationRepository->getUserPos($newParent->id);

        // If the new parent's pos is the same as the old one, no need for changes
        if ($oldParentPos === $newParentPos) {
            return;
        }

        // Construct old and new pos substrings for updating positions
        $oldPos = $oldParentPos.'.'.$user->id;
        $newPos = $newParentPos.'.'.$user->id;

        // Update the user's pos and all related users' pos values
        $this->userQualificationRepository->updatePosForUpdateMentor($oldPos, $newPos, $user->id);

        // Update the new parent's pos if necessary (to avoid duplicates)
        $this->userQualificationRepository->updateParentPosIfNecessary($newParentPos, $newParent->id);
    }

    public function deleteUser(array $data): int
    {
        try {
            $user = $this->userRepository->find($data['user_id']);
            $userNotCompletedOrdersCount = $this->orderRepository->getUserNotCompletedOrdersCount($user->id);
            if ($userNotCompletedOrdersCount) {
                return ResponseAlias::HTTP_CONFLICT;
            }
            DB::beginTransaction();
            $this->accountActivityService->createRegisterAccountActivities(AccountActivityTrackingTypeEnum::DELETED_PARTNER->value, $user);
            $this->removeUser($data['user_id']);
            DB::commit();

            return ResponseAlias::HTTP_OK;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return ResponseAlias::HTTP_BAD_REQUEST;
    }

    public function destroyPriorityContact(array $data): int
    {
        try {
            DB::beginTransaction();
            $user = $this->userRepository->find($data['user_id']);
            $user->update(['is_priority' => false]);
            $user->priorityContact()->delete();
            $this->accountActivityService->createRegisterAccountActivities(AccountActivityTrackingTypeEnum::REMOVED_PRIORITY_PARTNER->value, $user);
            DB::commit();

            return ResponseAlias::HTTP_OK;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return ResponseAlias::HTTP_BAD_REQUEST;
    }

    public function getPersonalProgress(): array
    {
        $user = auth()->user();
        $userQualification = $this->userQualificationRepository->firstWhere(['user_id' => $user->id]);
        $ranksTree = $this->qualificationService->getChildRanks($user->ssid);

        $userPGV = (float) $userQualification->pgv;
        $userTGV = (float) $userQualification->tgv;

        $rankConditions = $this->getRankConditions($userPGV, $userTGV, $ranksTree);

        $completedRankCondition = collect($rankConditions)->firstWhere('rank', $user->rank_id);
        $needToComplete = $this->getNextRankConditions($rankConditions, $user->rank_id, $userPGV, $userTGV);
        $userQualification['point'] = $user->point;

        return [
            'completed' => $completedRankCondition,
            'need_to_complete' => $needToComplete,
            'qualification' => $userQualification,
        ];
    }

    private function getNextRankConditions(array $rankConditions, int $currentRank, float $userPGV, float $userTGV): ?array
    {
        $nextRank = $currentRank + 1;
        $nextCondition = collect($rankConditions)->firstWhere('rank', $nextRank);

        if (! $nextCondition) {
            return null;
        }

        $nextCondition['conditions']['pgv'] = $this->roundValues(max(0, $nextCondition['conditions']['pgv']['must'] - $userPGV));

        if (isset($nextCondition['conditions']['tgv'])) {
            $nextCondition['conditions']['tgv'] = $this->roundValues(max(0, $nextCondition['conditions']['tgv']['must'] - $userTGV));
        }

        if (isset($nextCondition['conditions']['children'])) {
            foreach ($nextCondition['conditions']['children'] as &$child) {
                $child['mustCount'] = max(0, $child['mustCount'] - $child['have']);
            }
        }

        return $nextCondition;
    }

    private function buildConditions($rankId, $pgvMust, $userPGV, $userTGV, $ranksTree, $children = null, $tgvMust = null): array
    {
        $conditions = [
            'pgv' => [
                'must' => $pgvMust,
                'have' => $userPGV,
            ],
        ];

        if ($tgvMust) {
            $conditions['tgv'] = [
                'must' => $tgvMust,
                'have' => $userTGV,
            ];
        }

        if ($children) {
            $conditions['children'] = $children;
        }

        return [
            'rank' => $rankId,
            'conditions' => $conditions,
        ];
    }

    private function getRankConditions($userPGV, $userTGV, $ranksTree): array
    {
        return [
            $this->buildConditions(RanksEnum::MANAGER1_ID->value, RankPGVEnum::M1->value(), $userPGV, $userTGV, $ranksTree),
            $this->buildConditions(RanksEnum::MANAGER2_ID->value, RankPGVEnum::M2->value(), $userPGV, $userTGV, $ranksTree),
            $this->buildConditions(RanksEnum::MANAGER3_ID->value, RankPGVEnum::M3->value(), $userPGV, $userTGV, $ranksTree),
            $this->buildConditions(RanksEnum::DIRECTOR_ID->value, RankPGVEnum::M3->value(), $userPGV, $userTGV, $ranksTree),
            $this->buildConditions(RanksEnum::DIRECTOR1_ID->value, RankPGVEnum::D1->value(), $userPGV, $userTGV, $ranksTree, [
                [
                    'rank' => RanksEnum::DIRECTOR_ID->value,
                    'mustCount' => 1,
                    'have' => $ranksTree[RanksEnum::DIRECTOR1_ID->value][RankShortsEnum::D->value] ?? 0,
                ],
            ]),
            $this->buildConditions(RanksEnum::DIRECTOR2_ID->value, RankPGVEnum::D2->value(), $userPGV, $userTGV, $ranksTree, [
                [
                    'rank' => RanksEnum::DIRECTOR_ID->value,
                    'mustCount' => 2,
                    'have' => $ranksTree[RanksEnum::DIRECTOR2_ID->value][RankShortsEnum::D->value] ?? 0,
                ],
            ]),
            $this->buildConditions(RanksEnum::DIRECTOR3_ID->value, RankPGVEnum::D3->value(), $userPGV, $userTGV, $ranksTree, [
                [
                    'rank' => RanksEnum::DIRECTOR_ID->value,
                    'mustCount' => 3,
                    'have' => $ranksTree[RanksEnum::DIRECTOR3_ID->value][RankShortsEnum::D->value] ?? 0,
                ],
            ]),
            $this->buildConditions(RanksEnum::LEADER_ID->value, RankPGVEnum::L->value(), $userPGV, $userTGV, $ranksTree, [
                [
                    'rank' => RanksEnum::DIRECTOR_ID->value,
                    'mustCount' => 4,
                    'have' => $ranksTree[RanksEnum::LEADER_ID->value][RankShortsEnum::D->value] ?? 0,
                ],
            ]),
            $this->buildConditions(RanksEnum::LEADER1_ID->value, RankPGVEnum::L1->value(), $userPGV, $userTGV, $ranksTree, [
                [
                    'rank' => RanksEnum::DIRECTOR_ID->value,
                    'mustCount' => 3,
                    'have' => $ranksTree[RanksEnum::LEADER1_ID->value][RankShortsEnum::D->value] ?? 0,
                ],
                [
                    'rank' => RanksEnum::DIRECTOR3_ID->value,
                    'mustCount' => 1,
                    'have' => $ranksTree[RanksEnum::LEADER1_ID->value][RankShortsEnum::D3->value] ?? 0,
                ],
            ], RankTGVEnum::L1->value()),
            $this->buildConditions(RanksEnum::LEADER2_ID->value, RankPGVEnum::L2->value(), $userPGV, $userTGV, $ranksTree, [
                [
                    'rank' => RanksEnum::DIRECTOR_ID->value,
                    'mustCount' => 2,
                    'have' => $ranksTree[RanksEnum::LEADER2_ID->value][RankShortsEnum::D->value] ?? 0,
                ],
                [
                    'rank' => RanksEnum::DIRECTOR3_ID->value,
                    'mustCount' => 2,
                    'have' => $ranksTree[RanksEnum::LEADER2_ID->value][RankShortsEnum::D3->value] ?? 0,
                ],
            ], RankTGVEnum::L2->value()),
            $this->buildConditions(RanksEnum::LEADER3_ID->value, RankPGVEnum::L3->value(), $userPGV, $userTGV, $ranksTree, [
                [
                    'rank' => RanksEnum::DIRECTOR_ID->value,
                    'mustCount' => 1,
                    'have' => $ranksTree[RanksEnum::LEADER3_ID->value][RankShortsEnum::D->value] ?? 0,
                ],
                [
                    'rank' => RanksEnum::DIRECTOR3_ID->value,
                    'mustCount' => 3,
                    'have' => $ranksTree[RanksEnum::LEADER3_ID->value][RankShortsEnum::D3->value] ?? 0,
                ],
            ], RankTGVEnum::L3->value()),
            $this->buildConditions(RanksEnum::ELITE_LEADER_ID->value, RankPGVEnum::EL->value(), $userPGV, $userTGV, $ranksTree, [
                [
                    'rank' => RanksEnum::LEADER_ID->value,
                    'mustCount' => 4,
                    'have' => $ranksTree[RanksEnum::ELITE_LEADER_ID->value][RankShortsEnum::L->value] ?? 0,
                ],
            ], RankTGVEnum::EL->value()),
            $this->buildConditions(RanksEnum::ELITE_LEADER1_ID->value, RankPGVEnum::EL1->value(), $userPGV, $userTGV, $ranksTree, [
                [
                    'rank' => RanksEnum::LEADER_ID->value,
                    'mustCount' => 2,
                    'have' => $ranksTree[RanksEnum::ELITE_LEADER1_ID->value][RankShortsEnum::L->value] ?? 0,
                ],
                [
                    'rank' => RanksEnum::LEADER3_ID->value,
                    'mustCount' => 1,
                    'have' => $ranksTree[RanksEnum::ELITE_LEADER1_ID->value][RankShortsEnum::L3->value] ?? 0,
                ],
                [
                    'rank' => RanksEnum::ELITE_LEADER_ID->value,
                    'mustCount' => 1,
                    'have' => $ranksTree[RanksEnum::ELITE_LEADER1_ID->value][RankShortsEnum::EL->value] ?? 0,
                ],
            ], RankTGVEnum::EL1->value()),
            $this->buildConditions(RanksEnum::ELITE_LEADER2_ID->value, RankPGVEnum::EL2->value(), $userPGV, $userTGV, $ranksTree, [
                [
                    'rank' => RanksEnum::LEADER_ID->value,
                    'mustCount' => 2,
                    'have' => $ranksTree[RanksEnum::ELITE_LEADER2_ID->value][RankShortsEnum::L->value] ?? 0,
                ],
                [
                    'rank' => RanksEnum::ELITE_LEADER_ID->value,
                    'mustCount' => 2,
                    'have' => $ranksTree[RanksEnum::ELITE_LEADER2_ID->value][RankShortsEnum::EL->value] ?? 0,
                ],
            ], RankTGVEnum::EL2->value()),
            $this->buildConditions(RanksEnum::ELITE_LEADER3_ID->value, RankPGVEnum::EL3->value(), $userPGV, $userTGV, $ranksTree, [
                [
                    'rank' => RanksEnum::LEADER_ID->value,
                    'mustCount' => 1,
                    'have' => $ranksTree[RanksEnum::ELITE_LEADER3_ID->value][RankShortsEnum::L->value] ?? 0,
                ],
                [
                    'rank' => RanksEnum::ELITE_LEADER_ID->value,
                    'mustCount' => 3,
                    'have' => $ranksTree[RanksEnum::ELITE_LEADER3_ID->value][RankShortsEnum::EL->value] ?? 0,
                ],
            ], RankTGVEnum::EL3->value()),
        ];
    }

    public function getUserMentorsHistory(array $validatedData): array
    {
        $activePoint = config('ecoway-conf.success_point');
        $user = $this->userRepository->firstWhere(['ssid' => $validatedData['user_ssid']]);

        $data['register_date'] = $user->created_at;
        $data['first_activation_date'] = $user->firstActivationHistory->order->created_at ?? null;

        $data['periods_history'] = $this->historyRepository->getUserMentorPeriodHistory($user->id, $validatedData);

        $reversedItems = collect($data['periods_history']->items())->reverse();

        foreach ($reversedItems as $history) {
            $isFirstTimeInThisRank = $history->user?->bestRankActivity()
                ->where('user_id', $history->user->id)
                ->where('period_id', $history->period_id)
                ->where('rank', $history->rank_id)
                ->first();

            if ($isFirstTimeInThisRank) {
                $history->is_first_time_in_this_rank = true;
            } else {
                $history->is_first_time_in_this_rank = false;
            }

            $history->active_children_count = $this->historyRepository->getActiveChildrenCount($user->ssid, $history->period, $activePoint, false);
            $history->new_active_children_count = $this->historyRepository->getActiveChildrenCount($user->ssid, $history->period, $activePoint, true);
        }

        return $data;
    }

    public function blockUserForTop(array $data): bool
    {
        try {
            $userId = $data['user_id'];
            $topType = (int) $data['top_type'];
            $isBlock = $data['is_block'];

            $column = match ($topType) {
                UserTopTypeEnum::HIGHEST_PGV->value => 'is_blocked_for_top_pgv',
                UserTopTypeEnum::BEST_RECRUITER->value => 'is_blocked_for_top_recruiter',
                UserTopTypeEnum::BEST_MENTOR->value => 'is_blocked_for_top_mentor',
                default => null,
            };

            if (! $column) {
                return false;
            }

            $this->userSettingsRepository->updateWhere(
                [
                    'user_id' => $userId,
                ],
                [
                    $column => $isBlock,
                ]
            );

            return true;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    private function checkUserInTop($user): bool
    {
        $topUsers = $this->getTopUsers();

        $allTopUserIds = array_merge(
            array_column($topUsers['top_highest_pgv']->toArray() ?? [], 'id'),
            array_column($topUsers['top_best_recruiter'] ?? [], 'id'),
            array_column($topUsers['top_best_mentor'] ?? [], 'id')
        );

        return in_array($user->id, $allTopUserIds);
    }

    public function searchUserForBranchOrder(mixed $validated): object|false
    {
        try {
            return $this->userRepository->searchUserByNameSsid($validated['search']);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getRoleUsers(array $validated): object|false
    {
        try {
            $roleName = RoleEnum::from($validated['role_id'])->label();

            return $this->userRepository->getRoleUsers($roleName);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    private function removeUser(int $userId): void
    {
        $user = $this->userRepository->find($userId);
        $this->processUserRemoval($user, $this->userRepository, $this->userQualificationRepository);
    }
}
