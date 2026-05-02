<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ArtisanAvailability extends Model
{
    protected $fillable = ['user_id', 'day', 'is_available', 'start_time', 'end_time'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
