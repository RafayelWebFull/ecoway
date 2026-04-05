<?php

declare(strict_types=1);

namespace App\Repository\Eloquent;

use App\Models\CurrencyExchange;
use App\Repository\CurrencyExchangeRepositoryInterface;

final class CurrencyExchangeRepository
    extends BaseRepository
    implements CurrencyExchangeRepositoryInterface
{
    public function __construct(
        CurrencyExchange $model
    )
    {
        parent::__construct($model);
    }
}
