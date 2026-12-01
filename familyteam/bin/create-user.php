<?php
declare(strict_types=1);

// Uso: php bin/create-user.php correo@ejemplo.com "Nombre" rol persona
//   rol:     admin | editor | viewer
//   persona: yo | esposa | hijo | hija   (opcional)
// La contraseña se pregunta en pantalla (no queda en el historial).
require __DIR__ . '/../vendor/autoload.php';
App\Env::load(__DIR__ . '/../.env');

if ($argc < 4) {
    fwrite(STDERR, "Uso: php bin/create-user.php correo \"Nombre\" rol [persona] [contraseña]\n");
    exit(1);
}
[$_, $email, $name, $role] = $argv;
$person = $argv[4] ?? null;
$pass = $argv[5] ?? null;
if ($pass === null) {
    $unix = DIRECTORY_SEPARATOR === '/';
    echo 'Contraseña (mínimo 8 caracteres): ';
    if ($unix) { shell_exec('stty -echo'); }
    $pass = trim((string) fgets(STDIN));
    if ($unix) { shell_exec('stty echo'); }
    echo "\n";
}
[$data, $err] = App\Users::validateNew(compact('email', 'name', 'role', 'person') + ['password' => $pass]);
if ($err) {
    fwrite(STDERR, "Error: $err\n");
    exit(1);
}
try {
    $id = App\Users::create($data);
} catch (PDOException $e) {
    fwrite(STDERR, "Error: ese correo ya existe.\n");
    exit(1);
}
echo "Usuario #$id creado ({$data['email']}, rol {$data['role']}).\n";
