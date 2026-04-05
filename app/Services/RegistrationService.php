<?php

namespace App\Services;

use App\Enums\AccountActivityTrackingTypeEnum;
use App\Enums\NotificationTypeEnum;
use App\Enums\PageTypeEnum;
use App\Enums\RoleEnum;
use App\Enums\UserSourceEnum;
use App\Repository\Eloquent\LocalCountryRepository;
use App\Repository\LocalCountryRegionRepositoryInterface;
use App\Repository\PageSettingRepositoryInterface;
use App\Repository\UserQualificationRepositoryInterface;
use App\Repository\UserRepositoryInterface;
use Exception;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

final readonly class RegistrationService
{
    public function __construct(
        private UserRepositoryInterface $userRepository,
        private UserQualificationRepositoryInterface $userQualificationRepository,
        private NotificationService $notificationService,
        private AccountActivityService $accountActivityService,
        private LocalCountryRepository $localCountryRepository,
        private LocalCountryRegionRepositoryInterface $localCountryRegionRepository,
        private PageSettingRepositoryInterface $pageSettingRepository,
    ) {}

    public function registration(array $validatedUserData): object|bool
    {
        $validatedUserData['ssid'] = $this->createUserSsid();
        $validatedUserData['password'] = $this->generateSimplePassword();
        $validatedUserData['finance_password'] = $this->generateSimplePassword();
        $validatedUserData['source'] = UserSourceEnum::VIA_LINK->value;
        $validatedUserData['registered_by'] = $validatedUserData['parent_ssid'];
        $validatedUserData['is_available_store_page'] = $this->checkStorePageAvailability();

        try {
            DB::beginTransaction();
            $user = $this->userRepository->createUserWithSettings($validatedUserData);
            $this->updateParentChildrenCount($user->id);
            $this->notificationService->createNotification($user, NotificationTypeEnum::WELCOME->value);
            $parent = $this->userRepository->firstWhere(['ssid' => $validatedUserData['parent_ssid']]);
            $this->notificationService->createNotification($parent, NotificationTypeEnum::NEW_PARTNER_VIA_LINK->value);
            DB::commit();
            $user->sendEmailNotification($validatedUserData);

            return $user;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    private function createUserSsid(): int
    {
        $ssid = random_int(100000000, 999999999);
        if ($this->userRepository->isSsidExists($ssid)) {
            return $this->createUserSsid();
        }

        return $ssid;
    }

    public function verifyEmail(array $validatedData): int
    {
        $statusCode = ResponseAlias::HTTP_BAD_REQUEST;

        $user = $this->userRepository->getByEmail($validatedData['email']);

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();

            $statusCode = ResponseAlias::HTTP_OK;
        }

        return $statusCode;
    }

    public function registrationByPartner(array $validatedUserData): object|false
    {
        $validatedUserData['ssid'] = $this->createUserSsid();
        $validatedUserData['password'] = $this->generateSimplePassword();
        $validatedUserData['finance_password'] = $this->generateSimplePassword();
        $validatedUserData['source'] = UserSourceEnum::VIA_MENTOR->value;
        $validatedUserData['registered_by'] = $validatedUserData['parent_ssid'];
        $validatedUserData['is_available_store_page'] = $this->checkStorePageAvailability();

        try {
            DB::beginTransaction();
            $user = $this->userRepository->createUserWithSettings($validatedUserData);
            $this->updateParentChildrenCount($user->id);
            $this->notificationService->createNotification($user, NotificationTypeEnum::WELCOME->value);
            DB::commit();
            $user->sendEmailNotification($validatedUserData);

            return $user;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    private function generateSimplePassword(): string
    {
        return Str::random(8);
    }

    public function registrationPro(array $validatedUserData): object|false
    {
        $validatedUserData['ssid'] = $this->createUserSsid();
        $validatedUserData['password'] = $this->generateSimplePassword();
        $validatedUserData['finance_password'] = $this->generateSimplePassword();
        $validatedUserData['source'] = UserSourceEnum::VIA_MENTOR->value;
        $validatedUserData['registered_by'] = auth()->user()->ssid;
        $validatedUserData['is_available_store_page'] = $this->checkStorePageAvailability();

        try {
            DB::beginTransaction();
            $user = $this->userRepository->createUserWithSettings($validatedUserData);
            $this->updateParentChildrenCount($user->id);
            $this->notificationService->createNotification($user, NotificationTypeEnum::WELCOME->value);
            $this->accountActivityService->createRegisterAccountActivities(AccountActivityTrackingTypeEnum::REGISTERED_PARTNER_BY_ROLE->value, $user);
            DB::commit();
            $user->sendEmailNotification($validatedUserData);
            return $user;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function registrationRole(array $validatedUserData): object|false
    {
        $mentor = auth()->user();
        $defaultLocalCountry = $this->localCountryRepository->firstWhere(['currency_code' => 'EGP']);
        $defaultLocalCountryRegion = $this->localCountryRegionRepository->firstWhere(['local_country_id' => $defaultLocalCountry->id]);

        $validatedUserData['ssid'] = $this->createUserSsid();
        $validatedUserData['source'] = UserSourceEnum::VIA_MENTOR->value;
        $validatedUserData['parent_ssid'] = $mentor->ssid;
        $validatedUserData['registered_by'] = $mentor->ssid;
        $validatedUserData['local_country_id'] = $defaultLocalCountry->id;
        $validatedUserData['local_country_region_id'] = $defaultLocalCountryRegion->id;
        $validatedUserData['is_available_store_page'] = $this->checkStorePageAvailability();

        try {
            DB::beginTransaction();
            $user = $this->userRepository->createUserWithSettings($validatedUserData);
            $user->syncRoles(RoleEnum::from($validatedUserData['role'])->label());
            $this->notificationService->createNotification($user, NotificationTypeEnum::WELCOME->value);
            $this->accountActivityService->createRegisterAccountActivities(AccountActivityTrackingTypeEnum::REGISTERED_ROLE->value, $user);
            $user->details()->create([
                'key' => 'password',
                'value' => Crypt::encrypt($validatedUserData['password']),
            ]);

            $user->details()->create([
                'key' => 'finance_password',
                'value' => Crypt::encrypt($validatedUserData['finance_password']),
            ]);
            DB::commit();
            $user->sendEmailNotification($validatedUserData);
            return $user;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    private function updateParentChildrenCount(int $userId): void
    {
        $parentIds = $this->userRepository->getParentIds($userId);
        $parentIds = collect($parentIds)->pluck('id')->toArray();
        $this->userQualificationRepository->updateWhereIn('user_id', $parentIds,
            [
                'follower_count' => DB::raw('follower_count + '. 1),
                'new_follower_count' => DB::raw('new_follower_count + '. 1),
            ]
        );
    }

    private function checkStorePageAvailability(): bool
    {
        $storePageSettings = $this->pageSettingRepository->firstWhere([
            'type' => PageTypeEnum::STORE->value,
        ]);

        return !$storePageSettings || $storePageSettings->is_available;
    }
}
