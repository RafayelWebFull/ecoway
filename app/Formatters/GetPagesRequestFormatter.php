<?php

namespace App\Formatters;

use App\Formatters\Interfaces\GetPagesRequestFormatterInterface;

final class GetPagesRequestFormatter implements GetPagesRequestFormatterInterface
{
    protected ?string $languageCode;

    protected ?string $name;

    protected ?int $perPage;

    protected ?int $page;

    public function __invoke(array $request): self
    {
        $this->languageCode = isset($request['language_code']) ? (string) $request['language_code'] : null;
        $this->name = isset($request['name']) ? (string) $request['name'] : null;
        $this->perPage = isset($request['per_page']) ? (int) $request['per_page'] : null;
        $this->page = isset($request['page']) ? (int) $request['page'] : null;

        return $this;
    }

    public function getLanguageCode(): ?string
    {
        return $this->languageCode;
    }

    public function getName(): ?string
    {
        return $this->name;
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
