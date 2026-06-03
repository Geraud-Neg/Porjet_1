<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Client extends Model
{
    protected $fillable = ['user_id', 'adresse'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function reservationsAsClient()
    {
        return $this->hasMany(Reservation::class, 'client_id', 'user_id');
    }
}
