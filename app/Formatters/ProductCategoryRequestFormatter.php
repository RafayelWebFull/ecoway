<?php

namespace App\Formatters;

use App\Formatters\Interfaces\ProductCategoryRequestFormatterInterface;

final class ProductCategoryRequestFormatter implements ProductCategoryRequestFormatterInterface
{
    protected ?string $languageCode;

    protected ?bool $isActive;

    protected ?bool $isTop;

    protected ?int $perPage;

    protected ?int $page;

    public function __invoke(array $request): self
    {
        $this->languageCode = isset($request['language_code']) ? (string) $request['language_code'] : null;
        $this->isActive = isset($request['is_active']) ? (bool) $request['is_active'] : null;
        $this->isTop = isset($request['is_top']) ? (bool) $request['is_top'] : null;
        $this->perPage = isset($request['per_page']) ? (int) $request['per_page'] : null;
        $this->page = isset($request['page']) ? (int) $request['page'] : null;

        return $this;
    }

    public function getLanguageCode(): ?string
    {
        return $this->languageCode;
    }

    public function getIsActive(): ?bool
    {
        return $this->isActive;
    }

    public function getIsTop(): ?bool
    {
        return $this->isTop;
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
