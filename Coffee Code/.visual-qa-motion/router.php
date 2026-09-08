<?php
$public = realpath(__DIR__.'/../public');
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
$candidate = $public.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, ltrim($path, '/'));
$file = realpath($candidate);
if ($path !== '/' && $file && is_file($file)) {
    $type = mime_content_type($file) ?: 'application/octet-stream';
    if (str_ends_with($file, '.css')) $type = 'text/css';
    if (str_ends_with($file, '.js')) $type = 'application/javascript';
    header('Content-Type: '.$type);
    readfile($file);
    exit;
}
require $public.'/index.php';
