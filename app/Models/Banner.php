<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;

final class Banner extends Model
{
    use HasFactory;

    protected $fillable = [
        'type',
        'priority_status',
    ];

    public function file(): MorphOne
    {
        return $this->morphOne(File::class, 'fileable');
    }
}
