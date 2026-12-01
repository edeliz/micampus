<?php
declare(strict_types=1);

// Uso: php bin/migrate.php   (crea las tablas si no existen)
require __DIR__ . '/../vendor/autoload.php';
App\Env::load(__DIR__ . '/../.env');

$sql = file_get_contents(__DIR__ . '/../database/schema.sql');
$pdo = App\Db::pdo();
foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
    $pdo->exec($stmt);
}
echo "Tablas listas.\n";
