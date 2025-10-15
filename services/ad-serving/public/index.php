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

// Ad request endpoint (simplified)
$app->get('/ad', function (Request $request, Response $response) {
    $params = $request->getQueryParams();
    $placement = $params['placement'] ?? '';
    if (!$placement) {
        return json($response, ['error' => 'placement required'], 400);
    }
    $ad = [
        'type' => 'banner',
        'html' => '<div style="width:300px;height:250px;background:#E3F2FD;display:flex;align-items:center;justify-content:center;border:1px solid #90CAF9;border-radius:8px;">Sample Ad</div>',
    ];
    return json($response, ['ad' => $ad]);
});

$app->run();
