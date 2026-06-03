<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');


use Illuminate\Support\Facades\Schedule;

// Expire les contrats acceptés non payés après 48h (vérification toutes les heures)
Schedule::command('contract:expire')->hourly();

// Libération automatique des fonds séquestrés après 7 jours sans validation
Schedule::command('escrow:auto-release')->dailyAt('02:00');

// Clôture automatique des litiges sans réponse après 48h
Schedule::command('disputes:auto-resolve')->hourly();
