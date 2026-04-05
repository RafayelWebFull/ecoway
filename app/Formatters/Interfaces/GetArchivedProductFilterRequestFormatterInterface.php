<?php

namespace App\Formatters\Interfaces;

interface GetArchivedProductFilterRequestFormatterInterface
{
    public function __invoke(array $request): self;

    public function getLanguageCode(): ?string;

    public function getCode(): ?string;

    public function getName(): ?string;

    public function getStartDate(): ?string;

    public function getEndDate(): ?string;

    public function getBrandId(): ?int;


    public function getPerPage(): ?int;

    public function getPage(): ?int;
}
