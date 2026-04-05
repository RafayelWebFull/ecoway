<?php

declare(strict_types=1);

namespace App\Formatters\Interfaces;

interface GetStaticTranslationRequestFormatterInterface
{
    public function __invoke(array $request): self;

    public function getPrimaryLanguageCode(): string;

    public function getSecondaryLanguageCode(): string;

    public function getContent(): ?string;

    public function getIsOnlyNotTranslated(): ?bool;

    public function getPerPage(): ?int;

    public function getPage(): ?int;
}
