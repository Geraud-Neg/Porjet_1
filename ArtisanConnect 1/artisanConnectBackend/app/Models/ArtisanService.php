<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ArtisanService extends Model
{
    protected $fillable = ['artisan_id', 'name', 'price_min', 'price_max', 'description'];

    protected $casts = [
        'price_min' => 'decimal:2',
        'price_max' => 'decimal:2',
    ];

    public function artisan()
    {
        return $this->belongsTo(Artisan::class);
    }
}
