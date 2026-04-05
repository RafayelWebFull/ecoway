<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

final class RetiredUser extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'id',
        'ssid',
        'parent_ssid',
        'point',
        'phone_number',
        'name',
        'email',
    ];

    public function settings(): HasOne
    {
        return $this->hasOne(UserSettings::class, 'retired_user_id', 'id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'retired_user_id', 'id');
    }
}
