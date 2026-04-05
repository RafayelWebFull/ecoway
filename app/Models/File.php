<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

final class File extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'folder',
        'priority_status',
        'fileable_id',
        'fileable_type',
        'is_active',
    ];

    public function fileable(): MorphTo
    {
        return $this->morphTo();
    }

    public function getOriginalName(): string
    {
        $pathArray = explode('/', $this->name);
        return end($pathArray);
    }
}
