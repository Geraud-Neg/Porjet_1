<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Artisan extends Model
{
    protected $fillable = [
        'user_id', 'metier', 'bio', 'badge_level', 'kyc_status', 'statut_disponibilite', 'ville', 'latitude', 'longitude', 'diplomes',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function services()
    {
        return $this->hasMany(ArtisanService::class);
    }

    public function badges()
    {
        return $this->hasMany(Badge::class);
    }

    public function reservationsAsArtisan()
    {
        return $this->hasMany(Reservation::class, 'artisan_id', 'user_id');
    }

    public function medias()
    {
        return $this->hasManyThrough(Media::class, User::class, 'id', 'user_id', 'user_id', 'id');
    }

    /**
     * Note moyenne de l'artisan
     */
    public function noteMoyenne(): float
    {
        $avg = Avis::where('artisan_id', $this->user_id)->avg('note');
        return round($avg ?? 0, 1);
    }

    public function kycDocuments()
    {
        return $this->hasMany(KycDocument::class);
    }

    public function kycDecisions()
    {
        return $this->hasMany(KycDecision::class);
    }
}
