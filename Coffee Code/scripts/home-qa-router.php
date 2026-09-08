<?php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path !== '/' && is_file(__DIR__.'/../public'.$path)) return false;
$app = require __DIR__.'/home-qa-bootstrap.php';
$app->handleRequest(Illuminate\Http\Request::capture());
