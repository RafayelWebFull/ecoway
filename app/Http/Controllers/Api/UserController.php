<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MentorHistory\GetUserMentorsHistoryRequest;
use App\Http\Requests\BranchAccount\GetUserForBranchOrderRequest;
use App\Http\Requests\User\BlockUserForTopRequest;
use App\Http\Requests\User\DeleteUserRequest;
use App\Http\Requests\User\GetChildrenGroupByRankRequest;
use App\Http\Requests\User\GetMatchesUserRequest;
use App\Http\Requests\User\GetMentorsStructureRequest;
use App\Http\Requests\User\GetRolesListRequest;
use App\Http\Requests\User\GetUserByIdRequest;
use App\Http\Requests\User\GetUserByReferralCodeRequest;
use App\Http\Requests\User\GetUserBySsidRequest;
use App\Http\Requests\User\GetUsersForAdminRequest;
use App\Http\Requests\User\GetUsersInNewPeriodForPartnerRequest;
use App\Http\Requests\User\GetUserWithChildrenRequest;
use App\Http\Requests\User\RemoveUserPriorityContactRequest;
use App\Http\Requests\User\SearchUserByNameRequest;
use App\Http\Requests\User\UpdateUserByAdminRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Http\Resources\Admin\MentorHistory\UserMentorsHistoryResource;
use App\Http\Resources\BranchAccount\GetUserForBranchOrderResource;
use App\Http\Resources\BranchAccount\SearchUserForBranchOrderResource;
use App\Http\Resources\User\GetChildrenByUserResource;
use App\Http\Resources\User\GetMatchesUserResource;
use App\Http\Resources\User\GetRolesListResource;
use App\Http\Resources\User\GetUserByIdResource;
use App\Http\Resources\User\GetUserByReferralCodeResource;
use App\Http\Resources\User\GetUserBySsidResource;
use App\Http\Resources\User\GetUserMentorsResource;
use App\Http\Resources\User\GetUsersForAdminResource;
use App\Http\Resources\User\GetUsersGroupByRankResource;
use App\Http\Resources\User\SearchUserByNameResource;
use App\Http\Resources\User\TopUserResource;
use App\Http\Resources\User\UserPeriodHistoryResource;
use App\Http\Resources\User\UserProfileResource;
use App\Http\Resources\User\UserShippingAddressResource;
use App\Http\Resources\User\UsersInNewPeriodForAdminResource;
use App\Http\Resources\User\UsersInNewPeriodForPartnerResource;
use App\Http\Resources\User\UserTeamResource;
use App\Http\Resources\User\UserWithChildrenFormArchiveResource;
use App\Http\Resources\User\UserWithChildrenResource;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

final class UserController extends Controller
{
    public function __construct(
        private readonly UserService $userService
    ) {}

    public function profile(): UserProfileResource
    {
        return UserProfileResource::make($this->userService->profile(auth()->id()));
    }

    public function getShippingAddress(): UserShippingAddressResource|JsonResponse|array
    {
        $address = $this->userService->getShippingAddress();

        if ($address) {
            return UserShippingAddressResource::make($address);
        }

        if ($address === []) {
            return [];
        }

        return $this->response400();
    }

    public function update(UpdateUserRequest $request): UserProfileResource|JsonResponse
    {
        $user = $this->userService->update($request->validated());

        if ($user) {
            return UserProfileResource::make($user);
        }

        return $this->response400();
    }

    public function getUserWithChildren(GetUserWithChildrenRequest $request): JsonResponse|AnonymousResourceCollection
    {
        $result = $this->userService->getUserWithChildren($request->validated());

        if ($result['data']) {
            if ($result['isPeriod']) {
                return UserWithChildrenFormArchiveResource::collection($result['data']);
            }

            return UserWithChildrenResource::collection($result['data']);
        }

        return $this->response400();
    }

    public function getUserMentors(GetMentorsStructureRequest $request): JsonResponse|AnonymousResourceCollection
    {
        $data = $this->userService->getUserMentors($request->validated());

        if ($data) {
            return GetUserMentorsResource::collection($data);
        }

        return $this->response400();
    }

    public function getUsersInCurrentPeriodForPartner(
        GetUsersInNewPeriodForPartnerRequest $request
    ): JsonResponse|AnonymousResourceCollection {
        $data = $this->userService->getUsersInCurrentPeriodForPartner($request->validated());

        if ($data) {
            return UsersInNewPeriodForPartnerResource::collection($data);
        }

        return $this->response400();
    }

