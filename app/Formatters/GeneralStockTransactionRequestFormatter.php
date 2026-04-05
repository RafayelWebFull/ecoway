<?php

declare(strict_types=1);

namespace App\Formatters;

use App\Formatters\Interfaces\GeneralStockTransactionRequestFormatterInterface;
use App\Traits\DateRangeSanitizer;

final class GeneralStockTransactionRequestFormatter implements GeneralStockTransactionRequestFormatterInterface
{
    use DateRangeSanitizer;

    protected ?string $languageCode;

    protected ?string $startDate;

    protected ?string $endDate;

    protected ?int $brandId;

    protected ?string $code;

    protected ?int $state;

    protected ?int $perPage;

    protected ?int $page;

    public function __invoke(array $request): self
    {
        $this->languageCode = isset($request['language_code']) ? (string) $request['language_code'] : null;
        $this->startDate = isset($request['start_date']) ? (string) $request['start_date'] : null;
        $this->endDate = isset($request['end_date']) ? (string) $request['end_date'] : null;
        $this->brandId = isset($request['brand_id']) ? (int) $request['brand_id'] : null;
        $this->code = isset($request['code']) ? (string) $request['code'] : null;
        $this->state = isset($request['state']) ? (int) $request['state'] : null;
        $this->perPage = isset($request['per_page']) ? (int) $request['per_page'] : null;
        $this->page = isset($request['page']) ? (int) $request['page'] : null;

        return $this;
    }

    public function getLanguageCode(): ?string
    {
        return $this->languageCode;
    }

    public function getStartDate(): ?string
    {
        return $this->normalizeStartDate($this->startDate);
    }

    public function getEndDate(): ?string
    {
        return $this->normalizeEndDate($this->endDate);
    }

    public function getBrandId(): ?int
    {
        return $this->brandId;
    }

    public function getCode(): ?string
    {
        return $this->code;
    }

    public function getState(): ?int
    {
        return $this->state;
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
