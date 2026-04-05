<?php

namespace App\Http\Resources\User;

use App\Enums\ExportedFileStatusEnum;
use App\Enums\ExportedFileTypeEnum;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ExportedFileResource extends JsonResource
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
            'user_id' => $this->user_id,
            'file' => url('storage/'.ltrim($this->file, '/')),
            'type' => $this->type,
            'status' => $this->status,
            'size' => $this->size,
            'created_at' => $this->created_at,
        ];
    }
}
