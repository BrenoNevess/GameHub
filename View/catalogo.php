<?php
require_once __DIR__ . '/../Model/SessionManager.php';
SessionManager::start();

$basePath = str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/View/catalogo.php')));
$basePath = rtrim($basePath, '/');
if ($basePath === '/') {
    $basePath = '';
}
$viewPath = $basePath . '/View';
$gamesEndpoint = $basePath . '/api/games';
$catalogStylesVersion = filemtime(__DIR__ . '/../Styles/catalogo.css');
$gameInteractionsVersion = filemtime(__DIR__ . '/../Scripts/game-interactions.js');
if ($catalogStylesVersion === false || $gameInteractionsVersion === false) {
    throw new RuntimeException('Não foi possível verificar a versão dos arquivos do catálogo.');
}
$isLoggedIn = SessionManager::isAuthenticated();
$isAdmin = SessionManager::isAdmin();
$csrfToken = SessionManager::csrfToken();
$favoritesEndpoint = $basePath . '/Control/favoritos.php';
$query = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$genre = isset($_GET['genres']) && is_string($_GET['genres']) ? $_GET['genres'] : '';
$platform = isset($_GET['parent_platforms']) && is_string($_GET['parent_platforms'])
    ? $_GET['parent_platforms']
    : '';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#111522">
    <meta name="description" content="Pesquise jogos e descubra informações do catálogo GameHub.">
    <link rel="stylesheet" href="<?= htmlspecialchars($basePath . '/Styles/common.css', ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars($basePath . '/Styles/catalogo.css?v=' . $catalogStylesVersion, ENT_QUOTES, 'UTF-8') ?>">
    <title>Catálogo de jogos — GameHub</title>
