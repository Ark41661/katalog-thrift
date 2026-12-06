<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Auto-cancel unpaid Transfer Bank orders older than 24 hours so 1-of-1 thrift stock is released
Schedule::command('orders:expire-pending --hours=24')->hourly();
