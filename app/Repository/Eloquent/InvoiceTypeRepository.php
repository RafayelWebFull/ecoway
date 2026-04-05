<?php

declare(strict_types=1);

namespace App\Repository\Eloquent;

use App\Models\InvoiceType;
use App\Repository\InvoiceTypeRepositoryInterface;

final class InvoiceTypeRepository extends BaseRepository implements InvoiceTypeRepositoryInterface
{
    public function __construct(
        InvoiceType $model
    ) {
        parent::__construct($model);
    }
}
