<?php

namespace App\Services;

use App\Enums\AccountActivityTrackingTypeEnum;
use App\Enums\NotificationTypeEnum;
use App\Enums\UpdateProfileStatusEnum;
use App\Formatters\UpdateProfileRequestFormatter;
use App\Repository\FileRepositoryInterface;
use App\Repository\RequestRejectFieldRepositoryInterface;
use App\Repository\UpdateProfileRequestRepositoryInterface;
use App\Repository\UserRepositoryInterface;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final class UpdateProfileRequestService extends BaseService
{
    public function __construct(
        private readonly UpdateProfileRequestRepositoryInterface $updateProfileRequestRepository,
        private readonly RequestRejectFieldRepositoryInterface $requestRejectFieldRepository,
        private readonly FileRepositoryInterface $fileRepository,
        private readonly UserRepositoryInterface $userRepository,
        private readonly UpdateProfileRequestFormatter $updateProfileRequestFormatter,
        private readonly NotificationService $notificationService,
        private readonly AccountActivityService $accountActivityService,
    ) {
    }


    /**
     * @param  array  $data {
     *      'user_id': integer,
     *      'local_country_id': integer,
     *      'local_country_region_id': integer,
     *      'nationality_id': integer,
     *      'name': string,
     *      'email': string,
     *      'phone_number': string,
     *      'document_type': enum['passport', 'national_id'],
     *      'document_image': file,
     *      'profile_image': file,
     *      'birthdate': date,
     *      'address': string,
     *      'address2': string,
     * }
     */
    public function store(array $data): false|object
    {
        try {
            DB::beginTransaction();
            $user = auth()->user();
            $data['user_id'] = $user->id;

            $data['status'] = UpdateProfileStatusEnum::PENDING->value;
            $updateRequest = $this->updateProfileRequestRepository->create($data);
            if (isset($data['document_image'])) {
                $documentFolder = config('storageFolder.update_profile_request');
                $file = $this->uploadMedia($data['document_image'], $documentFolder)['name'];
                $this->fileRepository->uploadFile(
                    $file,
                    $updateRequest,
                    $documentFolder,
                );
            }
            $user->settings->update(['have_update_request' => true]);
            DB::commit();

            if (empty($updateRequest->file)) {
                $updateRequest->fileName = $this->getUserDocumentFile($user->id);
            }
            $this->accountActivityService->createBasicAccountActivity(
                AccountActivityTrackingTypeEnum::PERSONAL_INFORMATION_VERIFICATION->value,
                $user
            );
            return $updateRequest;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function rejectRequest(array $data): bool
    {
        try {
            DB::beginTransaction();
            $rejectedFields = $this->requestRejectFieldRepository
                ->findWhere(['update_profile_request_id' => $data['update_profile_request_id']]);

            if ($rejectedFields) {
                $rejectedFields->each(function ($field) {
                    $field->delete();
                });
            }

            foreach ($data['fields'] as $field) {
                $this->requestRejectFieldRepository->create([
                    'update_profile_request_id' => $data['update_profile_request_id'],
                    'field' => $field,
                ]);
            }

            $updateRequest = $this->updateProfileRequestRepository->find($data['update_profile_request_id']);
            $updateRequest->update(
                ['status' => UpdateProfileStatusEnum::REJECTED->value]
            );
            $user = $this->userRepository->firstWhere(['id' => $updateRequest->user_id]);
            $this->notificationService->createNotification($user, NotificationTypeEnum::PERSONAL_INFORMATION_VERIFICATION_DECLINED->value);
            $this->accountActivityService->createBasicAccountActivity(
                AccountActivityTrackingTypeEnum::PERSONAL_INFORMATION_VERIFICATION_DECLINED->value,
                $user
            );
            $this->accountActivityService->createRegisterAccountActivities(AccountActivityTrackingTypeEnum::DECLINED_PARTNER_PERSONAL_INFORMATION->value, $user);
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

    public function approveRequest(array $data): bool
    {
        try {
            DB::beginTransaction();
            $updateRequest = $this->updateProfileRequestRepository->find($data['update_profile_request_id']);
            $updateRequest->update([
                'status' => UpdateProfileStatusEnum::APPROVED->value,
            ]);

            $rejectedFields = $this->requestRejectFieldRepository
                ->whereExists(['update_profile_request_id' => $data['update_profile_request_id']]);

            if ($rejectedFields) {
                $this->requestRejectFieldRepository->deleteWhere([
                    'update_profile_request_id' => $data['update_profile_request_id'],
                ]);
            }

            $this->updateUserData($updateRequest);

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

    public function getUpdateRequests(array $filters): object|false
    {
        try {
            $formatedFilters = ($this->updateProfileRequestFormatter)($filters);

            return $this->updateProfileRequestRepository->getUpdateRequests($formatedFilters);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getUpdateRequest($requestId): object
    {
        $updateRequest = $this->updateProfileRequestRepository->firstWhere(['id' => $requestId]);

        if (empty($updateRequest->file)) {
            $updateRequest->fileName = $this->getUserDocumentFile($updateRequest->user_id);
        }

        return $updateRequest;
    }

    public function getForUser(): array
    {
        $userData = auth()->user();
        $data['have_update_request'] = false;
        $data['profile_info'] = $userData;
        if ($userData->settings->have_update_request) {
            $data['profile_info'] = $this->updateProfileRequestRepository->firstWhere(['user_id' => $userData->id]);

            if (empty($data['profile_info']->file)) {
                $data['profile_info']->fileName = $this->getUserDocumentFile($userData->id);
            }
            $data['rejected_fields'] = $this->requestRejectFieldRepository
                ->findWhere(['update_profile_request_id' => $data['profile_info']->id]);
            $data['have_update_request'] = true;
        }

        return $data;
    }

    /**
     * @param  array  $data {
     *      'local_country_id': integer,
     *      'local_country_region_id': integer,
     *      'nationality_id': integer,
     *      'name': string,
     *      'email': string,
     *      'phone_number': string,
     *      'document_type': enum['passport', 'national_id'],
     *      'document_image': file,
     *      'profile_image': file,
     *      'birthdate': date,
     *      'address': string,
     *      'address2': string,
     * }
     */
    public function update(array $data, int $updateRequestId)
    {
        try {
            DB::beginTransaction();
            $data['status'] = UpdateProfileStatusEnum::PENDING->value;
            $updateRequest = $this->updateProfileRequestRepository->firstWhere(['id' => $updateRequestId]);
            $updateRequest->update($data);
            $oldFile = null;
            if (isset($data['document_image'])) {
                $oldFile = $updateRequest->file?->name;
                $documentFolder = config('storageFolder.update_profile_request');
                $file = $this->uploadMedia($data['document_image'], $documentFolder)['name'];
                $this->fileRepository->uploadFile($file, $updateRequest, $documentFolder);
            }

            DB::commit();

            if ($oldFile) {
                $this->deleteMedia($oldFile);
            }

            return $updateRequest->refresh();
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function deleteRequest(array $data): bool
    {
        try {
            DB::beginTransaction();
            $updateRequest = $this->updateProfileRequestRepository->find($data['update_profile_request_id']);
            $user = $this->userRepository->find($updateRequest->user_id);
            $user->settings->update([
                'have_update_request' => false,
            ]);
            $updateRequest->delete();

            if (! empty($updateRequest->file)) {
                $requestFile = $this->fileRepository->find($updateRequest->file->id);
                $requestFile->delete();
            }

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

    private function updateUserData(object $updateRequest): void
    {
        $user = $this->userRepository->firstWhere(['id' => $updateRequest->user_id]);
        $updateRequestData = $updateRequest->toArray();

        $originalData = $user->getOriginal();

        $user->update($updateRequestData);

        $changedFields = [];
        foreach ($user->getChanges() as $field => $newValue) {
            if ($field !== 'updated_at') {
                $changedFields[$field] = [
                    'old' => $originalData[$field] ?? null,
                    'new' => $newValue,
                ];
            }
        }

        $user->settings->update($updateRequestData);
        if (! empty($updateRequest->file)) {
            $requestFile = $this->fileRepository->find($updateRequest->file->id);
            if ($requestFile) {
                $documentFolder = config('storageFolder.user_document');
                $file = $this->copyFile($requestFile->name, $documentFolder);
                $this->fileRepository->uploadFile(
                    $file,
                    $user,
                    $documentFolder,
                    $documentFolder,
                );
            }
        }
        $this->notificationService->createNotification($user, NotificationTypeEnum::PERSONAL_INFORMATION_VERIFICATION_APPROVED->value);
        $this->accountActivityService->createBasicAccountActivity(AccountActivityTrackingTypeEnum::PERSONAL_INFORMATION_VERIFICATION_APPROVED->value, $user);
        $this->accountActivityService->createRegisterAccountActivities(AccountActivityTrackingTypeEnum::APPROVED_PARTNER_PERSONAL_INFORMATION->value, $user);
        if (! empty($changedFields)) {
            $this->accountActivityService->createPersonalDataChangesAccountActivity(
                AccountActivityTrackingTypeEnum::PERSONAL_DATA_CHANGES->value,
                $user,
                $changedFields,
            );
        }
    }

    private function getUserDocumentFile(int $userId): ?string
    {
        return $this->fileRepository->firstWhere([
            'fileable_id' => $userId,
            'folder' => config('storageFolder.user_document'),
        ])->name ?? null;
    }
}
