<?php

namespace App\Services;

use App\Formatters\Interfaces\UserCommentRequestFormatterInterface;
use App\Repository\UserCommentRepositoryInterface;
use App\Repository\UserRepositoryInterface;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final class UserCommentService extends BaseService
{
    public function __construct(
        private readonly UserCommentRepositoryInterface $userCommentRepository,
        private readonly UserCommentRequestFormatterInterface $userCommentRequestFormatter,
        private readonly UserRepositoryInterface $userRepository,
        private readonly AccountActivityService $accountActivityService,
    ) {}

    public function createUserComment(array $data): object|false
    {
        try {
            DB::beginTransaction();
            $data['commentator_id'] = auth()->id();
            $comment = $this->userCommentRepository->create($data);
            $user = $this->userRepository->find($data['user_id']);
            $this->accountActivityService->createUserCommentActivity($user, $comment);
            DB::commit();

            return $comment;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getCommentsList(array $filters): LengthAwarePaginator|false
    {
        try {
            $formattedFilters = ($this->userCommentRequestFormatter)($filters);

            return $this->userCommentRepository->getCommentsList($formattedFilters);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function destroy(int $userCommentId): bool
    {
        try {
            DB::beginTransaction();
            $this->userCommentRepository->find($userCommentId)
                ->delete();
            DB::commit();

            return true;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getUserComments(array $data): object|false
    {
        try {
            return $this->userCommentRepository->getUserComments($data['user_id']);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }
}
