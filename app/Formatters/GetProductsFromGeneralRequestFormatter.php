<?php

namespace App\Formatters;

use App\Formatters\Interfaces\GetProductsFromGeneralRequestFormatterInterface;

final class GetProductsFromGeneralRequestFormatter implements GetProductsFromGeneralRequestFormatterInterface
{
    protected string $languageCode;

    protected ?int $brandId;

    protected ?string $code;

    protected ?string $name;

    protected ?int $perPage;

    protected ?int $page;

    public function __invoke(array $request): self
    {
        $this->languageCode = (string) $request['language_code'];
        $this->brandId = isset($request['brand_id']) ? (int) $request['brand_id'] : null;
        $this->code = isset($request['code']) ? (string) $request['code'] : null;
        $this->name = isset($request['name']) ? (string) $request['name'] : null;
        $this->perPage = isset($request['per_page']) ? (int) $request['per_page'] : null;
        $this->page = isset($request['page']) ? (int) $request['page'] : null;

        return $this;
    }

    public function getLanguageCode(): string
    {
        return $this->languageCode;
    }

    public function getCode(): ?string
    {
        return $this->code;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function getBrandId(): ?int
    {
        return $this->brandId;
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
