<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\Nationality\NationalityResource;
use App\Services\NationalityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class NationalityController extends Controller
{
    public function __construct(
        private readonly NationalityService $nationalityService,
    ) {}

    public function index(): AnonymousResourceCollection|JsonResponse
    {
        $nationalities = $this->nationalityService->getNationalities();

        if ($nationalities) {
            return NationalityResource::collection($nationalities);
        }

        return $this->response400();
    }
}
