<?php
session_start();
require_once __DIR__ . '/../Model/CatalogoJogos.php';

$basePath = str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/View/favoritos.php')));
$basePath = rtrim($basePath, '/');
if ($basePath === '/') {
    $basePath = '';
}
$viewPath = $basePath . '/View';
$userId = $_SESSION['user_id'] ?? $_SESSION['user']['id'] ?? null;
$isLoggedIn = (is_int($userId) || is_string($userId) && ctype_digit($userId))
    && (int) $userId > 0;
$jogosPorId = [];
foreach (gamehub_catalogo() as $jogo) {
    if (isset($jogo['id']) && !array_key_exists((string) $jogo['id'], $jogosPorId)) {
        $jogosPorId[(string) $jogo['id']] = $jogo;
    }
}
$jogos = array_values($jogosPorId);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#111522">
    <link rel="stylesheet" type="text/css" href="<?= htmlspecialchars($basePath . '/Styles/index.css', ENT_QUOTES, 'UTF-8') ?>">
    <title>Favoritos — GameHub</title>
</head>
<body>
    <header class="site-header">
        <div class="header-inner">
            <a class="brand" href="<?= htmlspecialchars($basePath . '/index.php', ENT_QUOTES, 'UTF-8') ?>" aria-label="GameHub - início">
                <span class="brand-mark" aria-hidden="true">🎮</span>
                <span>GameHub</span>
            </a>
            <nav class="primary-nav" aria-label="Navegação principal">
                <a class="nav-link" href="<?= htmlspecialchars($basePath . '/index.php', ENT_QUOTES, 'UTF-8') ?>">Início</a>
                <a class="nav-link" href="<?= htmlspecialchars($viewPath . '/catalogo.php', ENT_QUOTES, 'UTF-8') ?>">Catálogo</a>
                <a class="nav-link active" href="<?= htmlspecialchars($viewPath . '/favoritos.php', ENT_QUOTES, 'UTF-8') ?>" aria-current="page">Favoritos</a>
                <a class="nav-link" href="<?= htmlspecialchars($viewPath . '/suporte.php', ENT_QUOTES, 'UTF-8') ?>">Suporte</a>
            </nav>
            <a class="login-link" href="<?= htmlspecialchars($viewPath . ($isLoggedIn ? '/favoritos.php' : '/login.php'), ENT_QUOTES, 'UTF-8') ?>">
                <span aria-hidden="true"><?= $isLoggedIn ? '★' : '↪' ?></span>
                <?= $isLoggedIn ? 'Minha conta' : 'Entrar' ?>
            </a>
        </div>
    </header>

    <main class="content favorites-content">
        <section class="game-section" aria-labelledby="favorites-title">
            <div class="section-heading">
                <div>
                    <h2 id="favorites-title"><span aria-hidden="true">★ </span>Meus favoritos</h2>
                    <p><span id="favorite-count">0</span> jogos salvos neste navegador.</p>
                </div>
            </div>
            <label class="favorites-search-label" for="favorite-search">Buscar entre os favoritos</label>
            <input id="favorite-search" class="favorites-search" type="search" placeholder="Digite o nome do jogo" autocomplete="off">
            <p id="interaction-status" class="interaction-status" role="status" hidden></p>
            <p id="favorite-empty" class="section-status" hidden>Você ainda não adicionou jogos aos favoritos.</p>
            <p id="favorite-no-matches" class="section-status" hidden>Nenhum favorito corresponde à busca.</p>
            <div class="game-grid" id="favorite-games" aria-live="polite">
                <?php foreach ($jogos as $gameCard): ?>
                    <?php
                    $favoritesOnly = true;
                    $gameCardCatalogUrl = $viewPath . '/catalogo.php';
                    require __DIR__ . '/partials/game-card.php';
                    ?>
                <?php endforeach; ?>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="footer-inner">
            <div>
                <a class="brand footer-brand" href="<?= htmlspecialchars($basePath . '/index.php', ENT_QUOTES, 'UTF-8') ?>">
                    <span class="brand-mark" aria-hidden="true">🎮</span>
                    <span>GameHub</span>
                </a>
                <p class="footer-note">Descubra, compare e escolha seu próximo jogo.</p>
            </div>
            <nav class="footer-links" aria-label="Links institucionais">
                <span>© <?= date('Y') ?> GameHub</span>
                <a href="<?= htmlspecialchars($viewPath . '/catalogo.php', ENT_QUOTES, 'UTF-8') ?>">Catálogo</a>
                <a class="footer-support" href="<?= htmlspecialchars($viewPath . '/suporte.php', ENT_QUOTES, 'UTF-8') ?>">Precisa de ajuda? Fale com o suporte</a>
            </nav>
        </div>
    </footer>
    <script src="<?= htmlspecialchars($basePath . '/Scripts/game-interactions.js', ENT_QUOTES, 'UTF-8') ?>" defer></script>
</body>
</html>