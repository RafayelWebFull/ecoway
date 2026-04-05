<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Rank extends Model
{
    use HasFactory;

    const DIRECTOR_ID = 4;
    const ELITE_LEADER2_ID = 14;
    const ELITE_LEADER3_ID = 15;

    public $incrementing = false;

    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'title',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'rank_id', 'id');
    }
}
