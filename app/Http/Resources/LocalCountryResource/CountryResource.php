<?php

namespace App\Http\Resources\LocalCountryResource;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class CountryResource extends JsonResource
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
            'currency_code' => $this->currency->code ?? '',
        ];
    }
}
