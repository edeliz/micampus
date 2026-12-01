<?php
// Router para el servidor de desarrollo: php -S 127.0.0.1:8080 -t public bin/router.php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
if ($path === '/') {
    header('Content-Type: text/html; charset=utf-8');
    readfile(__DIR__ . '/../public/index.html');
    return true;
}
if (is_file(__DIR__ . '/../public' . $path)) {
    return false; // sirve el archivo estático
}
require __DIR__ . '/../public/index.php';
