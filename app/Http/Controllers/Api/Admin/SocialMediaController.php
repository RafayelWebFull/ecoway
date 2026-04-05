<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SocialMedia\CreateSocialMediaRequest;
use App\Http\Resources\Admin\SocialMedia\SocialMediaResource;
use App\Services\SocialMediaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class SocialMediaController extends Controller
{
    public function __construct(
        private readonly SocialMediaService $socialMediaService,
    ) {}

    public function store(CreateSocialMediaRequest $request): JsonResponse
    {
        $isCreated = $this->socialMediaService->createSocialMedia($request->validated());

        if ($isCreated) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function index(): JsonResponse|AnonymousResourceCollection
    {
        $socialMedia = $this->socialMediaService->getSocialMedia();

        if ($socialMedia) {
            return SocialMediaResource::collection($socialMedia);
        }

        return $this->response400();
    }
}
