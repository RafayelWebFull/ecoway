<?php

namespace App\Formatters;

use App\Formatters\Interfaces\PromotionFilterRequestFormatterInterface;

final class PromotionFilterRequestFormatter implements PromotionFilterRequestFormatterInterface
{
    protected ?int $type;

    protected ?string $start_date;

    protected ?string $end_date;

    protected ?string $productSearch;

    protected ?array $accessList;

    protected ?array $geoFilter;

    protected ?array $personalPvTerms;

    protected ?int $perPage;

    protected ?int $page;

    protected ?array $branchRestriction;

    public function __invoke(array $request): self
    {
        $this->type = isset($request['type']) ? (int)$request['type'] : null;
        $this->start_date = $request['start_date'] ?? null;
        $this->end_date = $request['end_date'] ?? null;
        $this->accessList = isset($request['access_list']) ? $this->changeStringToInt($request['access_list']) : null;
        $this->geoFilter = isset($request['geo_filter']) ? $this->changeForSync($request['geo_filter']) : null;
        $this->personalPvTerms = isset($request['personal_pv_terms']) ? $this->changeStringToInt($request['personal_pv_terms']) : null;
        $this->productSearch = $request['product_color_id'] ?? null;
        $this->perPage = isset($request['per_page']) ? (int)$request['per_page'] : null;
        $this->branchRestriction = isset($request['branch_restrictions']) ? $this->changeStringToInt($request['branch_restrictions']) : null;
        $this->page = isset($request['page']) ? (int)$request['page'] : null;

        return $this;
    }

    public function getType(): ?int
    {
        return $this->type;
    }

    public function getStartDate(): ?string
    {
        return $this->start_date;
    }

    public function getEndDate(): ?string
    {
        return $this->end_date;
    }

    public function getProductSearch(): ?string
    {
        return $this->productSearch;
    }

    public function getPerPage(): ?int
    {
        return $this->perPage;
    }

    public function getPage(): ?int
    {
        return $this->page;
    }

    public function getPersonalPvTerms(): ?array
    {
        return $this->personalPvTerms;
    }

    public function getGeoFilter(): ?array
    {
        return $this->geoFilter;
    }

    public function getAccessList(): ?array
    {
        return $this->accessList;
    }

    public function changeStringToInt($array)
    {
        return array_map('intval', $array);
    }

    public function getBranchRestrictions(): ?array
    {
        return $this->branchRestriction;
    }

    public function changeForSync(array $data): ?array
    {
        $syncData = [];

        foreach ($data as $countryId => $regionsID) {
            $validRegionIds = array_filter($regionsID, fn($id) =>
                is_numeric($id) && intval($id) > 0
            );

            if (!empty($validRegionIds)) {
                $syncData += array_fill_keys(
                    array_map('intval', $validRegionIds),
                    ['country_id' => $countryId]
                );
            }
        }
        return $syncData;
    }
}
