<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

final class ContactDetailType extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'contact_detail_id',
        'type',
        'contact',
    ];

    public function translations(): HasMany
    {
        return $this->hasMany(ContactDetailTypeTranslation::class, 'contact_detail_type_id', 'id');
    }
}
