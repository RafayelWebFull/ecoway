<?php

declare(strict_types=1);

namespace App\Formatters\Interfaces;

interface UserCommentRequestFormatterInterface
{
    public function __invoke(array $request): self;

    public function getUserNameOrSsid(): ?string;

    public function getCommentatorNameOrSsid(): ?string;

    public function getCharacteristic(): ?int;

    public function getUserId(): ?int;

    public function getPerPage(): ?int;

    public function getPage(): ?int;
}
