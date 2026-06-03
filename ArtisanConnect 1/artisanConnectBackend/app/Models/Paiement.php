<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Paiement extends Model
{
    protected $fillable = [
        'contrat_id', 'client_id', 'artisan_id',
        'montant_total', 'montant_commission', 'montant_artisan', 'montant_libere',
        'fedapay_transaction_id', 'statut',
    ];

    protected $casts = [
        'montant_total' => 'decimal:2',
        'montant_commission' => 'decimal:2',
        'montant_artisan' => 'decimal:2',
        'montant_libere' => 'decimal:2',
    ];

    public function contrat() { return $this->belongsTo(Contrat::class); }
    public function client() { return $this->belongsTo(User::class, 'client_id'); }
    public function artisan() { return $this->belongsTo(User::class, 'artisan_id'); }
    public function ticketGarantie() { return $this->hasOne(TicketGarantie::class); }
}
