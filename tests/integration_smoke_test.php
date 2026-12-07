<?php

declare(strict_types=1);

require_once __DIR__ . '/../Control/ControlUsuario.php';
require_once __DIR__ . '/../Control/ControlFavoritos.php';
require_once __DIR__ . '/../Model/SessionManager.php';

function assertTrue(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
    echo "PASS: {$message}\n";
}

$pdo = Conexao::getInstance();
$sql = file_get_contents(__DIR__ . '/../database/001_users_favorites.sql');
if (!is_string($sql)) {
    fwrite(STDERR, "FAIL: Não foi possível ler o schema SQL.\n");
    exit(1);
}

foreach (array_filter(array_map('trim', preg_split('/;\s*(?:\r?\n|$)/', $sql))) as $statement) {
    $pdo->exec($statement);
}

$pdo->exec('SET FOREIGN_KEY_CHECKS=0');
$pdo->exec('TRUNCATE TABLE favoritos');
$pdo->exec('TRUNCATE TABLE usuario');
$pdo->exec('SET FOREIGN_KEY_CHECKS=1');

$users = new ControlUsuario();
$email = 'ci.gamehub@example.com';
$password = 'SenhaSegura123!';

try {
    $users->cadastrarUsuario('CI', 'email-invalido', '123');
    fwrite(STDERR, "FAIL: Cadastro inválido foi aceito.\n");
    exit(1);
} catch (InvalidArgumentException $exception) {
    echo "PASS: Cadastro rejeita dados inválidos.\n";
}

$userId = $users->cadastrarUsuario('CI GameHub', $email, $password);
assertTrue($userId > 0, 'Cadastro cria uma conta com ID válido');

try {
    $users->cadastrarUsuario('Outro usuário', $email, $password);
    fwrite(STDERR, "FAIL: E-mail duplicado foi aceito.\n");
    exit(1);
} catch (DomainException $exception) {
    echo "PASS: Cadastro rejeita e-mail duplicado.\n";
}

$wrongLogin = $users->autenticarUsuario($email, 'SenhaErrada123!');
assertTrue($wrongLogin === null, 'Login rejeita senha incorreta');

$login = $users->autenticarUsuario($email, $password);
assertTrue(is_array($login) && (int) $login['id'] === $userId, 'Login aceita credenciais válidas');

SessionManager::login($login);
assertTrue(SessionManager::isAuthenticated(), 'Sessão é criada após login');
$csrf = SessionManager::csrfToken();
assertTrue(is_string($csrf) && strlen($csrf) === 64, 'Sessão gera token CSRF válido');
assertTrue(SessionManager::hasValidCsrfToken($csrf), 'CSRF aceita o token da sessão');
assertTrue(!SessionManager::hasValidCsrfToken('token-invalido'), 'CSRF rejeita token inválido');

$favorites = new ControlFavoritos();
$game = [
    'rawg_id' => 3498,
    'name' => 'Grand Theft Auto V',
    'slug' => 'grand-theft-auto-v',
    'released' => '2013-09-17',
    'background_image' => 'https://example.com/gta-v.jpg',
    'rating' => 4.47,
    'metacritic' => 96,
    'developers' => ['Rockstar North'],
    'publishers' => ['Rockstar Games'],
    'genres' => ['Action'],
    'platforms' => ['PC', 'PlayStation'],
];

$favorites->adicionar($userId, $game);
$ids = $favorites->listarIds($userId);
assertTrue(in_array(3498, $ids, true), 'Favorito é adicionado ao usuário');

$list = $favorites->listar($userId, 1, 50);
assertTrue($list['total'] === 1 && $list['data'][0]['name'] === 'Grand Theft Auto V',
    'Listagem retorna o favorito persistido');

assertTrue($favorites->remover($userId, 3498), 'Favorito é removido com sucesso');
assertTrue($favorites->listarIds($userId) === [], 'Listagem fica vazia após remoção');

SessionManager::logout();
assertTrue(!SessionManager::isAuthenticated(), 'Logout encerra a sessão autenticada');

echo "Resultado: login, cadastro e favoritos validados com sucesso.\n";
