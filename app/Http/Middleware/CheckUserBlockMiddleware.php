<?php

namespace App\Http\Middleware;

use App\Helpers\Helpers;
use App\Repository\UserRepositoryInterface;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

final readonly class CheckUserBlockMiddleware
{
    public function __construct(
        protected UserRepositoryInterface $userRepository
    ) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $credential = $request->get('username');
        $isAttempt = false;
        $user = $this->userRepository->getUserWithCredential($credential);

        if ($user) {
            $isAttempt = Auth::attempt([
                'email' => $user->email,
                'password' => $request->get('password'),
            ]);
        }

        if ($isAttempt && $user->is_blocked) {
            return Helpers::generateResponse('', ResponseAlias::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}
