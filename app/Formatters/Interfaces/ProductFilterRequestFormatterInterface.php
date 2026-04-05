<?php

namespace App\Formatters\Interfaces;

interface ProductFilterRequestFormatterInterface
{
    public function __invoke(array $request): self;

    public function getLanguageCode(): ?string;

    public function getCode(): ?string;

    public function getBrandId(): ?int;

    public function getIsNew(): ?bool;

    public function getIsNewColor(): ?bool;

    public function getIsRestocked(): ?bool;

    public function getIsOutOfStock(): ?bool;

    public function getIsBestseller(): ?bool;

    public function getIsAvailable(): ?bool;

    public function getPerPage(): ?int;

    public function getPage(): ?int;
}
