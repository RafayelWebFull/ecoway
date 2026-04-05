<?php

namespace App\Http\Resources\User;

use App\Enums\PriorityUserContactStatusEnum;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class GetUsersForAdminResource extends JsonResource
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
            'ssid' => $this->ssid,
            'name' => $this->name,
            'email' => $this->email,
            'point' => $this->point,
            'phone_number' => $this->phone_number,
            'profile_image' => url($this->files->where('folder', config('storageFolder.user_profile'))->first()?->name),
            'mentor_ssid' => $this->parent_ssid,
            'mentor' => $this->parent?->name,
            'local_country_region_id' => $this->settings->localRegion?->id,
            'local_region' => $this->settings->localRegion?->name,
            'is_blocked' => $this->is_blocked,
            'is_priority' => $this->is_priority,
            'is_blocked_for_priority' => $this->is_blocked_for_priority,
            'retired' => $this->retired,
            'rank_id' => $this->rank_id,
            'role' => $this->getRole(),
            'have_update_priority_request' => (int) (
                $this->priorityContactRequest->first()?->status === PriorityUserContactStatusEnum::PENDING->value
            ),
            'created_at' => Carbon::parse($this->created_at)->format('Y-m-d H:i:s'),
        ];
    }
}
