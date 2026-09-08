<?php
// Isolated browser QA: never connect this harness to the business database.
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$directory = realpath(__DIR__.'/../.visual-qa-home');
if (!$directory) throw new RuntimeException('Create .visual-qa-home first.');
if (!is_dir($directory.'/sessions')) mkdir($directory.'/sessions');
$database = $directory.'/public-upgrade.sqlite';
if (!file_exists($database)) touch($database);
config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => $database,
    'cache.default' => 'array', 'session.driver' => 'file', 'session.files' => $directory.'/sessions',
    'app.url' => 'http://127.0.0.1:8018', 'webpush.vapid' => ['subject' => null, 'public_key' => null, 'private_key' => null]]);
Illuminate\Support\Facades\DB::purge('sqlite');
$app->make(Illuminate\Foundation\Vite::class)->useHotFile($directory.'/no-hot-file');
return $app;
