<?php
declare(strict_types=1);

namespace App;

use Psr\Http\Message\ServerRequestInterface as Request;

final class Auth
{
    public const LEVEL = ['viewer' => 1, 'editor' => 2, 'admin' => 3];
    private const MAX_FAILS = 8;       // intentos fallidos
    private const WINDOW_MIN = 15;     // en esta ventana de minutos

    public static function can(array $user, string $role): bool
    {
        return (self::LEVEL[$user['role']] ?? 0) >= self::LEVEL[$role];
    }

    public static function publicUser(array $u): array
    {
        return [
            'id' => (int) $u['id'],
            'name' => $u['name'],
            'email' => $u['email'],
            'role' => $u['role'],
            'person' => $u['person'],
        ];
    }

    public static function throttled(string $email, string $ip): bool
    {
        $st = Db::pdo()->prepare(
            'SELECT COUNT(*) FROM login_attempts
             WHERE (email = ? OR ip = ?) AND created_at > (UTC_TIMESTAMP() - INTERVAL ' . self::WINDOW_MIN . ' MINUTE)'
        );
        $st->execute([$email, $ip]);
        return (int) $st->fetchColumn() >= self::MAX_FAILS;
    }

    public static function attempt(string $email, string $password, string $ip): ?array
    {
        $pdo = Db::pdo();
        $st = $pdo->prepare('SELECT * FROM users WHERE email = ?');
        $st->execute([$email]);
        $user = $st->fetch() ?: null;
        // Compara siempre contra un hash para no revelar si el correo existe
        $hash = $user['password_hash'] ?? '$2y$10$usesomesillystringforsaltuHcYMdZmq3xE1Fg1iyU5eFOo8L1Gu';
        $ok = password_verify($password, $hash) && $user !== null;
        if (!$ok) {
            $pdo->prepare('INSERT INTO login_attempts (email, ip, created_at) VALUES (?, ?, UTC_TIMESTAMP())')->execute([$email, $ip]);
            return null;
        }
        $pdo->prepare('DELETE FROM login_attempts WHERE email = ?')->execute([$email]);
        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
        }
        return $user;
    }

    public static function issueToken(int $userId): string
    {
        $token = bin2hex(random_bytes(32));
        $days = max(1, (int) Env::get('TOKEN_DAYS', '90'));
        Db::pdo()->prepare(
            'INSERT INTO tokens (user_id, token_hash, created_at, expires_at)
             VALUES (?, ?, UTC_TIMESTAMP(), UTC_TIMESTAMP() + INTERVAL ' . $days . ' DAY)'
        )->execute([$userId, hash('sha256', $token)]);
        // limpieza oportunista
        Db::pdo()->exec('DELETE FROM tokens WHERE expires_at < UTC_TIMESTAMP()');
        Db::pdo()->exec('DELETE FROM login_attempts WHERE created_at < (UTC_TIMESTAMP() - INTERVAL 1 DAY)');
        return $token;
    }

    public static function tokenFrom(Request $req): ?string
    {
        $h = $req->getHeaderLine('Authorization');
        if ($h === '' && isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
            $h = (string) $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
        }
        if (preg_match('/^Bearer\s+([A-Fa-f0-9]{64})$/', $h, $m)) {
            return strtolower($m[1]);
        }
        $x = $req->getHeaderLine('X-Auth-Token');
        return preg_match('/^[A-Fa-f0-9]{64}$/', $x) ? strtolower($x) : null;
    }

    public static function userFromRequest(Request $req): ?array
    {
        $token = self::tokenFrom($req);
        if ($token === null) {
            return null;
        }
        $st = Db::pdo()->prepare(
            'SELECT u.* FROM tokens t JOIN users u ON u.id = t.user_id
             WHERE t.token_hash = ? AND t.expires_at > UTC_TIMESTAMP()'
        );
        $st->execute([hash('sha256', $token)]);
        $user = $st->fetch() ?: null;
        if ($user) {
            Db::pdo()->prepare('UPDATE tokens SET last_used = UTC_TIMESTAMP() WHERE token_hash = ?')->execute([hash('sha256', $token)]);
        }
        return $user;
    }

    public static function revokeToken(Request $req): void
    {
        $token = self::tokenFrom($req);
        if ($token !== null) {
            Db::pdo()->prepare('DELETE FROM tokens WHERE token_hash = ?')->execute([hash('sha256', $token)]);
        }
    }
}
