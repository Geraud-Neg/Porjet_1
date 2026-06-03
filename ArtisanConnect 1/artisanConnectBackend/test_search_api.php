<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Http\Request;
use App\Http\Controllers\Api\ArtisanController;

$request = Request::create('/api/artisans', 'GET', ['q' => 'Plomberie']);
$controller = new ArtisanController();
$response = $controller->index($request);

echo "Recherche pour 'Plomberie':\n";
echo json_encode(json_decode($response->getContent()), JSON_PRETTY_PRINT);

echo "\n\nRecherche pour 'Cotonou':\n";
$request2 = Request::create('/api/artisans', 'GET', ['ville' => 'Cotonou']);
$response2 = $controller->index($request2);
echo json_encode(json_decode($response2->getContent()), JSON_PRETTY_PRINT);
