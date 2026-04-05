<?php

namespace App\Services;

use App\Repository\UserReferralRepositoryInterface;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

final class UserReferralService
{
    public function __construct(
        protected readonly UserReferralRepositoryInterface $userReferralRepository
    ) {}
    public function getReferralLink(): object|bool
    {
        $userId = auth()->id();
        $userReferral = $this->userReferralRepository->firstWhere(['user_id' => $userId]);

        if (! $userReferral) {
            try {
                DB::beginTransaction();
                $userReferral = $this->userReferralRepository->create([
                    'user_id' => $userId,
                    'referral_code' => $this->generateReferralCode(),
                ]);
                DB::commit();

                return $userReferral;
            } catch (Exception $e) {
                DB::rollBack();
                Log::error('error', [
                    'message' => $e->getMessage(),
                ]);

                return false;
            }
        }

        return $userReferral;
    }

    protected function generateReferralCode(): string
    {
        return Str::random(8).time();
    }
}
