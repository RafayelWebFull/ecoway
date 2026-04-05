<?php

namespace App\Models;

use App\Traits\DateFormatter;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

final class UserComment extends Model
{
    use DateFormatter, HasFactory;

    protected $fillable = [
        'user_id',
        'commentator_id',
        'comment',
        'characteristic',
    ];

    public function user(): hasOne
    {
        return $this->hasOne(User::class, 'id', 'user_id');
    }

    public function commentator(): hasOne
    {
        return $this->hasOne(User::class, 'id', 'commentator_id');
    }

    public function createdAt(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $this->formatDate($value),
        );
    }
}