    public function exportUserTree(GetUserWithChildrenRequest $request): JsonResponse
    {
        $isExported = $this->userService->exportUserTree($request->validated());

        if ($isExported) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function getChildrenByUser(SearchUserByNameRequest $request): JsonResponse|AnonymousResourceCollection
    {
        $users = $this->userService->getChildrenByUser($request->validated());

        if ($users || $users === []) {
            return GetChildrenByUserResource::collection($users);
        }

        return $this->response400();
    }

    public function getUserByReferralCode(
        GetUserByReferralCodeRequest $request
    ): GetUserByReferralCodeResource|JsonResponse {
        $user = $this->userService->getUserByReferralCode($request->validated());

        if ($user) {
            return GetUserByReferralCodeResource::make($user);
        }

        return $this->response400();
    }

    public function getTopUsers(): JsonResponse|TopUserResource
    {
        $data = $this->userService->getTopUsers();

        if ($data) {
            return TopUserResource::make($data);
        }

        return $this->response400();
    }

    public function blockUserForTop(BlockUserForTopRequest $request): JsonResponse
    {
        $blockUserForTopStatus = $this->userService->blockUserForTop($request->validated());

        if ($blockUserForTopStatus) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function getBySsid(GetUserBySsidRequest $request): GetUserBySsidResource|JsonResponse
    {
        $user = $this->userService->getUserBySsid($request->validated());

        if ($user) {
            return GetUserBySsidResource::make($user);
        }

        return $this->response400();
    }

    public function getUserById(GetUserByIdRequest $request): GetUserByIdResource|JsonResponse
    {
        $user = $this->userService->getUserById($request->validated());

        if ($user) {
            return GetUserByIdResource::make($user);
        }

        return $this->response400();
    }

    public function getUserPeriodHistory(): JsonResponse|AnonymousResourceCollection
    {
        $periodHistory = $this->userService->getOneYearData();

        if ($periodHistory) {
            return UserPeriodHistoryResource::collection($periodHistory);
        }

        return $this->response400();
    }

    public function getUserTeam(): UserTeamResource|JsonResponse
    {
        $userTeam = $this->userService->getUserTeam();

        if ($userTeam) {
            return UserTeamResource::make($userTeam);
        }

        return $this->response400();
    }

    public function getActivityInfo(): JsonResponse|array
    {
        $userActivityInfo = $this->userService->getActivityInfo();

        if ($userActivityInfo) {
            return $userActivityInfo;
        }

        return $this->response400();
    }

    public function getPersonalProgress(): JsonResponse|array
    {
        $personalProgress = $this->userService->getPersonalProgress();

        if ($personalProgress) {
            return $personalProgress;
        }

        return $this->response400();
    }

    public function searchUserByNameSsid(SearchUserByNameRequest $request): JsonResponse|AnonymousResourceCollection
    {
        $users = $this->userService->searchUserByNameSsid($request->validated());

        if ($users) {
            return SearchUserByNameResource::collection($users);
        }

        return $this->response400();
    }

    public function getUsersGroupByRank(
        GetChildrenGroupByRankRequest $request
    ): JsonResponse|AnonymousResourceCollection {
        $users = $this->userService->getUsersGroupByRank($request->validated());

        if ($users || ! is_null($users)) {
            return GetUsersGroupByRankResource::collection($users);
        }

        return $this->response400();
    }

    public function getUsersInCurrentPeriodForAdmin(
        GetUsersInNewPeriodForPartnerRequest $request
    ): AnonymousResourceCollection|JsonResponse {
        $data = $this->userService->getUsersInCurrentPeriodForAdmin($request->validated());

        if ($data) {
            return UsersInNewPeriodForAdminResource::collection($data);
        }

        return $this->response400();
    }

    public function getUsersForAdmin(GetUsersForAdminRequest $request): JsonResponse|AnonymousResourceCollection
    {
        $data = $this->userService->getUsersForAdmin($request->validated());

        if ($data) {
            return GetUsersForAdminResource::collection($data);
        }

        return $this->response400();
    }

    public function getRoleUsers(GetRolesListRequest $request): JsonResponse|AnonymousResourceCollection
    {
        $roles = $this->userService->getRoleUsers($request->validated());

        if ($roles) {
            return GetRolesListResource::collection($roles);
        }

        return $this->response400();
    }

    public function getMatchesUsers(GetMatchesUserRequest $request): JsonResponse|AnonymousResourceCollection
    {
        $data = $this->userService->getMatchesUsers($request->validated());

        if ($data || $data === []) {
            return GetMatchesUserResource::collection($data);
        }

        return $this->response400();
    }

    public function getLongestLevel(): JsonResponse|int
    {
        $levelCount = $this->userService->getLongestLevel();

        if ($levelCount) {
            return $levelCount;
        }

        return $this->response400();
    }

    public function updateByAdmin(UpdateUserByAdminRequest $request): UserProfileResource|JsonResponse
    {
        $user = $this->userService->updateByAdmin($request->validated());

        if ($user) {
            return UserProfileResource::make($user);
        }

        return $this->response400();
    }

    public function removeUserPriorityContact(RemoveUserPriorityContactRequest $request): JsonResponse
    {
        $destroyStatus = $this->userService->destroyPriorityContact($request->validated());

        if ($destroyStatus === ResponseAlias::HTTP_BAD_REQUEST) {
            return $this->response400();
        }

        return $this->response200();
    }

    public function deleteUser(DeleteUserRequest $request): JsonResponse
    {
        $destroyStatus = $this->userService->deleteUser($request->validated());

        if ($destroyStatus === ResponseAlias::HTTP_CONFLICT) {
            return $this->response409();
        }

        if ($destroyStatus === ResponseAlias::HTTP_BAD_REQUEST) {
            return $this->response400();
        }

        return $this->response200();
    }

    public function getUserMentorsHistory(GetUserMentorsHistoryRequest $request): JsonResponse|UserMentorsHistoryResource
    {
        $history = $this->userService->getUserMentorsHistory($request->validated());

        if ($history) {
            return UserMentorsHistoryResource::make($history);
        }

        return $this->response400();
    }

    public function getUserForBranchOrder(GetUserForBranchOrderRequest $request): JsonResponse|GetUserForBranchOrderResource
    {
        $user = $this->userService->getUserForBranchOrder($request->validated());

        if ($user) {
            return GetUserForBranchOrderResource::make($user);
        }

        return $this->response400();
    }

    public function searchUserForBranchOrder(SearchUserByNameRequest $request): AnonymousResourceCollection|JsonResponse
    {
        $users = $this->userService->searchUserForBranchOrder($request->validated());

        if ($users) {
            return SearchUserForBranchOrderResource::collection($users);
        }

        return $this->response400();
    }
}
