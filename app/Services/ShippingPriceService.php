<?php

namespace App\Services;

use App\Enums\AccountActivityTrackingTypeEnum;
use App\Repository\LocalCountryRegionRepositoryInterface;
use App\Repository\OrderRepositoryInterface;
use App\Repository\ShippingPriceRepositoryInterface;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

final readonly class ShippingPriceService
{
    public function __construct(
        private ShippingPriceRepositoryInterface $shippingPriceRepository,
        private LocalCountryRegionRepositoryInterface $localCountryRegionRepository,
        private OrderRepositoryInterface $orderRepository,
        private AccountActivityService $accountActivityService,
    ) {}

    public function store(array $validatedData): object|false
    {
        try {
            DB::beginTransaction();
            $shippingPrice = $this->shippingPriceRepository->create($validatedData);
            $this->accountActivityService->createDeliveryRegionActivity(
                AccountActivityTrackingTypeEnum::ADD_DELIVERY_REGION->value,
                $shippingPrice,
            );
            DB::commit();

            return $shippingPrice;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);

            return false;
        }
    }

    public function getRegionShippingPrice(array $validatedData): object
    {
        return $this->shippingPriceRepository->firstWhereWith(
            ['local_country_region_id' => $validatedData['local_country_region_id']],
            ['localRegion']
        );
    }

    /**
     * @param  array  $data {
     *      array contacts {
     *          'local_country_id': int,
     *     }
     * }
     */

    public function getShippingAreas(array $data): object
    {
        return $this->shippingPriceRepository->getShippingAreas($data);
    }

    public function getRegionsForShippingPrice(array $data): object|false
    {
        try {
            $shippingAreasIds = $this->shippingPriceRepository->getShippingAreas($data)->pluck('local_country_region_id')->toArray();

            return $this->localCountryRegionRepository->getRegionsForShippingPrice($data['local_country_id'], $shippingAreasIds);
        } catch (Exception $e) {
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);

            return false;
        }
    }

    public function update(array $validatedDate, int $shippingPriceId): object|false
    {
        try {
            $shippingPrice = $this->shippingPriceRepository->find($shippingPriceId);
            DB::beginTransaction();
            $shippingPrice->update($validatedDate);
            $this->accountActivityService->createDeliveryRegionActivity(
                AccountActivityTrackingTypeEnum::CHANGE_DELIVERY_DETAILS->value,
                $shippingPrice,
            );
            if (isset($validatedDate['is_active']) && $validatedDate['is_active']) {
                $this->accountActivityService->createDeliveryRegionActivity(AccountActivityTrackingTypeEnum::CHANGE_DELIVERY_STATUS->value, $shippingPrice);
            }
            DB::commit();

            return $shippingPrice->refresh();
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);

            return false;
        }
    }

    public function destroy(int $shippingPriceId): int
    {
        try {
            $shippingPrice = $this->shippingPriceRepository->find($shippingPriceId);
            $activeOrder = $this->orderRepository->checkActiveOrdersByRegion($shippingPrice->local_country_region_id);
            if ($activeOrder) {
                return ResponseAlias::HTTP_CONFLICT;
            }
            DB::beginTransaction();
            $this->accountActivityService->createDeliveryRegionActivity(
                AccountActivityTrackingTypeEnum::DELETE_DELIVERY_REGION->value,
                $shippingPrice,
            );
            $shippingPrice->forceDelete();
            DB::commit();

            return ResponseAlias::HTTP_OK;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('error', [
                'message' => $e->getMessage(),
            ]);

            return ResponseAlias::HTTP_BAD_REQUEST;
        }
    }
}
