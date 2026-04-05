<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Period extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'is_completed',
        'budget',
        'start_date',
        'end_date',
    ];

    public function histories(): HasMany
    {
        return $this->hasMany(History::class, 'period_id', 'id');
    }
}
