<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class PromotionBranch extends Model
{
    use HasFactory;

    protected $fillable = [
        'promotion_id',
        'branch_id',
    ];

    public function promotion(): BelongsTo
    {
        return $this->belongsTo(Promotion::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
