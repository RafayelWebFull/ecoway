<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Language\CreateLanguageRequest;
use App\Http\Requests\Admin\Language\UpdateLanguageRequest;
use App\Http\Resources\Admin\Language\LanguageResource;
use App\Services\LanguageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class LanguageController extends Controller
{
    public function __construct(
        private readonly LanguageService $languageService
    ) {}

    public function store(CreateLanguageRequest $request): JsonResponse|LanguageResource
    {
        $language = $this->languageService->createLanguage($request->validated());

        if ($language) {
            return LanguageResource::make($language);
        }

        return $this->response400();
    }

    public function update(UpdateLanguageRequest $request, int $languageId): JsonResponse|LanguageResource
    {
        $language = $this->languageService->updateLanguage($request->validated(), $languageId);

        if ($language) {
            return LanguageResource::make($language);
        }

        return $this->response400();
    }

    public function index(): JsonResponse|AnonymousResourceCollection
    {
        $languages = $this->languageService->getLanguages();

        if ($languages) {
            return LanguageResource::collection($languages);
        }

        return $this->response400();
    }

    public function show(int $languageId): JsonResponse|LanguageResource
    {
        $language = $this->languageService->getSingleLanguage($languageId);

        if ($language) {
            return LanguageResource::make($language);
        }

        return $this->response400();
    }

    public function getActiveLanguages(): JsonResponse|AnonymousResourceCollection
    {
        $languages = $this->languageService->getActiveLanguages();

        if ($languages) {
            return LanguageResource::collection($languages);
        }

        return $this->response400();
    }
}
