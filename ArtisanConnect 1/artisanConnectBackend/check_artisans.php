<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Artisan;
use App\Models\User;

$count = Artisan::count();
echo "Nombre d'artisans: $count\n";

if ($count > 0) {
    $artisans = Artisan::with('user')->get();
    foreach ($artisans as $a) {
        echo "ID: {$a->id}, Metier: {$a->metier}, Nom: {$a->user->name}, Ville: {$a->user->ville}\n";
    }
} else {
    echo "Aucun artisan dans la base.\n";
}
