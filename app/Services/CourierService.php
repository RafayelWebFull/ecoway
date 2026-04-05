<?php

namespace App\Services;

use App\Enums\RoleEnum;
use App\Formatters\Interfaces\GetCourierRequestFormatterInterface;
use App\Repository\UserRepositoryInterface;
use Exception;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final readonly class CourierService
{
    public function __construct(
        private UserRepositoryInterface $userRepository,
        private GetCourierRequestFormatterInterface $getCourierRequestFormatter,
    ) {}

    public function store(array $validated): object|false
    {
        try {
            DB::beginTransaction();
            $validated['ssid'] = $this->createCourierSsid();
            $user = $this->userRepository->create($validated);

            $user->assignRole(RoleEnum::DELIVERY_ACCOUNT->value);

            $user->settings()->create($validated);

            $user->details()->create([
                'key' => 'password',
                'value' => Crypt::encrypt($validated['password']),
            ]);

            $user->details()->create([
                'key' => 'finance_password',
                'value' => Crypt::encrypt($validated['finance_password']),
            ]);
            DB::commit();

            $validated['role'] = RoleEnum::DELIVERY_ACCOUNT->value;

            $user->sendEmailNotification($validated);

            return $user;
        } catch (Exception $e) {
            DB::rollback();
            Log::error('CourierService::store error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    private function createCourierSsid(): int
    {
        $ssid = random_int(100000000, 999999999);

        if ($this->userRepository->isSsidExists($ssid)) {
            return $this->createCourierSsid();
        }

        return $ssid;
    }

    public function index(array $filters): object|false
    {
        try {
            $formattedFilters = ($this->getCourierRequestFormatter)($filters);

            return $this->userRepository->getCouriers($formattedFilters);
        } catch (Exception $e) {
            Log::error('CourierService::index error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getCourier(int $courierId): object|false
    {
        try {
            return $this->userRepository->firstWhere(['id' => $courierId]);
        } catch (Exception $e) {
            Log::error('CourierService::index error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function update(array $validated, int $courierId): object|false
    {
        try {
            DB::beginTransaction();
            $user = $this->userRepository->find($courierId);

            if (isset($validated['is_active'])) {
                $validated['is_blocked'] = ! $validated['is_active'];
            }

            $user->update($validated);
            $user->settings->update($validated);

            if (isset($validated['finance_password'])) {
                $user->details()->updateOrCreate(['key' => 'finance_password'],
                    [
                        'value' => Crypt::encrypt($validated['finance_password']),
                    ]);
            }

            if (isset($validated['password'])) {
                $user->details()->updateOrCreate(['key' => 'password'],
                    [
                        'value' => Crypt::encrypt($validated['password']),
                    ]);
            }

            DB::commit();

            return $user;
        } catch (Exception $e) {
            DB::rollback();
            Log::error('CourierService::update error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function destroy(int $courierId): bool
    {
        try {
            return $this->userRepository->forcedDelete($courierId);
        } catch (Exception $e) {
            Log::error('CourierService::destroy error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }
}
