<?php
require __DIR__.'/home-qa-bootstrap.php';
Illuminate\Support\Facades\Artisan::call('migrate',['--force'=>true]);
echo Illuminate\Support\Facades\Artisan::output();
