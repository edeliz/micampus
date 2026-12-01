<?php
declare(strict_types=1);

namespace App;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

final class Routes
{
    public static function register(App $app): void
    {
        // --- Público ---
        $app->post('/api/login', function (Request $req, Response $res) {
            $b = Json::body($req);
            $email = strtolower(trim((string) ($b['email'] ?? '')));
            $pass = (string) ($b['password'] ?? '');
            $ip = (string) ($req->getServerParams()['REMOTE_ADDR'] ?? '');
            if ($email === '' || $pass === '') {
                return Json::error($res, 'Escribe tu correo y tu contraseña.', 422);
            }
            if (Auth::throttled($email, $ip)) {
                return Json::error($res, 'Demasiados intentos. Espera unos minutos e inténtalo de nuevo.', 429);
            }
            $user = Auth::attempt($email, $pass, $ip);
            if (!$user) {
                return Json::error($res, 'Correo o contraseña incorrectos.', 401);
            }
            return Json::out($res, ['token' => Auth::issueToken((int) $user['id']), 'user' => Auth::publicUser($user)]);
        });

        // --- Requiere sesión ---
        $app->group('/api', function (RouteCollectorProxy $g) {
            $g->post('/logout', function (Request $req, Response $res) {
                Auth::revokeToken($req);
                return Json::out($res, ['ok' => true]);
            });

            $g->get('/me', fn(Request $req, Response $res) => Json::out($res, Auth::publicUser($req->getAttribute('user'))));

            // Todo lo que la página necesita en una sola consulta (se usa para actualizar cada ~30 s)
            $g->get('/state', function (Request $req, Response $res) {
                return Json::out($res, [
                    'user' => Auth::publicUser($req->getAttribute('user')),
                    'names' => Events::names(),
                    'events' => Events::all(),
                    'serverTime' => gmdate('c'),
                ]);
            });

            $g->post('/password', function (Request $req, Response $res) {
                $u = $req->getAttribute('user');
                $b = Json::body($req);
                $new = (string) ($b['new'] ?? '');
                if (!password_verify((string) ($b['current'] ?? ''), $u['password_hash'])) {
                    return Json::error($res, 'La contraseña actual no es correcta.', 403);
                }
                if (mb_strlen($new) < 8) {
                    return Json::error($res, 'La nueva contraseña debe tener al menos 8 caracteres.', 422);
                }
                Db::pdo()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $u['id']]);
                return Json::out($res, ['ok' => true]);
            });

            // --- Eventos ---
            $g->post('/events', function (Request $req, Response $res) {
                $u = $req->getAttribute('user');
                if (!Auth::can($u, 'editor')) {
                    return Json::error($res, 'No tienes permiso para agregar eventos.', 403);
                }
                [$row, $err] = Events::validate(Json::body($req));
                if ($err) {
                    return Json::error($res, $err, 422);
                }
                $id = Events::insert($row, (int) $u['id']);
                return Json::out($res, Events::find($id), 201);
            });

            $g->put('/events/{id:[0-9]+}', function (Request $req, Response $res, array $args) {
                if (!Auth::can($req->getAttribute('user'), 'editor')) {
                    return Json::error($res, 'No tienes permiso para editar eventos.', 403);
                }
                $id = (int) $args['id'];
                if (!Events::find($id)) {
                    return Json::error($res, 'Evento no encontrado.', 404);
                }
                [$row, $err] = Events::validate(Json::body($req));
                if ($err) {
                    return Json::error($res, $err, 422);
                }
                Events::update($id, $row);
                return Json::out($res, Events::find($id));
            });

            $g->delete('/events/{id:[0-9]+}', function (Request $req, Response $res, array $args) {
                if (!Auth::can($req->getAttribute('user'), 'editor')) {
                    return Json::error($res, 'No tienes permiso para eliminar eventos.', 403);
                }
                return Events::delete((int) $args['id'])
                    ? Json::out($res, ['ok' => true])
                    : Json::error($res, 'Evento no encontrado.', 404);
            });

            // --- Nombres de la familia ---
            $g->put('/people', function (Request $req, Response $res) {
                if (!Auth::can($req->getAttribute('user'), 'editor')) {
                    return Json::error($res, 'No tienes permiso para cambiar los nombres.', 403);
                }
                return Json::out($res, ['names' => Events::saveNames(Json::body($req))]);
            });

            // --- Usuarios (solo admin) ---
            $g->get('/users', function (Request $req, Response $res) {
                if (!Auth::can($req->getAttribute('user'), 'admin')) {
                    return Json::error($res, 'Solo el administrador puede ver los usuarios.', 403);
                }
                $rows = Db::pdo()->query('SELECT id, name, email, role, person FROM users ORDER BY id')->fetchAll();
                return Json::out($res, array_map(fn($r) => Auth::publicUser($r), $rows));
            });

            $g->post('/users', function (Request $req, Response $res) {
                if (!Auth::can($req->getAttribute('user'), 'admin')) {
                    return Json::error($res, 'Solo el administrador puede crear usuarios.', 403);
                }
                $b = Json::body($req);
                [$data, $err] = Users::validateNew($b);
                if ($err) {
                    return Json::error($res, $err, 422);
                }
                try {
                    $id = Users::create($data);
                } catch (\PDOException $e) {
                    return Json::error($res, 'Ese correo ya está registrado.', 409);
                }
                return Json::out($res, ['id' => $id], 201);
            });

            $g->put('/users/{id:[0-9]+}', function (Request $req, Response $res, array $args) {
                if (!Auth::can($req->getAttribute('user'), 'admin')) {
                    return Json::error($res, 'Solo el administrador puede editar usuarios.', 403);
                }
                $err = Users::updateByAdmin((int) $args['id'], Json::body($req));
                return $err ? Json::error($res, $err, 422) : Json::out($res, ['ok' => true]);
            });

            $g->delete('/users/{id:[0-9]+}', function (Request $req, Response $res, array $args) {
                $me = $req->getAttribute('user');
                if (!Auth::can($me, 'admin')) {
                    return Json::error($res, 'Solo el administrador puede eliminar usuarios.', 403);
                }
                if ((int) $args['id'] === (int) $me['id']) {
                    return Json::error($res, 'No puedes eliminar tu propia cuenta.', 422);
                }
                Db::pdo()->prepare('DELETE FROM users WHERE id = ?')->execute([(int) $args['id']]);
                return Json::out($res, ['ok' => true]);
            });
        })->add(new AuthMiddleware());
    }
}
