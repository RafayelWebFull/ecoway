<?php

namespace App\Http\Resources\LocalCountryResource;

use App\Http\Resources\CurrencyExchange\CurrencyExchangeResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class LocalCountryResource extends JsonResource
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
            'name' => $this->name,
            'code' => $this->code,
            'lang_name' => $this->lang_name,
            'lang_code' => $this->lang_code,
            'flag' => $this->flag,
            'currency_code' => $this->currency_code,
            'currency_exchanges' => CurrencyExchangeResource::collection($this->currencyExchanges),
            'is_deletable' => ! $this->is_deletable,
        ];
    }
}
