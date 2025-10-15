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

// Ingest events
$app->post('/ingest', function (Request $request, Response $response) {
    $body = (array) json_decode((string) $request->getBody(), true);
    $type = $body['type'] ?? '';
    if (!$type) { return json($response, ['error' => 'type required'], 400); }
    return json($response, ['queued' => true]);
});

// Stream analytics via SSE (stub)
$app->get('/stream', function (Request $request, Response $response) {
    $response = $response->withHeader('Content-Type', 'text/event-stream');
    $response->getBody()->write("event: heartbeat\n");
    $response->getBody()->write("data: {\"status\":\"ok\"}\n\n");
    return $response;
});

$app->run();
