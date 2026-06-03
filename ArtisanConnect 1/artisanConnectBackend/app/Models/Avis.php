<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Avis extends Model
{
    protected $fillable = ['reservation_id', 'client_id', 'artisan_id', 'note', 'commentaire'];

    public function reservation() { return $this->belongsTo(Reservation::class); }
    public function client() { return $this->belongsTo(User::class, 'client_id'); }
    public function artisan() { return $this->belongsTo(User::class, 'artisan_id'); }
}
