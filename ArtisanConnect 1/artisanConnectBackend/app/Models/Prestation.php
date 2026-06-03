<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Prestation extends Model
{
    protected $fillable = [
        'reservation_id', 'statut', 'date_debut', 'date_fin',
        'commentaire_artisan', 'commentaire_client',
    ];

    protected $casts = [
        'date_debut' => 'datetime',
        'date_fin' => 'datetime',
    ];

    public function reservation() { return $this->belongsTo(Reservation::class); }
    public function medias() { return $this->hasMany(Media::class); }
}
