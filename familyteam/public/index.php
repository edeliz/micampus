<?php
declare(strict_types=1);

use App\CorsMiddleware;
use App\Env;
use App\Json;
use App\Routes;
use Slim\Factory\AppFactory;

require __DIR__ . '/../vendor/autoload.php';
Env::load(__DIR__ . '/../.env');

$app = AppFactory::create();

// Ruta base: BASE_PATH del .env, o autodetectada (sirve en raíz, subdominio o subcarpeta)
$base = Env::get('BASE_PATH');
if ($base === null) {
    $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    $base = preg_replace('#/public$#', '', $base);
}
if ($base !== '' && $base !== '/') {
    $app->setBasePath('/' . trim($base, '/'));
}

$app->addRoutingMiddleware();
$app->add(new CorsMiddleware());

$debug = Env::get('APP_DEBUG', '0') === '1';
$errors = $app->addErrorMiddleware($debug, true, true);
$errors->setDefaultErrorHandler(function ($request, Throwable $e) use ($app, $debug) {
    $status = $e instanceof \Slim\Exception\HttpException ? $e->getCode() : 500;
    $msg = $status === 404 ? 'No encontrado.' : ($status === 405 ? 'Método no permitido.' : 'Error del servidor.');
    if ($status >= 500) {
        error_log((string) $e);
    }
    return Json::error($app->getResponseFactory()->createResponse(), $debug ? $e->getMessage() : $msg, $status ?: 500);
});

Routes::register($app);
$app->run();
