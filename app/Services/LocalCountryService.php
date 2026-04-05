<?php

namespace App\Services;

use App\Enums\AccountActivityTrackingTypeEnum;
use App\Repository\CountryRepositoryInterface;
use App\Repository\CurrencyExchangeRepositoryInterface;
use App\Repository\LocalCountryRepositoryInterface;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

final readonly class LocalCountryService
{
    public function __construct(
        private LocalCountryRepositoryInterface $localCountryRepository,
        private CountryRepositoryInterface $countryRepository,
        private CurrencyExchangeRepositoryInterface $currencyExchangeRepository,
        private AccountActivityService $accountActivityService,
    ) {}

    public function getLocalCountries()
    {
       return $this->localCountryRepository->getLocalCountries();
    }

    public function createLocalCountry(array $data)
    {
        $country = $this->countryRepository->find($data['country_id']);
        $regions = $country->regions;
        try {
            DB::beginTransaction();
            $localCountryData = [
                'name' => $country->name,
                'code' => $country->code,
                'lang_code' => $country->lang_code,
                'lang_name' => $country->lang_name,
                'flag' => $country->flag,
                'currency_code' => $country->currency->code,
            ];

            $localCountry = $this->localCountryRepository->create($localCountryData);

            foreach ($regions as $region) {
                $localCountry->localRegions()->create([
                    'name' => $region->name,
                    'code' => $region->code,
                ]);
            }

            $this->createCurrencyExchange($localCountry->id, $data['currencies']);
            $this->accountActivityService->createCountryActivity(AccountActivityTrackingTypeEnum::ENTERED_COUNTRY->value, $localCountry);
            DB::commit();

            return $localCountry;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    private function createCurrencyExchange(int $localCountryId, array $currencies): void
    {
        foreach ($currencies as $currency) {
            $this->currencyExchangeRepository->create([
                'local_country_id' => $localCountryId,
                'site_currency_id' => $currency['site_currency_id'],
                'rate' => $currency['rate'],
            ]);
        }
    }

    public function updateCurrencies(array $data): object|false
    {
        try {
            $localCountry = $this->localCountryRepository->find($data['local_country_id']);
            DB::beginTransaction();
            foreach ($data['currencies'] as $currency) {
                $this->localCountryRepository->updateCurrencies($localCountry, $currency);
            }
            DB::commit();

            return $localCountry;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function destroy(int $localCountryId): int
    {
        try {
            $localCountry = $this->localCountryRepository->find($localCountryId);
            if (! $localCountry->userSettings->isEmpty()) {
                return ResponseAlias::HTTP_CONFLICT;
            }
            $this->accountActivityService->createCountryActivity(AccountActivityTrackingTypeEnum::DELETED_COUNTRY->value, $localCountry);
            $localCountry->delete();
            return ResponseAlias::HTTP_OK;
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return ResponseAlias::HTTP_BAD_REQUEST;
    }

    public function getCountries(): object|false
    {
        try {
            $localCountryIds = $this->localCountryRepository->all()->pluck('code')->toArray();

            return $this->countryRepository->getCountries($localCountryIds);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }

    public function getLocalCountry(int $localCountryId): object|false
    {
        try {
            return $this->localCountryRepository->find($localCountryId);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);
        }

        return false;
    }
}
