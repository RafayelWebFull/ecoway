<?php

namespace App\Formatters;

use App\Formatters\Interfaces\ProductRequestFormaterInterface;

final class ProductRequestFormatter implements ProductRequestFormaterInterface
{
    protected ?string $languageCode;

    protected ?array $brand;

    protected ?array $category;

    protected ?array $order;

    protected ?int $perPage;

    protected ?string $search;

    protected ?string $code;

    protected ?bool $isSelectPromotion;

    protected ?bool $firstPromotion;

    public function __invoke(array $request): self
    {
        $this->languageCode = isset($request['language_code']) ? (string) $request['language_code'] : null;
        $this->brand = isset($request['brand']) ? (array) $request['brand'] : null;
        $this->category = isset($request['category']) ? (array) $request['category'] : null;
        $this->order = isset($request['order']) ? (array) $request['order'] : [];
        $this->perPage = isset($request['per_page']) ? (int) $request['per_page'] : null;
        $this->search = isset($request['search']) ? (string) $request['search'] : null;
        $this->code = isset($request['code']) ? (string) $request['code'] : null;
        $this->isSelectPromotion = isset($request['is_select_promotion']) ? (bool) $request['is_select_promotion'] : null;
        $this->firstPromotion = isset($request['first_promotion']) ? (bool) $request['first_promotion'] : null;

        return $this;
    }

    public function getLanguageCode(): ?string
    {
        return $this->languageCode;
    }

    public function getBrand(): ?array
    {
        return $this->brand;
    }

    public function getCategory(): ?array
    {
        return $this->category;
    }

    public function getOrder(): ?array
    {
        return $this->order;
    }

    public function getPerPage(): ?int
    {
        return $this->perPage;
    }

    public function getSearch(): ?string
    {
        return $this->search;
    }

    public function getCode(): ?string
    {
        return $this->code;
    }

    public function getIsSelectPromotion(): ?bool
    {
        return $this->isSelectPromotion;
    }

    public function getIsFirstPromotion(): ?bool
    {
        return $this->firstPromotion;
    }
}
