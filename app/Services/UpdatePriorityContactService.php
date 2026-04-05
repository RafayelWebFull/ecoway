<?php

namespace App\Services;

use App\Enums\AccountActivityTrackingTypeEnum;
use App\Enums\NotificationTypeEnum;
use App\Enums\PriorityUserContactStatusEnum;
use App\Formatters\Interfaces\UpdatePriorityContactRequestFormatterInterface;
use App\Repository\PriorityUserContactRepositoryInterface;
use App\Repository\UpdatePriorityContactRepositoryInterface;
use App\Repository\UserRepositoryInterface;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final readonly class UpdatePriorityContactService
{
    public function __construct(
        private UpdatePriorityContactRepositoryInterface $updatePriorityContactRepository,
        private UserRepositoryInterface $userRepository,
        private PriorityUserContactRepositoryInterface $priorityUserContactRepository,
        private UpdatePriorityContactRequestFormatterInterface $updatePriorityContactRequestFormatter,
        private NotificationService $notificationService,
        private AccountActivityService $accountActivityService,
    ) {}

    /**
     * @param  array  $data {
     *      array contacts {
     *          'type': PriorityUserContactTypeEnum,
     *          'sub_type': PriorityUserSocialEnum,
     *          'nick_name': string,
     *          'contact': string,
     *     }
     * }
     */
    public function store(array $data): bool
    {
        try {
            DB::beginTransaction();
            $user = auth()->user();
            foreach ($data['contacts'] as $contact) {
                $contact['user_id'] = $user->id;
                $contact['status'] = PriorityUserContactStatusEnum::PENDING->value;
                $this->updatePriorityContactRepository->create($contact);
            }
            DB::commit();
            $this->accountActivityService->createBasicAccountActivity(
                AccountActivityTrackingTypeEnum::PRIORITY_PARTNER_VERIFICATION->value,
                $user
            );

            return true;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function approveContactRequest(array $data): bool
    {
        try {
            DB::beginTransaction();
            $requests = $this->updatePriorityContactRepository->findWhere(['user_id' => $data['user_id']]);
            $user = $this->userRepository->find($data['user_id']);
            $user->update(['is_priority' => true]);
            $this->priorityUserContactRepository->deleteWhere(['user_id' => $user->id]);
            foreach ($requests as $request) {
                $request->update(['status' => PriorityUserContactStatusEnum::APPROVED]);
                $this->priorityUserContactRepository->create($request->toArray());
            }
            $this->notificationService->createNotification($user, NotificationTypeEnum::PRIORITY_PARTNER_VERIFICATION_APPROVED->value);
            $this->accountActivityService->createBasicAccountActivity(
                AccountActivityTrackingTypeEnum::PRIORITY_PARTNER_VERIFICATION_APPROVED->value,
                $user
            );
            $this->accountActivityService->createRegisterAccountActivities(AccountActivityTrackingTypeEnum::APPROVED_PARTNER_PRIORITY_INFORMATION->value, $user);
            DB::commit();

            return true;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getRequests(array $filters): object
    {
        $formatedFilters = ($this->updatePriorityContactRequestFormatter)($filters);

        return $this->userRepository->getUsersWithContact($formatedFilters);
    }

    public function getSingleRequest(array $data)
    {
        return $this->updatePriorityContactRepository->findWhere([
            'user_id' => $data['user_id'],
            'status' => PriorityUserContactStatusEnum::PENDING->value,
        ]);
    }

    public function updateContactRequest(array $data): bool
    {
        $userId = auth()->id();
        try {
            DB::beginTransaction();
            $contactRequests = $this->updatePriorityContactRepository->findWhere(['user_id' => $userId]);

            if ($contactRequests->isEmpty()) {
                return $this->store($data);
            }

            foreach ($contactRequests as $contactRequest) {
                $this->updatePriorityContactRepository->delete($contactRequest->id);
            }

            $this->store($data);
            DB::commit();

            return true;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function rejectContactRequest(array $data): bool
    {
        try {
            DB::beginTransaction();
            foreach ($data['requests'] as $requestId) {
                $this->updatePriorityContactRepository->updateWhere(
                    ['id' => $requestId],
                    ['status' => PriorityUserContactStatusEnum::REJECTED]
                );
            }
            $userId = $this->updatePriorityContactRepository->firstWhere(['id' => $data['requests'][0]])->user_id;
            $user = $this->userRepository->find($userId);
            $this->notificationService->createNotification($user, NotificationTypeEnum::PRIORITY_PARTNER_VERIFICATION_DECLINED->value);
            $this->accountActivityService->createBasicAccountActivity(
                AccountActivityTrackingTypeEnum::PRIORITY_PARTNER_VERIFICATION_DECLINED->value,
                $user
            );
            $this->accountActivityService->createRegisterAccountActivities(AccountActivityTrackingTypeEnum::DECLINED_PARTNER_PRIORITY_INFORMATION->value, $user);
            DB::commit();

            return true;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function updateContactByAdmin(array $data): bool
    {
        try {
            $userId = $data['user_id'];

            DB::beginTransaction();
            $this->updatePriorityContactRepository->deleteWhere(['user_id' => $userId]);
            DB::commit();

            return true;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getForUser(): array
    {
        $userId = auth()->id();
        $updateRequest = $this->updatePriorityContactRepository->findWhere(['user_id' => $userId]);
        $data['status'] = PriorityUserContactStatusEnum::PENDING->value;

        if ($updateRequest->isEmpty()) {
            $data['status'] = null;
            $data['priority_data'] = $this->priorityUserContactRepository->findWhere(['user_id' => $userId]);

            return $data;
        }

        $data['priority_data'] = $updateRequest;

        $statusChecks = [
            PriorityUserContactStatusEnum::REJECTED->value,
            PriorityUserContactStatusEnum::APPROVED->value,
        ];

        foreach ($statusChecks as $status) {
            $checkStatus = $this->updatePriorityContactRepository->whereExists([
                'user_id' => $userId,
                'status' => $status,
            ]);

            if ($checkStatus) {
                $data['status'] = $status;
                break;
            }
        }

        return $data;

    }

    public function getUserPriorityContacts(array $data): object|false
    {
        try {
            return $this->priorityUserContactRepository->getUserPriorityContacts($data['user_id']);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    /**
     * Blocks or unblocks a user's priority status based on given data.
     *
     * @param  array  $data  Contains 'user_id' and 'is_block' keys.
     * @return bool True if the operation was successful, false otherwise.
     */
    public function blockUserPriority(array $data): bool
    {
        try {
            $userId = $data['user_id'];
            $isBlock = $data['is_block'];

            $user = $this->userRepository->find($userId);

            if (! $user->is_priority && ! $user->is_blocked_for_priority) {
                return false;
            }

            $user->update([
                'is_blocked_for_priority' => $isBlock,
                'is_priority' => ! $isBlock,
            ]);

            $activityType = $isBlock ? AccountActivityTrackingTypeEnum::BLOCK_PARTNER_PRIORITY_STATUS->value : AccountActivityTrackingTypeEnum::UNBLOCK_PARTNER_PRIORITY_STATUS->value;

            $this->accountActivityService->createActivityForBlockPriorityStatus($activityType, $user);

            return true;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }
}
