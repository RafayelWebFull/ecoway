<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

final class RequestRejectField extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'update_profile_request_id',
        'field',
    ];

    public function updateProfileRequest(): HasOne
    {
        return $this->hasOne(UpdateProfileRequest::class, 'id', 'update_profile_request_id');
    }
}
