<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Schedule Daily Database Backup
use Illuminate\Support\Facades\Schedule;

Schedule::command('backup:database')->daily()->at('02:00');
