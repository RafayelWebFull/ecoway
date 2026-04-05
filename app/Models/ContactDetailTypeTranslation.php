<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use MongoDB\Laravel\Eloquent\SoftDeletes;

final class ContactDetailTypeTranslation extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'contact_detail_type_id',
        'language_id',
        'name',
    ];

    public function language(): HasOne
    {
        return $this->hasOne(Language::class, 'id', 'language_id');
    }

    public function contactDetailType(): HasOne
    {
        return $this->hasOne(ContactDetailType::class, 'id', 'contact_detail_type_id');
    }
}
