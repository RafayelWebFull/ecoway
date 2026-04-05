<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

final class UserQualification extends Model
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
        'pos',
        'pgv',
        'tgv',
        'follower_count',
        'new_follower_count',
        'active_follower_count',
    ];

    public function users(): HasOne
    {
        return $this->hasOne(User::class, 'id', 'user_id');
    }

    public function getTeamIds(): array
    {
        return DB::table('user_qualifications')
            ->where('pos', 'like', $this->pos.'.%')
            ->orWhere('user_id', $this->user_id)
            ->select('user_id')
            ->pluck('user_id')
            ->toArray();
    }
}
