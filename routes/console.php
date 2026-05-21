<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('about-assessment', function () {
    $this->info('Kidzori Assessment System starter is ready.');
});
