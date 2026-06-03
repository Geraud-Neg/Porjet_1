<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Contrat;

$c = Contrat::find(1);
if ($c) {
    $c->statut = 'accepted';
    $c->save();
    echo "Contrat #1 mis a jour en 'accepted'.\n";
} else {
    echo "Contrat #1 introuvable.\n";
}
