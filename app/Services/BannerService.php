<?php

namespace App\Services;

use App\Enums\AccountActivityTrackingTypeEnum;
use App\Models\AccountActivity;
use App\Repository\BannerRepositoryInterface;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final class BannerService extends BaseService
{
    public function __construct(
        private readonly BannerRepositoryInterface $bannerRepository,
        private readonly AccountActivityService $accountActivityService,
    ) {}

    public function createOrUpdateBanner(array $validatedData): bool
    {
        try {
            $bannerData = $validatedData['banner'] ?? [];
            $deletedBanner = $validatedData['deleted_banner'] ?? [];
            DB::beginTransaction();
            $tableName = $this->bannerRepository->getTableName();
            foreach ($bannerData as $item) {
                if (isset($item['banner_id'])) {
                    $banner = $this->bannerRepository->find($item['banner_id']);
                    $banner->update($item);
                    if (isset($item['file'])) {
                        $this->updateFile($banner, $item['file'], $tableName, $banner->file->name);
                    }
                } else {
                    $banner = $this->bannerRepository->create($item);
                    if (isset($item['file'])) {
                        $this->uploadFile($item['file'], $tableName, $banner, 'file');
                    }
                    $this->accountActivityService->createBannerActivity(AccountActivityTrackingTypeEnum::SAVE_NEW_BANNER->value);
                }
            }
            if ($deletedBanner) {
                $this->bannerRepository->deleteWhereIn('id', $validatedData['deleted_banner']);
                $this->accountActivityService->createBannerActivity(AccountActivityTrackingTypeEnum::DELETED_BANNER->value);
            }
            DB::commit();

            return true;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);

            return false;
        }
    }

    public function index(): object|false
    {
        try {
            return $this->bannerRepository->getBanner();
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);

            return false;
        }
    }
}
