<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContreProposition extends Model
{
    protected $fillable = [
        'contrat_id', 'propose_par', 'scope_travaux',
        'montant', 'delai_jours', 'commentaire', 'statut',
    ];

    protected $casts = ['montant' => 'decimal:2'];

    public function contrat() { return $this->belongsTo(Contrat::class); }
    public function proposePar() { return $this->belongsTo(User::class, 'propose_par'); }
}
