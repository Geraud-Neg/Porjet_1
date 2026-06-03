<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Contrat extends Model
{
    protected $fillable = [
        'reservation_id', 'scope_travaux', 'montant', 'delai_jours',
        'commentaire', 'statut', 'validation_code', 'identites_masquees', 'clause_deblocage_partiel',
        'rounds_negociation', 'date_conclusion', 'date_expiration_depot',
    ];

    protected $casts = [
        'identites_masquees' => 'boolean',
        'clause_deblocage_partiel' => 'boolean',
        'date_conclusion' => 'datetime',
        'date_expiration_depot' => 'datetime',
        'montant' => 'decimal:2',
    ];

    public function reservation() { return $this->belongsTo(Reservation::class); }
    public function clientUser() { return $this->hasOneThrough(User::class, Reservation::class, 'id', 'id', 'reservation_id', 'client_id'); }
    public function artisanUser() { return $this->hasOneThrough(User::class, Reservation::class, 'id', 'id', 'reservation_id', 'artisan_id'); }
    public function contrePropositions() { return $this->hasMany(ContreProposition::class); }
    public function paiement() { return $this->hasOne(Paiement::class); }
}
