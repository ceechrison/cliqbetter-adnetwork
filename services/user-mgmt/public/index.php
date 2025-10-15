<?php
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Message\ResponseInterface as Response;
use Slim\Factory\AppFactory;
use DI\Container;

require __DIR__ . '/../vendor/autoload.php';

$container = new Container();
AppFactory::setContainer($container);
$app = AppFactory::create();

// Middleware: Error handling
$app->addErrorMiddleware(true, true, true);

// Middleware: CORS
$app->add(function (Request $request, Response $response, $next) {
    $response = $next($request, $response);
    return $response
        ->withHeader('Access-Control-Allow-Origin', '*')
        ->withHeader('Access-Control-Allow-Headers', 'X-Requested-With, Content-Type, Accept, Origin, Authorization, X-Tenant')
        ->withHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS');
});

// Simple container deps
$container->set('db', function () {
    $host = getenv('DB_HOST') ?: 'mysql';
    $db = getenv('DB_NAME') ?: 'cliqbetter';
    $user = getenv('DB_USER') ?: 'cliquser';
    $pass = getenv('DB_PASSWORD') ?: 'cliqpassword';
    $dsn = "mysql:host={$host};dbname={$db};charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    return $pdo;
});

$container->set('jwt_secret', fn() => getenv('JWT_SECRET') ?: 'supersecret');

function json(Response $response, $data, int $status = 200): Response {
    $payload = json_encode($data, JSON_UNESCAPED_SLASHES);
    $response->getBody()->write($payload);
    return $response->withHeader('Content-Type', 'application/json')->withStatus($status);
}

// Health
$app->get('/health', function (Request $request, Response $response) {
    return json($response, ['status' => 'ok']);
});

// Install: create initial tenant and admin
$app->post('/install', function (Request $request, Response $response) {
    $pdo = $this->get('db');
    $body = (array) json_decode((string) $request->getBody(), true);
    $tenantName = $body['tenantName'] ?? 'Default Tenant';
    $tenantSlug = $body['tenantSlug'] ?? 'default';
    $adminEmail = $body['adminEmail'] ?? null;
    $adminPassword = $body['adminPassword'] ?? null;
    if (!$adminEmail || !$adminPassword) {
        return json($response, ['error' => 'adminEmail and adminPassword required'], 400);
    }
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('INSERT INTO tenants (name, slug) VALUES (?, ?)');
        $stmt->execute([$tenantName, $tenantSlug]);
        $tenantId = (int) $pdo->lastInsertId();
        $hash = password_hash($adminPassword, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare('INSERT INTO users (tenant_id, email, password_hash, name, role) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$tenantId, $adminEmail, $hash, 'Admin', 'owner']);
        $pdo->commit();
        return json($response, ['tenantId' => $tenantId, 'adminEmail' => $adminEmail]);
    } catch (Throwable $e) {
        $pdo->rollBack();
        return json($response, ['error' => 'Install failed', 'message' => $e->getMessage()], 500);
    }
});

// Tenant resolver middleware
$tenantMiddleware = function (Request $request, $handler) {
    $tenantSlug = $request->getHeaderLine('X-Tenant');
    if (!$tenantSlug) {
        return $handler->handle($request);
    }
    $pdo = $this->get('db');
    $stmt = $pdo->prepare('SELECT id FROM tenants WHERE slug = ? AND status = "active"');
    $stmt->execute([$tenantSlug]);
    $tenant = $stmt->fetch();
    if (!$tenant) {
        $response = new Slim\Psr7\Response();
        $response->getBody()->write(json_encode(['error' => 'Unknown tenant']));
        return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
    }
    return $handler->handle($request->withAttribute('tenant_id', (int)$tenant['id']));
};

// Auth: login
$app->post('/auth/login', function (Request $request, Response $response) {
    $pdo = $this->get('db');
    $secret = $this->get('jwt_secret');
    $body = (array) json_decode((string) $request->getBody(), true);
    $email = $body['email'] ?? '';
    $password = $body['password'] ?? '';
    $tenantSlug = $body['tenant'] ?? '';
    $stmt = $pdo->prepare('SELECT t.id AS tenant_id, u.id AS user_id, u.password_hash, u.name, u.role FROM users u JOIN tenants t ON u.tenant_id = t.id WHERE t.slug = ? AND u.email = ? AND u.status = "active" AND t.status = "active"');
    $stmt->execute([$tenantSlug, $email]);
    $user = $stmt->fetch();
    if (!$user || !password_verify($password, $user['password_hash'])) {
        return json($response, ['error' => 'Invalid credentials'], 401);
    }
    $now = time();
    $payload = [
        'sub' => (int)$user['user_id'],
        'tenant' => (int)$user['tenant_id'],
        'role' => $user['role'],
        'iat' => $now,
        'exp' => $now + 3600,
    ];
    $jwt = Firebase\JWT\JWT::encode($payload, $secret, 'HS256');
    return json($response, ['token' => $jwt, 'user' => ['id' => (int)$user['user_id'], 'name' => $user['name'], 'role' => $user['role']]]);
});

// Auth middleware
$auth = function (Request $request, $handler) {
    $secret = $this->get('jwt_secret');
    $authHeader = $request->getHeaderLine('Authorization');
    if (!str_starts_with($authHeader, 'Bearer ')) {
        $response = new Slim\Psr7\Response();
        $response->getBody()->write(json_encode(['error' => 'Unauthorized']));
        return $response->withStatus(401)->withHeader('Content-Type', 'application/json');
    }
    $token = substr($authHeader, 7);
    try {
        $decoded = Firebase\JWT\JWT::decode($token, new Firebase\JWT\Key($secret, 'HS256'));
    } catch (Throwable $e) {
        $response = new Slim\Psr7\Response();
        $response->getBody()->write(json_encode(['error' => 'Invalid token']));
        return $response->withStatus(401)->withHeader('Content-Type', 'application/json');
    }
    return $handler->handle($request->withAttribute('auth', $decoded));
};

// Users CRUD (basic)
$app->group('/users', function($group) use ($tenantMiddleware, $auth) {
    $group->get('', function(Request $request, Response $response) {
        $pdo = $this->get('db');
        $auth = $request->getAttribute('auth');
        $tenantId = (int) $auth->tenant;
        $stmt = $pdo->prepare('SELECT id, email, name, role, status, created_at FROM users WHERE tenant_id = ?');
        $stmt->execute([$tenantId]);
        return json($response, ['items' => $stmt->fetchAll()]);
    });

    $group->post('', function(Request $request, Response $response) {
        $pdo = $this->get('db');
        $auth = $request->getAttribute('auth');
        $tenantId = (int) $auth->tenant;
        $body = (array) json_decode((string) $request->getBody(), true);
        $email = $body['email'] ?? '';
        $name = $body['name'] ?? '';
        $role = $body['role'] ?? 'member';
        $password = $body['password'] ?? bin2hex(random_bytes(6));
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare('INSERT INTO users (tenant_id, email, password_hash, name, role) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$tenantId, $email, $hash, $name, $role]);
        return json($response, ['id' => (int)$pdo->lastInsertId()]);
    });
})->add($auth);

$app->run();
