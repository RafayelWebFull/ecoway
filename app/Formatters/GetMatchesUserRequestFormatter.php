<?php

namespace App\Formatters;

use App\Formatters\Interfaces\GetMatchesUserRequestFormatterInterface;

final class GetMatchesUserRequestFormatter implements GetMatchesUserRequestFormatterInterface
{
    protected ?string $phoneNumber;

    protected ?string $documentNumber;

    public function __invoke(array $request): self
    {
        $this->phoneNumber = isset($request['phone_number']) ? (string) $request['phone_number'] : null;
        $this->documentNumber = isset($request['document_number']) ? (string) $request['document_number'] : null;

        return $this;
    }

    public function getPhoneNumber(): ?string
    {
        return $this->phoneNumber;
    }

    public function getDocumentNumber(): ?string
    {
        return $this->documentNumber;
    }
}
