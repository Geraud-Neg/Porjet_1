<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Retrait extends Model
{
    protected $fillable = [
        'user_id', 'montant', 'operateur',
        'numero_telephone', 'fedapay_payout_id', 'statut',
    ];

    protected $casts = ['montant' => 'decimal:2'];

    public function user() { return $this->belongsTo(User::class); }
}
