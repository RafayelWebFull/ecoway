<?php

namespace App\Formatters\Interfaces;

interface GetMatchesUserRequestFormatterInterface
{
    public function __invoke(array $request): self;

    public function getPhoneNumber(): ?string;

    public function getDocumentNumber(): ?string;
}
