<?php

namespace App\Http\Resources\Admin\ContactDetail;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ContactDetailResource extends JsonResource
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
            'is_active' => $this->is_active,
            'contacts' => ContactResource::collection($this->contacts),
            'translations' => ContactDetailTranslationResource::collection($this->translations),
        ];
    }
}
