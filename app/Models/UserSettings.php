<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

final class UserSettings extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'retired_user_id',
        'birthdate',
        'local_country_id',
        'local_country_region_id',
        'nationality_id',
        'document_type',
        'document_number',
        'address',
        'address2',
        'have_update_request',
        'status',
        'is_available_store_page',
        'is_closed_for_bonus_calculation',
        'is_blocked_for_top_pgv',
        'is_blocked_for_top_mentor',
        'is_blocked_for_top_recruiter',
    ];

    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'id', 'user_id');
    }

    public function localCountry(): HasOne
    {
        return $this->hasOne(LocalCountry::class, 'id', 'local_country_id');
    }

    public function localRegion(): HasOne
    {
        return $this->hasOne(LocalCountryRegion::class, 'id', 'local_country_region_id');
    }

    public function nationality(): HasOne
    {
        return $this->hasOne(Nationality::class, 'id', 'nationality_id');
    }
}
