<?php

declare(strict_types=1);

namespace App\Formatters\Interfaces;

interface GetProductsFromGeneralRequestFormatterInterface
{

    public function __invoke(array $request): self;

    public function getLanguageCode(): string;

    public function getCode(): ?string;

    public function getName(): ?string;

    public function getBrandId(): ?int;

    public function getPerPage(): ?int;

    public function getPage(): ?int;
}
