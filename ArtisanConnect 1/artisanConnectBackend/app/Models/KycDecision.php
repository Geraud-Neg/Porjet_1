<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KycDecision extends Model
{
    protected $fillable = ['artisan_id', 'kyc_document_id', 'admin_id', 'decision', 'motif'];

    public function artisan()
    {
        return $this->belongsTo(Artisan::class);
    }

    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function document()
    {
        return $this->belongsTo(KycDocument::class, 'kyc_document_id');
    }
}
