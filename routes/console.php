<?php

use Illuminate\Support\Facades\Schedule;

// Hosting compartido: sin workers. Una única entrada de cron de cPanel ejecuta
// `php artisan schedule:run` cada minuto (ver docs/es/despliegue-banahosting.md).
Schedule::command('auth:clear-resets')->daily();
