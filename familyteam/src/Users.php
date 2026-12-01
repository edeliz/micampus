<?php
declare(strict_types=1);

namespace App;

final class Users
{
    public static function validateNew(array $b): array
    {
        $email = strtolower(trim((string) ($b['email'] ?? '')));
        $name = trim((string) ($b['name'] ?? ''));
        $pass = (string) ($b['password'] ?? '');
        $role = (string) ($b['role'] ?? 'viewer');
        $person = $b['person'] ?? null;
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return [null, 'Correo inválido.'];
        }
        if ($name === '') {
            return [null, 'Falta el nombre.'];
        }
        if (mb_strlen($pass) < 8) {
            return [null, 'La contraseña debe tener al menos 8 caracteres.'];
        }
        if (!isset(Auth::LEVEL[$role])) {
            return [null, 'Rol inválido (admin, editor o viewer).'];
        }
        if ($person !== null && $person !== '' && !in_array($person, Events::PEOPLE, true)) {
            return [null, 'Persona inválida.'];
        }
        return [[
            'email' => $email,
            'name' => mb_substr($name, 0, 80),
            'password_hash' => password_hash($pass, PASSWORD_DEFAULT),
            'role' => $role,
            'person' => ($person === '' ? null : $person),
        ], null];
    }

    public static function create(array $d): int
    {
        Db::pdo()->prepare('INSERT INTO users (email, name, password_hash, role, person) VALUES (?, ?, ?, ?, ?)')
            ->execute([$d['email'], $d['name'], $d['password_hash'], $d['role'], $d['person']]);
        return (int) Db::pdo()->lastInsertId();
    }

    /** Devuelve un mensaje de error o null si todo salió bien. */
    public static function updateByAdmin(int $id, array $b): ?string
    {
        $set = [];
        $args = [];
        if (isset($b['name']) && trim((string) $b['name']) !== '') {
            $set[] = 'name = ?';
            $args[] = mb_substr(trim((string) $b['name']), 0, 80);
        }
        if (isset($b['role'])) {
            if (!isset(Auth::LEVEL[$b['role']])) {
                return 'Rol inválido.';
            }
            $set[] = 'role = ?';
            $args[] = $b['role'];
        }
        if (array_key_exists('person', $b)) {
            if ($b['person'] !== null && $b['person'] !== '' && !in_array($b['person'], Events::PEOPLE, true)) {
                return 'Persona inválida.';
            }
            $set[] = 'person = ?';
            $args[] = ($b['person'] === '' ? null : $b['person']);
        }
        if (isset($b['password'])) {
            if (mb_strlen((string) $b['password']) < 8) {
                return 'La contraseña debe tener al menos 8 caracteres.';
            }
            $set[] = 'password_hash = ?';
            $args[] = password_hash((string) $b['password'], PASSWORD_DEFAULT);
        }
        if (!$set) {
            return 'No hay nada que actualizar.';
        }
        $args[] = $id;
        Db::pdo()->prepare('UPDATE users SET ' . implode(', ', $set) . ' WHERE id = ?')->execute($args);
        return null;
    }
}