</head>
<body data-games-endpoint="<?= htmlspecialchars($gamesEndpoint, ENT_QUOTES, 'UTF-8') ?>" data-favorites-endpoint="<?= htmlspecialchars($favoritesEndpoint, ENT_QUOTES, 'UTF-8') ?>" data-csrf-token="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>" data-authenticated="<?= $isLoggedIn ? 'true' : 'false' ?>">
    <header class="site-header">
        <div class="header-inner">
            <a class="brand" href="<?= htmlspecialchars($basePath . '/index.php', ENT_QUOTES, 'UTF-8') ?>" aria-label="GameHub - início">
                <span class="brand-mark" aria-hidden="true">🎮</span>
                <span>GameHub</span>
            </a>
            <nav class="primary-nav" aria-label="Navegação principal">
                <a class="nav-link" href="<?= htmlspecialchars($basePath . '/index.php', ENT_QUOTES, 'UTF-8') ?>">Início</a>
                <a class="nav-link active" href="<?= htmlspecialchars($viewPath . '/catalogo.php', ENT_QUOTES, 'UTF-8') ?>" aria-current="page">Catálogo</a>
                <a class="nav-link" href="<?= htmlspecialchars($viewPath . '/favoritos.php', ENT_QUOTES, 'UTF-8') ?>">Favoritos</a>
                <a class="nav-link" href="<?= htmlspecialchars($viewPath . '/suporte.php', ENT_QUOTES, 'UTF-8') ?>">Suporte</a>
                <?php if ($isAdmin): ?>
                    <a class="nav-link" href="<?= htmlspecialchars($viewPath . '/painel-adm.php', ENT_QUOTES, 'UTF-8') ?>">Painel ADM</a>
                <?php endif; ?>
            </nav>
            <form class="header-search" action="<?= htmlspecialchars($viewPath . '/catalogo.php', ENT_QUOTES, 'UTF-8') ?>" method="get">
                <input type="search" name="q" value="<?= htmlspecialchars($query, ENT_QUOTES, 'UTF-8') ?>" placeholder="Pesquise pelo nome do jogo..." aria-label="Pesquisar jogos" minlength="2">
                <button class="search-button" type="submit">Pesquisar</button>
            </form>
            <?php if ($isLoggedIn): ?>
                <form class="logout-form" action="<?= htmlspecialchars($viewPath . '/logout.php', ENT_QUOTES, 'UTF-8') ?>" method="post">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <button class="login-link" type="submit"><span aria-hidden="true">↪</span> Sair</button>
                </form>
            <?php else: ?>
                <a class="login-link" href="<?= htmlspecialchars($viewPath . '/login.php', ENT_QUOTES, 'UTF-8') ?>">
                    <span aria-hidden="true">↪</span> Entrar
                </a>
            <?php endif; ?>
        </div>
    </header>

    <div id="favorite-login-notice" class="favorite-login-notice" role="status" aria-live="polite" hidden>
        Para salvar jogos nos favoritos, faça login em sua conta.
    </div>

    <main>
        <div class="content">
            <section class="game-section" aria-labelledby="catalogo-title">
                <div class="section-heading">
                    <div>
                        <h2 id="catalogo-title"><span aria-hidden="true">✦ </span>Descubra e compare</h2>
                        <p>Pesquise jogos e filtre por gênero ou plataforma.</p>
                    </div>
                </div>

                <form class="catalog-filters" id="catalog-filters" action="<?= htmlspecialchars($viewPath . '/catalogo.php', ENT_QUOTES, 'UTF-8') ?>">
                    <label class="catalog-search-field">
                        <span>Buscar jogo</span>
                        <input type="search" name="q" value="<?= htmlspecialchars($query, ENT_QUOTES, 'UTF-8') ?>" placeholder="Ex.: Hollow Knight" minlength="2">
                    </label>
                    <label class="catalog-filter-field">
                        <span>Gênero</span>
                        <select name="genres">
                            <option value="">Todos os gêneros</option>
                            <option value="action"<?= $genre === 'action' ? ' selected' : '' ?>>Ação</option>
                            <option value="adventure"<?= $genre === 'adventure' ? ' selected' : '' ?>>Aventura</option>
                            <option value="indie"<?= $genre === 'indie' ? ' selected' : '' ?>>Indie</option>
                            <option value="platformer"<?= $genre === 'platformer' ? ' selected' : '' ?>>Plataforma</option>
                            <option value="puzzle"<?= $genre === 'puzzle' ? ' selected' : '' ?>>Quebra-cabeça</option>
                            <option value="racing"<?= $genre === 'racing' ? ' selected' : '' ?>>Corrida</option>
                            <option value="role-playing-games-rpg"<?= $genre === 'role-playing-games-rpg' ? ' selected' : '' ?>>RPG</option>
                            <option value="shooter"<?= $genre === 'shooter' ? ' selected' : '' ?>>Tiro</option>
                            <option value="simulation"<?= $genre === 'simulation' ? ' selected' : '' ?>>Simulação</option>
                            <option value="sports"<?= $genre === 'sports' ? ' selected' : '' ?>>Esportes</option>
                            <option value="strategy"<?= $genre === 'strategy' ? ' selected' : '' ?>>Estratégia</option>
                        </select>
                    </label>
                    <label class="catalog-filter-field">
                        <span>Plataforma</span>
                        <select name="parent_platforms">
                            <option value="">Todas as plataformas</option>
                            <option value="1"<?= $platform === '1' ? ' selected' : '' ?>>PC</option>
                            <option value="2"<?= $platform === '2' ? ' selected' : '' ?>>PlayStation</option>
                            <option value="3"<?= $platform === '3' ? ' selected' : '' ?>>Xbox</option>
                            <option value="4"<?= $platform === '4' ? ' selected' : '' ?>>iOS</option>
                            <option value="5"<?= $platform === '5' ? ' selected' : '' ?>>macOS</option>
                            <option value="6"<?= $platform === '6' ? ' selected' : '' ?>>Linux</option>
                            <option value="7"<?= $platform === '7' ? ' selected' : '' ?>>Nintendo Switch</option>
                            <option value="8"<?= $platform === '8' ? ' selected' : '' ?>>Android</option>
                        </select>
                    </label>
                    <button class="search-button" type="submit">Aplicar filtros</button>
                </form>

                <p class="catalog-count" id="catalog-count" role="status" aria-live="polite">Carregando jogos…</p>
                <p id="interaction-status" class="interaction-status" role="status" hidden></p>
                <div class="game-grid" id="catalogo-games" aria-live="polite"></div>
                <button class="search-button catalog-load-more" id="catalog-load-more" type="button" hidden>Carregar mais jogos</button>
            </section>
        </div>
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
    <script src="<?= htmlspecialchars($basePath . '/Scripts/catalog.js', ENT_QUOTES, 'UTF-8') ?>" defer></script>
</body>
</html>
