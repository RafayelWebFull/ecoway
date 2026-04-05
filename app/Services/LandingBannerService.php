<?php

namespace App\Services;

use App\Repository\LandingBannerRepositoryInterface;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final class LandingBannerService extends BaseService
{
    public function __construct(
        protected readonly LandingBannerRepositoryInterface $landingBannerRepository,
    ) {}

    public function store(array $data)
    {
        try {
            $tableName = $this->landingBannerRepository->getTableName();
            $banner = $this->landingBannerRepository->create($data);
            $this->uploadFile($data['image'], $tableName, $banner, 'file');

            return $banner;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function index(): object|false
    {
        try {
            return $this->landingBannerRepository->all();
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getLandingBanner(): object|false
    {
        try {
            return $this->landingBannerRepository->findWhereFirst(['is_active' => true]);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function update(array $deletedBanners): bool
    {
        try {
            DB::beginTransaction();
            $deletedBannersIds = $deletedBanners['deleted_banners'] ?? [];
            $activeBannerId = $deletedBanners['active_banner_id'] ?? null;

            if ($activeBannerId) {
                $this->landingBannerRepository->updateWhere(['id' => $activeBannerId], ['is_active' => true]);
                // Deactivate all other banners
                $this->landingBannerRepository->updateWhereNotIn('id', [$activeBannerId], ['is_active' => false]);
            }

            if ($deletedBannersIds) {
                $this->landingBannerRepository->deleteWhereIn('id', $deletedBanners['deleted_banners']);
            }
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
}
