<?php
declare(strict_types=1);

namespace App;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as Handler;
use Slim\Psr7\Response as SlimResponse;

final class AuthMiddleware implements MiddlewareInterface
{
    public function process(Request $request, Handler $handler): Response
    {
        $user = Auth::userFromRequest($request);
        if ($user === null) {
            return Json::error(new SlimResponse(), 'No has iniciado sesión.', 401);
        }
        return $handler->handle($request->withAttribute('user', $user));
    }
}
