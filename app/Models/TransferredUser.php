<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

final class TransferredUser extends Model
{
    use HasFactory;

    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'transferred_user_id',
    ];

    /**
     * Get the user that owns the transfer.
     */
    public function user(): hasOne
    {
        return $this->hasOne(User::class, 'id', 'user_id');
    }

    /**
     * Get the transferred user.
     */
    public function transferredUser(): hasOne
    {
        return $this->hasOne(User::class, 'id', 'transferred_user_id');
    }
}
