<?php

namespace App\Formatters\Interfaces;

interface ProductRequestFormaterInterface
{
    public function __invoke(array $request): self;

    public function getLanguageCode(): ?string;

    public function getBrand(): ?array;

    public function getCategory(): ?array;

    public function getOrder(): ?array;

    public function getPerPage(): ?int;

    public function getSearch(): ?string;

    public function getCode(): ?string;

    public function getIsSelectPromotion(): ?bool;

    public function getIsFirstPromotion(): ?bool;
}
