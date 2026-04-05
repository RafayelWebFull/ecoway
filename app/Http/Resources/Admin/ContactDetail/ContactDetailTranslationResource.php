<?php

namespace App\Http\Resources\Admin\ContactDetail;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ContactDetailTranslationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'language_id' => $this->language_id,
            'language_code' => $this->language->locale,
            'name' => $this->name,
        ];
    }
}
