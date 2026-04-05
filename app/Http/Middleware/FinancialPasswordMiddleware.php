<?php

namespace App\Http\Middleware;

use App\Helpers\Helpers;
use App\Repository\UserRepositoryInterface;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

final readonly class FinancialPasswordMiddleware
{
    public function __construct(
        protected UserRepositoryInterface $userRepository,
    ) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     *
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth()->user();

        if (
            ! $request->has('finance_password') ||
            ! Hash::check($request->finance_password, $user->finance_password)
        ) {
            return Helpers::generateResponse('', ResponseAlias::HTTP_UNAUTHORIZED);
        }

        return $next($request);
    }
}
