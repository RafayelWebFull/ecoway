<?php

namespace App\Http\Resources\Admin\Invoice;

use App\Services\InvoiceService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ActiveInvoiceTypeResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'type' => InvoiceService::mapTypeToStatus($this->type),
            'is_active' => $this->is_active,
        ];
    }
}
