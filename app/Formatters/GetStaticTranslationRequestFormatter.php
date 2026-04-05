<?php

declare(strict_types=1);

namespace App\Formatters;

use App\Formatters\Interfaces\GetStaticTranslationRequestFormatterInterface;

final class GetStaticTranslationRequestFormatter implements GetStaticTranslationRequestFormatterInterface
{
    protected string $primaryLanguageCode;

    protected string $secondaryLanguageCode;

    protected ?string $content;

    protected ?bool $isOnlyNotTranslated;

    protected ?int $perPage;

    protected ?int $page;

    public function __invoke(array $request): self
    {
        $this->primaryLanguageCode = (string) $request['primary_language_code'];
        $this->secondaryLanguageCode = (string) $request['secondary_language_code'];
        $this->content = isset($request['content']) ? (string) $request['content'] : null;
        $this->isOnlyNotTranslated = isset($request['is_only_not_translated']) ? (bool) $request['is_only_not_translated'] : null;
        $this->perPage = isset($request['per_page']) ? (int) $request['per_page'] : null;
        $this->page = isset($request['page']) ? (int) $request['page'] : null;

        return $this;
    }

    public function getPrimaryLanguageCode(): string
    {
        return $this->primaryLanguageCode;
    }

    public function getSecondaryLanguageCode(): string
    {
        return $this->secondaryLanguageCode;
    }

    public function getContent(): ?string
    {
        return $this->content;
    }

    public function getIsOnlyNotTranslated(): ?bool
    {
        return $this->isOnlyNotTranslated;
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
