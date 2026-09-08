<?php
$app = require __DIR__.'/home-qa-bootstrap.php';
if (($argv[1] ?? '') === 'setup') {
    Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
    Illuminate\Support\Facades\Artisan::call('db:seed', ['--force' => true]);
    App\Models\User::updateOrCreate(['email' => 'qa@example.test'], ['name' => 'QA Manager', 'role' => 'admin', 'active' => true, 'password' => 'Local-QA-Only-2026']);
}
echo json_encode(['orders' => App\Models\Order::with('items')->get()->toArray(), 'table' => App\Models\CoffeeTable::first()->only(['id', 'public_token']), 'images' => App\Models\BeanMomentImage::all()->toArray()], JSON_PRETTY_PRINT);
