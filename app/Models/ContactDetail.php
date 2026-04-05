<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use MongoDB\Laravel\Eloquent\SoftDeletes;

final class ContactDetail extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'slug',
        'is_active',
    ];

    public function translations(): HasMany
    {
        return $this->hasMany(ContactDetailTranslation::class, 'contact_detail_id', 'id');
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(ContactDetailType::class, 'contact_detail_id', 'id');
    }
}
