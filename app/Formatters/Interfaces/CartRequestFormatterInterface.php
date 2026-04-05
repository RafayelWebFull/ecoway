<?php

namespace App\Formatters\Interfaces;

interface CartRequestFormatterInterface
{
    public function __invoke(array $request): self;

    public function getProductColorId(): ?int;

    public function getQuantity(): ?int;

    public function getLanguageCode(): ?string;

    public function getProductColorIds(): ?array;

    public function getSetQuantity(): ?int;

    public function getPromotionId(): ?int;
}
