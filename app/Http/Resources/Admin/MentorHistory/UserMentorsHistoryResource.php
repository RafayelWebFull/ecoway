<?php

namespace App\Http\Resources\Admin\MentorHistory;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class UserMentorsHistoryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'register_date' => $this['register_date'],
            'first_activation_date' => $this['first_activation_date'],
            'period_history' => [
                'data' => UserMentorPeriodsHistoryResource::collection($this['periods_history']->items()),
                'links' => [
                    'first' => $this['periods_history']->url(1),
                    'last' => $this['periods_history']->url($this['periods_history']->lastPage()),
                    'prev' => $this['periods_history']->previousPageUrl(),
                    'next' => $this['periods_history']->nextPageUrl(),
                ],
                'meta' => [
                    'current_page' => $this['periods_history']->currentPage(),
                    'from' => $this['periods_history']->firstItem(),
                    'last_page' => $this['periods_history']->lastPage(),
                    'links' => $this['periods_history']->linkCollection()->toArray(),
                    'path' => $this['periods_history']->path(),
                    'per_page' => $this['periods_history']->perPage(),
                    'to' => $this['periods_history']->lastItem(),
                    'total' => $this['periods_history']->total(),
                ],
            ],
        ];
    }
}
