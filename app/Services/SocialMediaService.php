<?php

namespace App\Services;

use App\Repository\SocialMediaRepositoryInterface;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final readonly class SocialMediaService
{
    public function __construct(
        private SocialMediaRepositoryInterface $socialMediaRepository,
    ) {}

    public function createSocialMedia(array $validatedData): bool
    {
        try {
            DB::beginTransaction();
            if (! empty($validatedData['social_media'])) {
                foreach ($validatedData['social_media'] as $socialMediaData) {
                    $this->socialMediaRepository->updateOrCreate(
                        ['id' => $socialMediaData['id'] ?? null],
                        $socialMediaData
                    );
                }
            }

            if (! empty($validatedData['deleted_socials'])) {
                $this->socialMediaRepository->deleteWhereIn('id', $validatedData['deleted_socials']);
            }
            DB::commit();

            return true;
        } catch (Exception $e) {
            DB::rollback();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function deleteSocialMedia(int $socialMediaId): bool
    {
        try {
            return $this->socialMediaRepository->delete($socialMediaId);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getSocialMedia(): object|false
    {
        try {
            return $this->socialMediaRepository->getWithOrderBy('created_at', 'desc');
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }
}
