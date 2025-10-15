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

$app->post('/optimize', function (Request $request, Response $response) {
    $body = (array) json_decode((string) $request->getBody(), true);
    $suggestion = [
        'bid_strategy' => 'cpm',
        'bid_cents' => 120,
        'notes' => 'Heuristic baseline suggestion',
    ];
    return json($response, $suggestion);
});

$app->run();
