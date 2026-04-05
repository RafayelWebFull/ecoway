<?php

namespace App\Formatters;

use App\Formatters\Interfaces\GetArchiveNotificationRequestFormatterInterface;

final class GetArchiveNotificationRequestFormatter implements GetArchiveNotificationRequestFormatterInterface
{
    protected string $languageCode;

    protected ?int $perPage;

    protected ?int $page;

    public function __invoke(array $request): self
    {
        $this->languageCode = (string) $request['language_code'];
        $this->perPage = isset($request['per_page']) ? (int) $request['per_page'] : null;
        $this->page = isset($request['page']) ? (int) $request['page'] : null;

        return $this;
    }

    public function getLanguageCode(): string
    {
        return $this->languageCode;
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
