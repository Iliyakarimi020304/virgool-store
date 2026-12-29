<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HeroImage extends Model
{
    protected $fillable = [
        'url',
        'mobile_url',
        'alt_text',
        'sort_order',
    ];
}
