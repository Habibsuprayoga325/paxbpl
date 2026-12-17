<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Jadwal pengingat otomatis sesuai Flowchart (Rakor +3 hari, Agenda H-1, Absensi H+1 & lewat H+3)
Schedule::command('pabpl:kirim-pengingat')->hourly()->withoutOverlapping();
