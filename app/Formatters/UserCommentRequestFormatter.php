<?php

namespace App\Formatters;

use App\Formatters\Interfaces\UserCommentRequestFormatterInterface;

final class UserCommentRequestFormatter implements UserCommentRequestFormatterInterface
{
    protected ?string $userNameOrSsid;

    protected ?string $commentatorNameOrSid;

    protected ?int $characteristic;

    protected ?int $userId;

    protected ?int $perPage;

    protected ?int $page;

    public function __invoke(array $request): self
    {
        $this->userNameOrSsid = isset($request['user_name_or_ssid']) ? (string) $request['user_name_or_ssid'] : null;
        $this->commentatorNameOrSid = isset($request['commentator_name_or_ssid']) ?
            (string) $request['commentator_name_or_ssid'] : null;
        $this->characteristic = isset($request['characteristic']) ? (int) $request['characteristic'] : null;
        $this->userId = isset($request['user_id']) ? (int) $request['user_id'] : null;
        $this->perPage = isset($request['per_page']) ? (int) $request['per_page'] : null;
        $this->page = isset($request['page']) ? (int) $request['page'] : null;

        return $this;
    }

    public function getUserNameOrSsid(): ?string
    {
        return $this->userNameOrSsid;
    }

    public function getCommentatorNameOrSsid(): ?string
    {
        return $this->commentatorNameOrSid;
    }

    public function getCharacteristic(): ?int
    {
        return $this->characteristic;
    }

    public function getUserId(): ?int
    {
        return $this->userId;
    }

    public function getPerPage(): ?int
    {
        return $this->perPage;
    }

    public function getPage(): ?int
    {
        return $this->page;
    }
}
