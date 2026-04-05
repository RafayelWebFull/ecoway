<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

final class PageSetting extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'type',
        'is_available',
    ];
}
