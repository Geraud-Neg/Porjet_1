<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "SOLDES:\n";
foreach (\App\Models\Solde::all() as $s) {
    echo "User ID: {$s->user_id}, Contexte: {$s->contexte}, Dispo: {$s->solde_disponible}, Bloque: {$s->solde_bloque}\n";
}

echo "PAIEMENTS:\n";
foreach (\App\Models\Paiement::all() as $p) {
    echo "ID: {$p->id}, Artisan ID: {$p->artisan_id}, Statut: {$p->statut}, Montant Artisan: {$p->montant_artisan}, Montant Libere: {$p->montant_libere}\n";
}
