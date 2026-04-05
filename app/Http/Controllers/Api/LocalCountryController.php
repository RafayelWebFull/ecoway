<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LocalCountry\CreateLocalCountryRequest;
use App\Http\Requests\LocalCountry\UpdateLocalCountryCurrencyRequest;
use App\Http\Resources\LocalCountryResource\CountryResource;
use App\Http\Resources\LocalCountryResource\LocalCountryResource;
use App\Services\LocalCountryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

final class LocalCountryController extends Controller
{
    public function __construct(
        private readonly LocalCountryService $localCountryService
    ) {}

    public function index(): AnonymousResourceCollection|JsonResponse
    {
        $localCountries = $this->localCountryService->getLocalCountries();

        if ($localCountries) {
            return LocalCountryResource::collection($localCountries);
        }

        return $this->response400();
    }

    public function store(CreateLocalCountryRequest $request): JsonResponse|LocalCountryResource
    {
        $localCountry = $this->localCountryService->createLocalCountry($request->validated());

        if ($localCountry) {
            return LocalCountryResource::make($localCountry);
        }

        return $this->response400();
    }

    public function updateCurrencies(UpdateLocalCountryCurrencyRequest $request): LocalCountryResource|JsonResponse
    {
        $localCountry = $this->localCountryService->updateCurrencies($request->validated());

        if ($localCountry) {
            return LocalCountryResource::make($localCountry);
        }

        return $this->response400();
    }

    public function destroy(int $localCountry): JsonResponse
    {
        $destroyedStatus = $this->localCountryService->destroy($localCountry);

        if ($destroyedStatus === ResponseAlias::HTTP_CONFLICT) {
            return $this->response409();
        }

        if ($destroyedStatus === ResponseAlias::HTTP_BAD_REQUEST) {
            return $this->response400();
        }

        return $this->response200();
    }

    public function getCountries(): JsonResponse|AnonymousResourceCollection
    {
        $countries = $this->localCountryService->getCountries();

        if ($countries) {
            return CountryResource::collection($countries);
        }

        return $this->response400();
    }

    public function show(int $localCountryId): LocalCountryResource|JsonResponse
    {
        $localCountry = $this->localCountryService->getLocalCountry($localCountryId);

        if ($localCountry) {
            return LocalCountryResource::make($localCountry);
        }

        return $this->response400();
    }
}
