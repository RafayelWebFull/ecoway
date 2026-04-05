<?php

namespace App\Formatters;

use App\Formatters\Interfaces\ProductFilterRequestFormatterInterface;

final class ProductFilterRequestFormatter implements ProductFilterRequestFormatterInterface
{
    protected ?int $languageCode;

    protected ?int $brandId;

    protected ?string $code;

    protected ?bool $isNew;

    protected ?bool $isNewColor;

    protected ?bool $isRestocked;

    protected ?bool $isOutOfStock;

    protected ?bool $isBestseller;

    protected ?bool $isAvailable;

    protected ?int $perPage;

    protected ?int $page;

    public function __invoke(array $request): self
    {
        $this->languageCode = isset($request['language_code']) ? (int) $request['language_code'] : null;
        $this->brandId = isset($request['brand_id']) ? (int) $request['brand_id'] : null;
        $this->code = isset($request['code']) ? (string) $request['code'] : null;
        $this->isNew = isset($request['is_new']) ? (bool) $request['is_new'] : null;
        $this->isNewColor = isset($request['is_new_color']) ? (bool) $request['is_new_color'] : null;
        $this->isRestocked = isset($request['is_restocked']) ? (bool) $request['is_restocked'] : null;
        $this->isOutOfStock = isset($request['is_out_of_stock']) ? (bool) $request['is_out_of_stock'] : null;
        $this->isBestseller = isset($request['is_bestseller']) ? (bool) $request['is_bestseller'] : null;
        $this->isAvailable = isset($request['is_available']) ? (bool) $request['is_available'] : null;
        $this->perPage = isset($request['per_page']) ? (int) $request['per_page'] : null;
        $this->page = isset($request['page']) ? (int) $request['page'] : null;

        return $this;
    }

    public function getLanguageCode(): ?string
    {
        return $this->languageCode;
    }

    public function getCode(): ?string
    {
        return $this->code;
    }

    public function getBrandId(): ?int
    {
        return $this->brandId;
    }

    public function getIsNew(): ?bool
    {
        return $this->isNew;
    }

    public function getIsNewColor(): ?bool
    {
        return $this->isNewColor;
    }

    public function getIsRestocked(): ?bool
    {
        return $this->isRestocked;
    }

    public function getIsOutOfStock(): ?bool
    {
        return $this->isOutOfStock;
    }

    public function getIsBestseller(): ?bool
    {
        return $this->isBestseller;
    }

    public function getIsAvailable(): ?bool
    {
        return $this->isAvailable;
    }

    public function getPerPage(): ?int
    {
        return $this->perPage;
    }

    public function getPage(): ?int
    {
        return $this->page;
    }
}
