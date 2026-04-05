<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserComment\CreateUserCommentRequest;
use App\Http\Requests\UserComment\GetUserCommentRequest;
use App\Http\Requests\UserComment\GetUserSingleCommentRequest;
use App\Http\Resources\UserComment\UserCommentResource;
use App\Services\UserCommentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class UserCommentController extends Controller
{
    public function __construct(
        private readonly UserCommentService $userCommentService
    ) {}

    public function store(CreateUserCommentRequest $request): UserCommentResource|JsonResponse
    {
        $comment = $this->userCommentService->createUserComment($request->validated());

        if ($comment) {
            return UserCommentResource::make($comment);
        }

        return $this->response400();
    }

    public function index(GetUserCommentRequest $request): AnonymousResourceCollection|JsonResponse
    {
        $comments = $this->userCommentService->getCommentsList($request->validated());

        if ($comments) {
            return UserCommentResource::collection($comments);
        }

        return $this->response400();
    }

    public function destroy(int $userCommentId): JsonResponse
    {
        $destroyStatus = $this->userCommentService->destroy($userCommentId);

        if ($destroyStatus) {
            return $this->response200();
        }

        return $this->response400();
    }

    public function getUserComments(GetUserSingleCommentRequest $request): JsonResponse|AnonymousResourceCollection
    {
        $userComments = $this->userCommentService->getUserComments($request->validated());

        if ($userComments) {
            return UserCommentResource::collection($userComments);
        }

        return $this->response400();
    }
}
