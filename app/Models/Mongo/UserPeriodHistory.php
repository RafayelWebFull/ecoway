<?php

namespace App\Models\Mongo;

use App\Enums\UserActivityEnum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Eloquent\Model;

final class UserPeriodHistory extends Model
{
    use HasFactory;

    protected $connection = 'mongodb';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'period_id',
        'level',
        'rank_id',
        'role_id',
        'ssid',
        'parent_ssid',
        'name',
        'email',
        'phone_number',
        'pos',
        'pv',
        'pgv',
        'tgv',
        'follower_count',
        'new_follower_count',
        'active_follower_count',
        'retired',
        'registered_at',
        'is_priority',
        'is_blocked_for_priority',
    ];

    public function getActivity(): ?int
    {
        return $this->attributes['retired'] ? UserActivityEnum::READY_TO_RETIRE->value :
            ($this->attributes['pv'] >= config('ecoway-conf.success_point') ?
                UserActivityEnum::ACTIVE->value : UserActivityEnum::INACTIVE->value);
    }

}
