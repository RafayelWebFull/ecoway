<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

final class ProductTranslation extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'product_id',
        'language_id',
        'name',
        'section_description_1',
        'section_title_2',
        'section_description_2',
        'section_title_3',
        'section_description_3',
        'section_title_4',
        'section_description_4',
    ];

    public function product(): HasOne
    {
        return $this->hasOne(Product::class, 'id', 'product_id');
    }

    public function language(): HasOne
    {
        return $this->hasOne(Language::class, 'id', 'language_id');
    }

    public function languageLocale(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $this->language?->locale,
        );
    }
}
