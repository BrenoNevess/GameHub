<?php
session_start();

$basePath = str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/View/favoritos.php')));
$basePath = rtrim($basePath, '/');
if ($basePath === '/') {
    $basePath = '';
}
$viewPath = $basePath . '/View';
$gamesEndpoint = $basePath . '/api/games';
$catalogStylesVersion = filemtime(__DIR__ . '/../Styles/catalogo.css');
$gameInteractionsVersion = filemtime(__DIR__ . '/../Scripts/game-interactions.js');
$favoritesScriptVersion = filemtime(__DIR__ . '/../Scripts/favorites.js');
if ($catalogStylesVersion === false || $gameInteractionsVersion === false || $favoritesScriptVersion === false) {
    throw new RuntimeException('Não foi possível verificar a versão dos arquivos do catálogo.');
}
$userId = $_SESSION['user_id'] ?? $_SESSION['user']['id'] ?? null;
$isLoggedIn = (is_int($userId) || is_string($userId) && ctype_digit($userId))
    && (int) $userId > 0;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#111522">
    <link rel="stylesheet" href="<?= htmlspecialchars($basePath . '/Styles/common.css', ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars($basePath . '/Styles/index.css', ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars($basePath . '/Styles/catalogo.css?v=' . $catalogStylesVersion, ENT_QUOTES, 'UTF-8') ?>">
    <title>Favoritos — GameHub</title>
</head>
<body data-games-endpoint="<?= htmlspecialchars($gamesEndpoint, ENT_QUOTES, 'UTF-8') ?>" data-authenticated="<?= $isLoggedIn ? 'true' : 'false' ?>">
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
                    <p><span id="favorite-count">0</span> jogos salvos na sua conta.</p>
                </div>
            </div>
            <?php if (!$isLoggedIn): ?>
                <div class="favorites-auth-notice" role="status">
                    <span>Para adicionar e visualizar seus favoritos, faça login em uma conta.</span>
                    <a class="search-button" href="<?= htmlspecialchars($viewPath . '/login.php', ENT_QUOTES, 'UTF-8') ?>">Entrar na conta</a>
                </div>
            <?php endif; ?>
            <?php if ($isLoggedIn): ?>
                <label class="favorites-search-label" for="favorite-search">Buscar entre os favoritos</label>
                <input id="favorite-search" class="favorites-search" type="search" placeholder="Digite o nome do jogo" autocomplete="off">
            <?php endif; ?>
            <p id="interaction-status" class="interaction-status" role="status" hidden></p>
            <p id="favorite-empty" class="section-status" hidden>Você ainda não adicionou jogos aos favoritos.</p>
            <div class="game-grid" id="favorite-games" aria-live="polite">
            </div>
            <button id="favorites-load-more" class="search-button favorites-load-more" type="button" hidden>Carregar mais favoritos</button>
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
    <script src="<?= htmlspecialchars($basePath . '/Scripts/game-interactions.js?v=' . $gameInteractionsVersion, ENT_QUOTES, 'UTF-8') ?>" defer></script>
    <script src="<?= htmlspecialchars($basePath . '/Scripts/favorites.js?v=' . $favoritesScriptVersion, ENT_QUOTES, 'UTF-8') ?>" defer></script>
</body>
</html>

<?php
session_start();

$basePath = str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/View/favoritos.php')));
$basePath = rtrim($basePath, '/');
if ($basePath === '/') {
    $basePath = '';
}
$viewPath = $basePath . '/View';
$gamesEndpoint = $basePath . '/api/games';
$userId = $_SESSION['user_id'] ?? $_SESSION['user']['id'] ?? null;
$isLoggedIn = (is_int($userId) || is_string($userId) && ctype_digit($userId))
    && (int) $userId > 0;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#111522">
    <link rel="stylesheet" href="<?= htmlspecialchars($basePath . '/Styles/common.css', ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars($basePath . '/Styles/index.css', ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars($basePath . '/Styles/catalogo.css', ENT_QUOTES, 'UTF-8') ?>">
    <title>Favoritos — GameHub</title>
</head>
<body data-games-endpoint="<?= htmlspecialchars($gamesEndpoint, ENT_QUOTES, 'UTF-8') ?>" data-authenticated="<?= $isLoggedIn ? 'true' : 'false' ?>">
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
                    <p><span id="favorite-count">0</span> jogos salvos na sua conta.</p>
                </div>
            </div>
            <?php if (!$isLoggedIn): ?>
                <div class="favorites-auth-notice" role="status">
                    <span>Para adicionar e visualizar seus favoritos, faça login em uma conta.</span>
                    <a class="search-button" href="<?= htmlspecialchars($viewPath . '/login.php', ENT_QUOTES, 'UTF-8') ?>">Entrar na conta</a>
                </div>
            <?php endif; ?>
            <?php if ($isLoggedIn): ?>
                <label class="favorites-search-label" for="favorite-search">Buscar entre os favoritos</label>
                <input id="favorite-search" class="favorites-search" type="search" placeholder="Digite o nome do jogo" autocomplete="off">
            <?php endif; ?>
            <p id="interaction-status" class="interaction-status" role="status" hidden></p>
            <p id="favorite-empty" class="section-status" hidden>Você ainda não adicionou jogos aos favoritos.</p>
            <div class="game-grid" id="favorite-games" aria-live="polite">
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
    <script src="<?= htmlspecialchars($basePath . '/Scripts/favorites.js', ENT_QUOTES, 'UTF-8') ?>" defer></script>
</body>
</html>