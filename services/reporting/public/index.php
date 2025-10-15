<?php
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Message\ResponseInterface as Response;
use Slim\Factory\AppFactory;
use DI\Container;

require __DIR__ . '/../vendor/autoload.php';

$container = new Container();
AppFactory::setContainer($container);
$app = AppFactory::create();
$app->addErrorMiddleware(true, true, true);

function json(Response $response, $data, int $status = 200): Response {
    $payload = json_encode($data, JSON_UNESCAPED_SLASHES);
    $response->getBody()->write($payload);
    return $response->withHeader('Content-Type', 'application/json')->withStatus($status);
}

$app->get('/health', function (Request $request, Response $response) {
    return json($response, ['status' => 'ok']);
});

$app->get('/summary', function (Request $request, Response $response) {
    $summary = [
        'impressions' => 0,
        'clicks' => 0,
        'conversions' => 0,
        'spend_cents' => 0,
        'revenue_cents' => 0,
    ];
    return json($response, $summary);
});

$app->run();
