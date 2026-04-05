<?php

namespace App\Formatters;

use App\Formatters\Interfaces\GetPartnersListForAdminRequestFormatterInterface;

final class GetPartnersListForAdminRequestFormatter implements GetPartnersListForAdminRequestFormatterInterface
{
    protected ?string $searchPartnerNameOrSsid;

    protected ?string $searchMentorNameOrSsid;

    protected ?int $countryId;

    protected ?int $regionId;

    protected ?string $createdAt;

    protected ?int $rankId;

    protected ?int $roleId;

    protected ?string $email;

    protected ?int $status;

    protected ?int $socialMedia;

    protected ?string $nickName;

    protected ?string $link;

    protected ?string $phoneNumber;

    protected ?bool $rankMoreThanZero;

    protected ?bool $roleMoreThanZero;

    protected ?bool $isPriority;

    protected ?bool $isActive;

    protected ?bool $isBlocked;

    protected ?int $perPage;

    protected ?int $page;

    public function __invoke(array $request): self
    {
        $this->searchPartnerNameOrSsid = isset($request['search_partner_name_or_ssid']) ?
            (string) $request['search_partner_name_or_ssid'] : null;
        $this->searchMentorNameOrSsid = isset($request['search_mentor_name_or_ssid']) ?
            (string) $request['search_mentor_name_or_ssid'] : null;
        $this->countryId = isset($request['local_country_id']) ? (int) $request['local_country_id'] : null;
        $this->regionId = isset($request['local_country_region_id']) ? (int) $request['local_country_region_id'] : null;
        $this->createdAt = isset($request['created_at']) ? (string) $request['created_at'] : null;
        $this->rankId = isset($request['rank_id']) ? (int) $request['rank_id'] : null;
        $this->roleId = isset($request['role_id']) ? (int) $request['role_id'] : null;
        $this->email = isset($request['email']) ? (string) $request['email'] : null;
        $this->status = isset($request['status']) ? (int) $request['status'] : null;
        $this->socialMedia = isset($request['social_media']) ? (int) $request['social_media'] : null;
        $this->nickName = isset($request['nick_name']) ? (string) $request['nick_name'] : null;
        $this->link = isset($request['link']) ? (string) $request['link'] : null;
        $this->phoneNumber = isset($request['phone_number']) ? (string) $request['phone_number'] : null;
        $this->rankMoreThanZero = isset($request['rank_more_than_zero']) ?
            (string) $request['rank_more_than_zero'] : null;
        $this->roleMoreThanZero = isset($request['role_more_than_zero']) ?
            (string) $request['role_more_than_zero'] : null;
        $this->isPriority = isset($request['is_priority']) ? (string) $request['is_priority'] : null;
        $this->isActive = isset($request['is_active']) ? (string) $request['is_active'] : null;
        $this->isBlocked = isset($request['is_blocked']) ? (string) $request['is_blocked'] : null;
        $this->page = isset($request['page']) ? (int) $request['page'] : null;
        $this->perPage = isset($request['per_page']) ? (int) $request['per_page'] : null;

        return $this;
    }

    public function getSearchPartnerNameOrSsid(): ?string
    {
        return $this->searchPartnerNameOrSsid;
    }

    public function getSearchMentorNameOrSsid(): ?string
    {
        return $this->searchMentorNameOrSsid;
    }

    public function getCountryId(): ?int
    {
        return $this->countryId;
    }

    public function getRegionId(): ?int
    {
        return $this->regionId;
    }

    public function getCreatedAt(): ?string
    {
        return $this->createdAt;
    }

    public function getRankId(): ?int
    {
        return $this->rankId;
    }

    public function getRoleId(): ?int
    {
        return $this->roleId;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function getStatus(): ?int
    {
        return $this->status;
    }

    public function getSocialMedia(): ?int
    {
        return $this->socialMedia;
    }

    public function getNickName(): ?string
    {
        return $this->nickName;
    }

    public function getLink(): ?string
    {
        return $this->link;
    }

    public function getPhoneNumber(): ?string
    {
        return $this->phoneNumber;
    }

    public function getRankMoreThanZero(): ?int
    {
        return $this->rankMoreThanZero;
    }

    public function getRoleMoreThanZero(): ?int
    {
        return $this->roleMoreThanZero;
    }

    public function getIsPriority(): ?int
    {
        return $this->isPriority;
    }

    public function getIsActive(): ?int
    {
        return $this->isActive;
    }

    public function getIsBlocked(): ?int
    {
        return $this->isBlocked;
    }

    public function getPage(): ?int
    {
        return $this->page;
    }

    public function getPerPage(): ?int
    {
        return $this->perPage;
    }
}
