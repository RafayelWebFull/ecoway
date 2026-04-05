<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use MongoDB\Laravel\Eloquent\SoftDeletes;

final class InvoiceType extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'type',
        'is_active',
    ];
}
