<?php

use Illuminate\Support\Facades\Schedule;

// Jalankan di server: * * * * * php /path/ke/artisan schedule:run >> /dev/null 2>&1
Schedule::command('orders:expire')->everyFiveMinutes()->withoutOverlapping();
