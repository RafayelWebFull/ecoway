<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\SoftDeletes;

final class UpdateProfileRequest extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'local_country_id',
        'local_country_region_id',
        'nationality_id',
        'name',
        'email',
        'phone_number',
        'document_type',
        'document_number',
        'birthdate',
        'address',
        'address2',
        'status',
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

    public function requestRejectField(): HasMany
    {
        return $this->hasMany(RequestRejectField::class, 'request_reject_field_id', 'id');
    }

    public function file(): MorphOne
    {
        return $this->morphOne(File::class, 'fileable');
    }
}
