<?php
declare(strict_types=1);

namespace App;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as Handler;

/** CORS solo para los orígenes listados en CORS_ORIGINS (app móvil u otro dominio). */
final class CorsMiddleware implements MiddlewareInterface
{
    public function process(Request $request, Handler $handler): Response
    {
        $response = $request->getMethod() === 'OPTIONS'
            ? new \Slim\Psr7\Response(204)
            : $handler->handle($request);

        $origin = $request->getHeaderLine('Origin');
        $allowed = array_filter(array_map('trim', explode(',', (string) Env::get('CORS_ORIGINS', ''))));
        if ($origin !== '' && in_array($origin, $allowed, true)) {
            $response = $response
                ->withHeader('Access-Control-Allow-Origin', $origin)
                ->withHeader('Vary', 'Origin')
                ->withHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS')
                ->withHeader('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-Auth-Token')
                ->withHeader('Access-Control-Max-Age', '86400');
        }
        return $response;
    }
}
