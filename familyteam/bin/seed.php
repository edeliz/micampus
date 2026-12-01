<?php
declare(strict_types=1);

// Uso: php bin/seed.php   (carga los eventos iniciales solo si la tabla está vacía)
require __DIR__ . '/../vendor/autoload.php';
App\Env::load(__DIR__ . '/../.env');

use App\Db;
use App\Events;

if ((int) Db::pdo()->query('SELECT COUNT(*) FROM events')->fetchColumn() > 0) {
    echo "Ya hay eventos; no se cargó nada.\n";
    exit(0);
}
$all = ['yo', 'esposa', 'hijo', 'hija'];
$seed = [
    ['Navidad', 'holiday', $all, '2026-12-25', '2026-12-25', 'Descanso obligatorio'],
    ['Año Nuevo', 'holiday', $all, '2027-01-01', '2027-01-01', 'Descanso obligatorio'],
    ['Día de la Constitución', 'holiday', $all, '2027-02-01', '2027-02-01', 'Primer lunes de febrero'],
    ['Natalicio de Benito Juárez', 'holiday', $all, '2027-03-15', '2027-03-15', 'Tercer lunes de marzo'],
    ['Jueves y Viernes Santo', 'holiday', $all, '2027-03-25', '2027-03-26', 'Semana Santa. No es descanso obligatorio por ley, pero casi siempre se descansa.'],
    ['Día del Trabajo', 'holiday', $all, '2027-05-01', '2027-05-01', 'Descanso obligatorio'],
    ['Día de la Independencia', 'holiday', $all, '2027-09-16', '2027-09-16', 'Descanso obligatorio'],
    ['Día de la Revolución', 'holiday', $all, '2027-11-15', '2027-11-15', 'Tercer lunes de noviembre'],
    ['Navidad', 'holiday', $all, '2027-12-25', '2027-12-25', 'Descanso obligatorio'],
    ['Nochebuena', 'holiday', $all, '2026-12-24', '2026-12-24', 'Día de asueto familiar'],
    ['Fin de año', 'holiday', $all, '2026-12-31', '2026-12-31', 'Día de asueto familiar'],
    ['Día de Reyes', 'special', $all, '2027-01-06', '2027-01-06', ''],
    ['Descanso', 'vacation', ['esposa'], '2026-12-08', '2026-12-08', ''],
    ['Descanso', 'vacation', ['esposa'], '2026-12-23', '2026-12-24', ''],
    ['Evento navideño de inglés', 'special', ['hija'], '2026-12-08', '2026-12-08', '', '09:00'],
];
foreach ($seed as $s) {
    [$row, $err] = Events::validate([
        'title' => $s[0], 'type' => $s[1], 'people' => $s[2], 'start' => $s[3], 'end' => $s[4], 'note' => $s[5], 'time' => $s[6] ?? null,
    ]);
    if ($err) { fwrite(STDERR, "Seed inválido ({$s[0]}): $err\n"); exit(1); }
    Events::insert($row, 0);
}
echo count($seed) . " eventos cargados.\n";
