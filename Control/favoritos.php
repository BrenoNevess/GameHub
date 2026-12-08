<?php
require_once __DIR__ . '/../Model/SessionManager.php';
require_once __DIR__ . '/ControlFavoritos.php';

SessionManager::start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respond($data, $status = 200) {
    http_response_code($status);
    if ($status !== 204) {
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
    exit;
}

if (!SessionManager::isAuthenticated()) {
    respond(['error' => 'Entre na sua conta para acessar os favoritos.'], 401);
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (in_array($method, ['POST', 'DELETE'], true)
    && !SessionManager::hasValidCsrfToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    respond(['error' => 'A solicitação expirou. Atualize a página e tente novamente.'], 403);
}

try {
    $controller = new ControlFavoritos();
    $userId = (int) $_SESSION['user_id'];

    if ($method === 'GET') {
        if (($_GET['ids'] ?? null) === '1') {
            respond(['data' => $controller->listarIds($userId)]);
        }
        $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
        $limit = filter_var($_GET['limit'] ?? 50, FILTER_VALIDATE_INT);
        if ($page === false || $page < 1 || $page > 100000
            || $limit === false || $limit < 1 || $limit > 50) {
            respond(['error' => 'A paginação informada é inválida.'], 422);
        }
        $result = $controller->listar($userId, $page, $limit);
        respond([
            'data' => $result['data'],
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'count' => $result['total'],
                'has_more' => $page * $limit < $result['total'],
            ],
        ]);
    }

    if ($method === 'POST') {
        $input = json_decode(file_get_contents('php://input') ?: '', true);
        if (!is_array($input) || !isset($input['game']) || !is_array($input['game'])) {
            respond(['error' => 'Envie os dados válidos do jogo.'], 400);
        }
        $controller->adicionar($userId, $input['game']);
        respond(['message' => 'Jogo adicionado aos favoritos.'], 201);
    }

    if ($method === 'DELETE') {
        $gameId = filter_var($_GET['rawg_id'] ?? null, FILTER_VALIDATE_INT);
        if ($gameId === false || $gameId < 1) {
            respond(['error' => 'Informe um ID de jogo válido.'], 422);
        }
        if (!$controller->remover($userId, $gameId)) {
            respond(['error' => 'Jogo não encontrado nos seus favoritos.'], 404);
        }
        respond(null, 204);
    }

    header('Allow: GET, POST, DELETE');
    respond(['error' => 'Método não permitido.'], 405);
} catch (InvalidArgumentException $e) {
    respond(['error' => $e->getMessage()], 422);
} catch (PDOException $e) {
    error_log('Favorites database error: ' . $e->getMessage());
    respond(['error' => 'Não foi possível acessar os favoritos.'], 500);
}
