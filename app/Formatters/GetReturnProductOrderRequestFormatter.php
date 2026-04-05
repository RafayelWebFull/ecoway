<?php

namespace App\Formatters;

use App\Formatters\Interfaces\GetReturnProductOrderRequestFormatterInterface;
use App\Traits\DateRangeSanitizer;

final class GetReturnProductOrderRequestFormatter implements GetReturnProductOrderRequestFormatterInterface
{
    use DateRangeSanitizer;

    protected ?string $startDate;

    protected ?string $endDate;

    protected ?int $branchId;

    protected ?int $status;

    protected ?string $productColorCode;

    protected ?string $languageCode;

    protected ?int $perPage;

    protected ?int $page;

    public function __invoke(array $request): self
    {
        $this->startDate = mOptimal($request['start_date'] ?? null);
        $this->endDate = mOptimal($request['end_date'] ?? null);
        $this->branchId = mOptimal($request['branch_id'] ?? null, 'int');
        $this->status = mOptimal($request['status'] ?? null, 'int');
        $this->productColorCode = mOptimal($request['product_code'] ?? null);
        $this->languageCode = mOptimal($request['language_code']);
        $this->perPage = mOptimal($request['per_page'] ?? null, 'int');
        $this->page = mOptimal($request['page'] ?? null, 'int');

        return $this;
    }

    public function getStartDate(): ?string
    {
        return $this->normalizeStartDate($this->startDate);
    }

    public function getEndDate(): ?string
    {
        return $this->normalizeEndDate($this->endDate);
    }

    public function getBranchId(): ?int
    {
        return $this->branchId;
    }

    public function getProductColorCode(): ?string
    {
        return $this->productColorCode;
    }

    public function getStatus(): ?int
    {
        return $this->status;
    }

    public function getLanguageCode(): string
    {
        return $this->languageCode;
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
