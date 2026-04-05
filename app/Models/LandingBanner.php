<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;

final class LandingBanner extends Model
{
    use HasFactory;

    protected $fillable = [
        'is_active',
    ];

    public function file(): MorphOne
    {
        return $this->morphOne(File::class, 'fileable');
    }
}
