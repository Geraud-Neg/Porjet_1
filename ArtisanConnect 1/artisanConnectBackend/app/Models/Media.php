<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Media extends Model
{
    protected $table = 'medias';

    protected $fillable = ['user_id', 'prestation_id', 'type', 'url', 'titre'];

    public function user() { return $this->belongsTo(User::class); }
    public function prestation() { return $this->belongsTo(Prestation::class); }
}
