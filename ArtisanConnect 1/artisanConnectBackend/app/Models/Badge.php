<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Badge extends Model
{
    protected $fillable = ['artisan_id', 'niveau', 'motif', 'attribue_par', 'attribue_le'];

    protected $casts = ['attribue_le' => 'datetime'];

    public function artisan() { return $this->belongsTo(Artisan::class); }
    public function attribuePar() { return $this->belongsTo(User::class, 'attribue_par'); }
}
