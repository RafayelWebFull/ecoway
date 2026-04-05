<?php

namespace App\Formatters\Interfaces;

interface ProductCategoryRequestFormatterInterface
{
    public function __invoke(array $request): self;

    public function getLanguageCode(): ?string;

    public function getIsActive(): ?bool;

    public function getIsTop(): ?bool;

    public function getPerPage(): ?int;

    public function getPage(): ?int;
}
