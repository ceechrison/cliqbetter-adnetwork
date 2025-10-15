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

// OpenRTB 2.5 minimal
$app->post('/openrtb2', function (Request $request, Response $response) {
    $req = (array) json_decode((string) $request->getBody(), true);
    $bidResponse = [
        'id' => $req['id'] ?? '',
        'seatbid' => [],
        'cur' => 'USD'
    ];
    return json($response, $bidResponse);
});

$app->run();
