<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TicketGarantie extends Model
{
    protected $table = 'tickets_garantie';

    protected $fillable = [
        'reservation_id', 'paiement_id', 'statut',
        'date_expiration', 'motif_litige', 'opened_by', 'opened_by_user_id', 'preuves', 'resolution', 'resolu_par',
    ];

    protected $casts = [
        'date_expiration' => 'datetime',
        'preuves' => 'array',
    ];

    public function reservation() { return $this->belongsTo(Reservation::class); }
    public function paiement() { return $this->belongsTo(Paiement::class); }
    public function resoluPar() { return $this->belongsTo(User::class, 'resolu_par'); }
    public function openedByUser() { return $this->belongsTo(User::class, 'opened_by_user_id'); }
}
