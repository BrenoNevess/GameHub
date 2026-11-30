<?php
require_once __DIR__ . '/src/ApiException.php';
require_once __DIR__ . '/src/JsonResponse.php';
require_once __DIR__ . '/src/Request.php';
require_once __DIR__ . '/src/RawgClient.php';
require_once __DIR__ . '/src/ItadClient.php';
require_once __DIR__ . '/src/SteamClient.php';
require_once __DIR__ . '/src/GameController.php';

function apiDispatch() {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if (isset($_GET['route'])) {
        $path = (string) $_GET['route'];
    } else {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/api', PHP_URL_PATH);
        $path = preg_replace('#^.*?/api(?:/|$)#', '', (string) $path);
    }
    $path = preg_replace('#^index\.php/?#', '', $path);
    $path = trim($path, '/');
    $segments = $path === '' ? [] : explode('/', $path);

    if ($method === 'OPTIONS') {
        JsonResponse::send(null, 204);
    }

    if ($segments === ['games'] && $method === 'GET') {
        (new GameController(new RawgClient(getenv('RAWG_API_KEY') ?: '')))
            ->search($_GET);
    }
    if ($segments === ['games', 'prices'] && $method === 'POST') {
        (new GameController(
            null,
            new ItadClient(getenv('ITAD_API_KEY') ?: ''),
            new SteamClient()
        ))
            ->prices(Request::json());
    }
    if (count($segments) === 2 && $segments[0] === 'games' && ctype_digit($segments[1])
        && $method === 'GET') {
        $gameId = (int) $segments[1];
        (new GameController(new RawgClient(getenv('RAWG_API_KEY') ?: '')))
            ->show($gameId);
    }

    throw new ApiException('Endpoint não encontrado.', 404);
}
