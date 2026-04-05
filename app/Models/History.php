<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

final class History extends Model
{
    use HasFactory;

    const HIGHER_DIRECTOR = [4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15];

    const ELITE_LEADER_PULL = [13, 14, 15];

    const HIGHER_LEADER = [8, 9, 10, 11, 12, 13, 14, 15];

    const LESS_DIRECTOR = [1, 2, 3];

    const ELITE_LEADERS = [12, 13, 14, 15];

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'retired_user_id',
        'period_id',
        'rank_id',
        'wallet_id',
        'amount',
        'point',
        'pgv',
        'tgv',
        'is_active',
    ];

    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'id', 'user_id') ??
               $this->hasOne(RetiredUser::class, 'id', 'retired_user_id');
    }

    public function ranks(): HasOne
    {
        return $this->hasOne(Rank::class, 'id', 'rank_id');
    }

    public function retiredUser(): HasOne
    {
        return $this->hasOne(RetiredUser::class, 'id', 'retired_user_id');
    }

    public function period(): HasOne
    {
        return $this->hasOne(Period::class, 'id', 'period_id');
    }

    public function wallets(): HasOne
    {
        return $this->hasOne(Wallet::class, 'id', 'wallet_id');
    }

    public function startDate(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => Carbon::parse($value)->format('Y-m-d'),
        );
    }
}
