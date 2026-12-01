<?php

$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
$file = realpath(__DIR__.$path);
$publicDirectory = realpath(__DIR__);

if ($path !== '/' && $file !== false && $publicDirectory !== false
    && is_file($file) && str_starts_with($file, $publicDirectory.DIRECTORY_SEPARATOR)) {
    return false;
}

require __DIR__.'/index.php';
