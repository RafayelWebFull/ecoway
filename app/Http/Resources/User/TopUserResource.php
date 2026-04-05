<?php

namespace App\Http\Resources\User;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class TopUserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'top_highest_pgv' => TopHighestPgvResource::collection($this['top_highest_pgv']),
            'top_best_recruiter' => TopBestRecruiterResource::collection($this['top_best_recruiter']),
            'top_best_mentor' => TopBestMentorResource::collection($this['top_best_mentor']),
            'blocked_users_for_top_highest_pgv' => TopBlockedUserResource::collection($this['blocked_users_for_top_highest_pgv']),
            'blocked_users_for_top_best_recruiter' => TopBlockedUserResource::collection($this['blocked_users_for_top_best_recruiter']),
            'blocked_users_for_top_best_mentor' => TopBlockedUserResource::collection($this['blocked_users_for_top_best_mentor']),
        ];
    }
}
