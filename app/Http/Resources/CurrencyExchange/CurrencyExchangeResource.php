<?php

namespace App\Http\Resources\CurrencyExchange;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class CurrencyExchangeResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'local_country_id' => $this->local_country_id,
            'site_currency_id' => $this->site_currency_id,
            'site_currency_code' => $this->siteCurrency->code,
            'rate' => $this->rate,
        ];
    }
}
