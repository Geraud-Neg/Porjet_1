<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KycDocument extends Model
{
    protected $fillable = [
        'artisan_id', 'type_document', 'submission_version', 'replaces_document_id', 'chemin_fichier',
        'external_file_id', 'external_job_id', 'webhook_last_hash',
        'donnees_ocr', 'statut', 'commentaire_admin',
    ];

    protected $casts = [
        'donnees_ocr' => 'array',
    ];

    public function artisan()
    {
        return $this->belongsTo(Artisan::class);
    }

    public function decisions()
    {
        return $this->hasMany(KycDecision::class, 'kyc_document_id');
    }

    public function previousVersion()
    {
        return $this->belongsTo(KycDocument::class, 'replaces_document_id');
    }

    public function newerVersions()
    {
        return $this->hasMany(KycDocument::class, 'replaces_document_id');
    }
}
