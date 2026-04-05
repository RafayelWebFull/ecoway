<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\User\UserReferralResource;
use App\Services\UserReferralService;
use Illuminate\Http\JsonResponse;

final class UserReferralController extends Controller
{
    public function __construct(
        protected readonly UserReferralService $userReferralService,
    ) {}

    public function getReferralLink(): JsonResponse|UserReferralResource
    {
        $userReferralCode = $this->userReferralService->getReferralLink();

        if ($userReferralCode) {
            return UserReferralResource::make($userReferralCode);
        }

        return $this->response400();
    }
}
