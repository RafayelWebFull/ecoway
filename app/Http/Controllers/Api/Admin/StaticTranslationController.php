<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StaticTranslation\CreateStaticTranslationRequest;
use App\Http\Requests\Admin\StaticTranslation\GetAllTranslationRequest;
use App\Http\Requests\Admin\StaticTranslation\GetStaticTranslationRequest;
use App\Services\StaticTranslationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;

final class StaticTranslationController extends Controller
{
    public function __construct(
        private readonly StaticTranslationService $staticTranslationService,
    ) {}

    public function index(GetStaticTranslationRequest $request): LengthAwarePaginator|JsonResponse
    {
        $staticTranslation = $this->staticTranslationService->getStaticTranslation($request->validated());

        if ($staticTranslation !== false) {
            return $staticTranslation;
        }

        return $this->response400();
    }

    public function store(CreateStaticTranslationRequest $request): JsonResponse
    {
        $isCreated = $this->staticTranslationService->createStaticTranslation($request->validated());

        if ($isCreated) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function getAllTranslations(GetAllTranslationRequest $request): JsonResponse|array
    {
        $staticTranslations = $this->staticTranslationService->getAllTranslations($request->validated());

        if ($staticTranslations !== false) {
            return $staticTranslations;
        }

        return $this->response400();
    }

    public function exportTranslations(GetStaticTranslationRequest $request): JsonResponse
    {
        $isExporting = $this->staticTranslationService->exportTranslations($request->validated());

        if ($isExporting) {
            return $this->response200();
        }

        return $this->response400();
    }
}
