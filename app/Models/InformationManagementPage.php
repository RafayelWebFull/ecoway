<?php

namespace App\Models;

use App\Traits\DateFormatter;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

final class InformationManagementPage extends Model
{
    use DateFormatter, HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'slug',
        'type',
    ];

    public function translations(): HasMany
    {
        return $this->hasMany(InfManagementPageTranslation::class, 'inf_management_id', 'id');
    }

    public function updatedAt(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $this->formatDate($value)
        );
    }
}
