<?php

use App\Models\Dispositivo;
use App\Models\LogSistema;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use App\Services\DispositivoService;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');


Schedule::call(function () {
    DispositivoService::atualizarStatus(
        name: 'esp32',
        online: false,
        origem: 'SCHEDULER',
        timeout: 20
    );
})->everyTenSeconds();
