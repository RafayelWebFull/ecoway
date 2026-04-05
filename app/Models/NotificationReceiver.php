<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

final class NotificationReceiver extends Model
{
    use HasFactory;

    protected $fillable = [
        'notification_id',
        'receiver_type',
    ];
}
