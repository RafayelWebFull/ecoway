<?php

namespace App\Http\Middleware;

use App\Helpers\Helpers;
use App\Repository\UserReferralRepositoryInterface;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

final class RegistrationReferralMiddleware
{
    public function __construct(
        protected readonly UserReferralRepositoryInterface $userReferralsRepository
    ) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->referral_code) {
            $userReferral = $this->userReferralsRepository->firstWhere(['referral_code' => $request->referral_code]);
            if ($userReferral) {
                $request['parent_ssid'] = $userReferral->user->ssid;

                return $next($request);
            }
        }

        // @TODO message will be translatable

        return Helpers::generateResponse('Not found', ResponseAlias::HTTP_NOT_FOUND);
    }
}
