<?php

namespace App\Models;

use App\Traits\DateFormatter;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

final class UserBestRankHistory extends Model
{
    use DateFormatter, HasFactory;

    protected $fillable = [
        'user_id',
        'period_id',
        'rank',
    ];

    public function user(): hasOne
    {
        return $this->hasOne(User::class);
    }

    public function period(): HasOne
    {
        return $this->hasOne(Period::class, 'id', 'period_id');
    }

    public function createdAt(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $this->formatDate($value),
        );
    }
}
