<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SiteCurrency\SiteCurrencyResource;
use App\Services\SiteCurrencyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class SiteCurrencyController extends Controller
{
    public function __construct(
        private readonly SiteCurrencyService $siteCurrencyService
    ) {}

    public function index(): JsonResponse|AnonymousResourceCollection
    {
        $siteCurrencies = $this->siteCurrencyService->getSiteCurrencies();

        if ($siteCurrencies) {
            return SiteCurrencyResource::collection($siteCurrencies);
        }

        return $this->response400();
    }
}
