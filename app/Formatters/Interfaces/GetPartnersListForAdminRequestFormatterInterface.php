<?php

namespace App\Formatters\Interfaces;

interface GetPartnersListForAdminRequestFormatterInterface
{
    public function __invoke(array $request): self;

    public function getSearchPartnerNameOrSsid(): ?string;

    public function getSearchMentorNameOrSsid(): ?string;

    public function getCountryId(): ?int;

    public function getRegionId(): ?int;

    public function getCreatedAt(): ?string;

    public function getRankId(): ?int;

    public function getRoleId(): ?int;

    public function getEmail(): ?string;

    public function getStatus(): ?int;

    public function getSocialMedia(): ?int;

    public function getNickName(): ?string;

    public function getLink(): ?string;

    public function getPhoneNumber(): ?string;

    public function getRankMoreThanZero(): ?int;

    public function getRoleMoreThanZero(): ?int;

    public function getIsPriority(): ?int;

    public function getIsActive(): ?int;

    public function getIsBlocked(): ?int;
}
