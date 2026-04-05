<?php

namespace App\Http\Resources\BranchAccount;

use App\Enums\UserSourceEnum;
use App\Http\Resources\Wallet\GetWalletResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class GetUserForBranchOrderResource extends JsonResource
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
            'profile_image' => url($this->files->where('folder', config('storageFolder.user_profile'))->first()?->name),
            'parent_name' => $this->parent?->name,
            'parent_phone_number' => $this->parent?->phone_number,
            'parent_profile_image' => url($this->parent?->files->where('folder', config('storageFolder.user_profile'))->first()?->name),
            'email' => $this->email,
            'phone_number' => $this->phone_number,
            'rank' => $this->rank?->title ?? 0,
            'source' => UserSourceEnum::from($this->source)->label(),
            'is_blocked' => $this->is_blocked,
            'is_priority' => $this->is_priority,
            'is_blocked_for_priority' => $this->is_blocked_for_priority,
            'is_first_activation' => $this->is_first_activation,
            'is_in_top' => $this->is_in_top,
            'best_rank' => $this->best_rank,
            'activity' => $this->getActivity(),
            'birthdate' => $this->settings->birthdate,
            'document_number' => $this->settings->document_number,
            'document_image' => url($this->files->where('folder', config('storageFolder.user_document'))->first()?->name),
            'address' => $this->settings->address,
            'address2' => $this->settings->address2,
            'local_country_id' => $this->settings->localCountry?->id,
            'local_country' => $this->settings->localCountry?->name,
            'local_country_currency' => $this->settings->localCountry?->currency_code,
            'nationality_id' => $this->settings->nationality?->id,
            'nationality' => $this->settings->nationality?->name,
            'document_type' => $this->settings->document_type,
            'local_country_region_id' => $this->settings->localRegion?->id,
            'local_region' => $this->settings->localRegion?->name,
            'is_available_store_page' => $this->settings->is_available_store_page,
            'is_closed_for_bonus_calculation' => $this->settings->is_closed_for_bonus_calculation,
            'role' => $this->getRole(),
            'wallet' => GetWalletResource::collection($this->wallet),
            'characteristics_count' => $this->characteristics_count,
        ];
    }
}
