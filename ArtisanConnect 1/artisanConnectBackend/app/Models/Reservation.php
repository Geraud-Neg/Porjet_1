<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reservation extends Model
{
    protected $fillable = [
        'client_id',
        'artisan_id',
        'description',
        'statut',
        'problem_description',
        'status',
        'address_street',
        'address_city',
        'booking_date',
        'booking_time',
        'price_total',
    ];

    protected $appends = ['problem_description', 'status'];

    public function getProblemDescriptionAttribute()
    {
        return $this->attributes['description'] ?? null;
    }

    public function setProblemDescriptionAttribute($value)
    {
        $this->attributes['description'] = $value;
    }

    public function getStatusAttribute()
    {
        return $this->attributes['statut'] ?? null;
    }

    public function setStatusAttribute($value)
    {
        $this->attributes['statut'] = $value;
    }

    public function client() { return $this->belongsTo(User::class, 'client_id'); }
    public function artisan() { return $this->belongsTo(User::class, 'artisan_id'); }
    public function clientUser() { return $this->belongsTo(User::class, 'client_id'); }
    public function artisanUser() { return $this->belongsTo(User::class, 'artisan_id'); }
    public function contrats() { return $this->hasMany(Contrat::class); }
    public function contrat() { return $this->hasOne(Contrat::class)->latestOfMany(); }
    public function contratActif() { return $this->hasOne(Contrat::class)->whereIn('statut', ['pending', 'active', 'counter_proposed']); }
    public function prestation() { return $this->hasOne(Prestation::class); }
    public function messages() { return $this->hasMany(Message::class); }
    public function avis() { return $this->hasOne(Avis::class); }
    public function ticketGarantie() { return $this->hasOne(TicketGarantie::class); }
}
