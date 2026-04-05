<?php

declare(strict_types=1);

namespace App\Repository;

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
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface UserRepositoryInterface extends BaseRepositoryInterface
{
    public function getByEmail(string $email);

    public function createUserWithSettings(array $data);

    public function isSsidExists(int $userSsid);

    public function getUsersWithContact(UpdatePriorityContactRequestFormatterInterface $formatedFilters): object;

    public function getParents(int $userId): array;

    public function getParentIds(int $userId): array;

    public function calculateUserTGV(int $userId): float;

    public function calculateUserPGV(int $userId): float;

    public function getParentsIdsWithRanks(int $userId): array;

    public function getUserTreeWithQualifications(int $userId, int $rankId): array;

    public function getChildrenRanks(int $ssid): array;

    public function getUserWithChildren(
        array $filters,
        GetUserWithChildrenRequestFormatterInterface $formatedFilters,
        object $user,
        $currentPeriodStartDate,
    );

    public function getUserMentors(int $userId, int $childId, int $childLevel, string $profileImageFolder): array;

    public function getUserWithChildrenForExport(
        GetUserWithChildrenRequestFormatterInterface $formatedFilters,
        object $user,
        $currentPeriodStartDate,
        array $filters,
    );

    public function getUsersInPeriodForPartner(
        $currentPeriodStartDate,
        GetUsersInNewPeriodForPartnerRequestFormatterInterface $formatedFilters,
        int $userSsid
    ): LengthAwarePaginator;

    public function getChildrenByUser(int $userSsid, ?string $nameOrSsid=null): array;

    public function getByReferralCode(string $referralCode): object;

    public function getFirstLineChildrenCount(int $userSsid): int;

    public function getTopHighestPgvUsers(string $profileImageFolder): object;

    public function getTopBestRecruiters(string $profileImageFolder): array;

    public function getTopMentors(string $profileImageFolder): array;

    public function searchUserByNameSsid(string $search): object;

    public function getUsersGroupByRank(
        GetUsersGroupByRankRequestFormatterInterface $formattedFilters,
        int $userSsid
    ): object;

    public function getUsersInCurrentPeriodForAdmin(
        $currentPeriodStartDate,
        GetUsersInNewPeriodForPartnerRequestFormatterInterface $formattedFilters,
        $userSsid
    ): LengthAwarePaginator;

    public function getUsersForAdmin(
        GetPartnersListForAdminRequestFormatterInterface $formattedFilters
    ): LengthAwarePaginator;

    public function getMatchesUsers(GetMatchesUserRequestFormatterInterface $formattedFilters): object;

    public function getUserWithCredential(string $credential): ?object;

    public function getPartnerWalletsForAdmin(PartnerWalletsForAdminRequestFormatterInterface $formattedFilters);

    public function getPartnerWalletsForAdminWalletsSum(
        PartnerWalletsForAdminRequestFormatterInterface $formattedFilters,
        int $type,
    );

    public function getPartnerWalletsForAdminExport(PartnerWalletsForAdminRequestFormatterInterface $formattedFilters);

    public function getUsersWalletByType(
        GetUserWalletByTypeRequestFormatterInterface $formattedFilters
    ): LengthAwarePaginator;

    public function getNotValidUserIds(GetUserWalletByTypeRequestFormatterInterface $formattedFilters): array;

    public function bulkWithdrawAmount(GetUserWalletByTypeRequestFormatterInterface $formattedFilters): array;

    public function getUsersWalletByTypeExport(GetUserWalletByTypeRequestFormatterInterface $formattedFilters);

    public function getUserQualifications(
        GetUserQualificationRequestFormatterInterface $formattedFilters
    ): LengthAwarePaginator;

    public function getReceiverIdsForTransfer(GetUserQualificationRequestFormatterInterface $formattedFilters): array;

    public function getUsersQualificationByFilterExport(GetUserQualificationRequestFormatterInterface $formattedFilters);

    public function getActiveUsers(): object;

    public function getAllUsersWithQualificaiton(): object;

    public function getReversedActiveUsers(): object;

    public function birthdayUsers(): object;

    public function getUsersForNewNotification(CreateNewNotificationRequestFormatterInterface $formattedFilters, int $creatorId): object;

    public function getTopHighestPgvBlockedUsers(): object;

    public function getTopBestBlockedRecruiters(): object;

    public function getTopBlockedMentors(): object;

    public function getNeverActiveUsersForSetReadyToRetired(): object;

    public function setRetired(object $users): void;

    public function getRecentlyNonactiveUsersForSetReadyToRetired(): object;

    public function getCouriers(GetCourierRequestFormatterInterface $formattedFilters): object;

    public function getRoleUsers(string $roleName): object;

    public function getUsersByRoles(array $roles): object;

    public function getReadyUsersForRemove(): Builder;

    public function reactivateUsersReachedSuccessPoint(int $successPoint): int;

    public function getUsersForRetirementByIds(array $ids): Collection;

    public function valueExists(string $field, string $value): bool;

    public function valueExistsWithRelation(string $field, string $value, string $relation): bool;
}
