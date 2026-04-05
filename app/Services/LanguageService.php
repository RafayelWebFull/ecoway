<?php

namespace App\Services;

use App\Repository\CountryRepositoryInterface;
use App\Repository\LanguageRepositoryInterface;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final readonly class LanguageService
{
    public function __construct(
        private LanguageRepositoryInterface $languageRepository,
        private CountryRepositoryInterface $countryRepository,
    ) {}

    public function getLanguages(): object|false
    {
        try {
            return $this->languageRepository->all();
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getSingleLanguage(int $languageId)
    {
        try {
            return $this->languageRepository->find($languageId);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function createLanguage(array $data): object|false
    {
        try {
            $countryId = $data['country_id'];
            $nickname = $data['nickname'];
            $country = $this->countryRepository->find($countryId);
            DB::beginTransaction();
            $language = $this->languageRepository->create([
                'name' => $country->lang_name,
                'locale' => $country->lang_code ?? strtolower($country->code),
                'nickname' => $nickname,
            ]);
            DB::commit();

            return $language;
        } catch (Exception $e) {
            DB::rollback();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function updateLanguage(array $data, int $languageId)
    {
        try {
            DB::beginTransaction();
            $this->languageRepository->updateWhere(['id' => $languageId], $data);
            $language = $this->languageRepository->find($languageId);
            DB::commit();

            return $language;
        } catch (Exception $e) {
            DB::rollback();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getActiveLanguages(): object|false
    {
        try {
            return $this->languageRepository->getActiveLanguages();
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }
}
