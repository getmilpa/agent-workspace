<?php

/**
 * This file is part of milpa/agent-workspace — the agent's workspace inside a Milpa app.
 *
 * (c) Rodrigo Vicente - TeamX Agency — https://teamx.agency <hola@teamx.agency>
 *
 * @license Apache-2.0
 *
 * @link    https://github.com/getmilpa/agent-workspace
 */

declare(strict_types=1);

use Milpa\Admin\AdminPlugin;
use Milpa\AgentWorkspace\Admin\PanelSession;
use Milpa\AgentWorkspace\AgentWorkspacePlugin;
use Milpa\AppRuntime\Web\LivePageProvider;
use Milpa\AppRuntime\Web\LivePlugin;
use Milpa\Container\DIContainer;
use Milpa\Runtime\Http\RequestHandler;
use Milpa\Runtime\Kernel;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\ServerRequest;
use Psr\Http\Message\ServerRequestInterface;

/*
 * The router `strict-policy.test.mjs` serves with `php -S`: the panel, the workspace inside it and the page its preview
 * frames, behind the header they are measured against. HOUSE_ROOT is where the house keeps its files, HOUSE_CSP the
 * policy, HOUSE_ALPINE another Alpine build. `X-From` is the address a request says it comes from.
 */
require \dirname(__DIR__, 2) . '/vendor/autoload.php';

$path = (string) parse_url((string) $_SERVER['REQUEST_URI'], \PHP_URL_PATH);
$alpine = (string) getenv('HOUSE_ALPINE');
if (str_ends_with($path, '/alpine.min.js') && $alpine !== '') {
    header('Content-Type: application/javascript; charset=utf-8');
    readfile($alpine);

    return;
}

if ($path === '/favicon.ico') { // the refusal has no icon to declare, and a browser asks anyway
    http_response_code(204);

    return;
}

$root = (string) getenv('HOUSE_ROOT');
$session = $root . '/sessions/' . PanelSession::forPrincipal(null) . '.json';
if (!is_file($session)) {
    @mkdir(\dirname($session), 0o775, true);
    file_put_contents($session, json_encode([
        'goal' => 'Harvest the corn', 'state' => 'idle', 'turns' => 1, 'tool_calls' => 2, 'steps' => 3, 'tokens' => 8192,
        'work' => [['title' => 'Water it', 'status' => 'pending', 'origin' => 'planned']],
    ], \JSON_THROW_ON_ERROR));
}

$container = new DIContainer();
$container->registerService(LivePageProvider::class, new class () implements LivePageProvider {
    public function propsFor(string $component, ServerRequestInterface $request): ?array
    {
        return $component === 'progress' ? ['value' => 40, 'label' => 'Harvest'] : null;
    }
});
$kernel = Kernel::boot([
    'root' => $root,
    'plugins' => [LivePlugin::class, AdminPlugin::class, AgentWorkspacePlugin::class],
    'config' => [
        'live' => ['secret' => str_repeat('k', 32)],
        'agent' => ['contextTokens' => 32768, 'model' => 'maize-1'],
        'workspace' => ['sessions' => ['path' => $root . '/sessions'], 'settings' => ['path' => $root . '/settings.json']],
    ],
    'container' => $container,
]);
$container->registerService(Kernel::class, $kernel);

$request = (new ServerRequest(
    (string) $_SERVER['REQUEST_METHOD'],
    (string) $_SERVER['REQUEST_URI'],
    getallheaders(),
    (string) file_get_contents('php://input'),
    '1.1',
    ['REMOTE_ADDR' => $_SERVER['HTTP_X_FROM'] ?? '127.0.0.1'],
))->withCookieParams($_COOKIE)->withQueryParams($_GET);
$response = (new RequestHandler($kernel, new Psr17Factory()))->handle($request);

http_response_code($response->getStatusCode());
foreach ($response->getHeaders() as $name => $values) {
    foreach ($values as $value) {
        header($name . ': ' . $value, false);
    }
}
header('Content-Security-Policy: ' . getenv('HOUSE_CSP'));
echo $response->getBody();
