<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    /**
     * The fields that may be filled in with create() and update().
     * Anything not listed here is ignored, so a visitor cannot sneak in
     * extra fields (such as id or created_at) by editing the form.
     */
    protected $fillable = [
        'code',
        'name',
        'quantity',
        'price',
        'description',
    ];
}
