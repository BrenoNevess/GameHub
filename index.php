<?php
session_start();
require_once __DIR__ . '/Model/CatalogoJogos.php';

$basePath = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
$basePath = rtrim($basePath, '/');
if ($basePath === '/') {
    $basePath = '';
}
$viewPath = $basePath . '/View';

$userId = $_SESSION['user_id'] ?? $_SESSION['user']['id'] ?? null;
$isLoggedIn = (is_int($userId) || (is_string($userId) && ctype_digit($userId)))
    && (int) $userId > 0;
$jogosPorId = [];
foreach (gamehub_catalogo() as $jogo) {
    if (isset($jogo['id']) && !array_key_exists((string) $jogo['id'], $jogosPorId)) {
        $jogosPorId[(string) $jogo['id']] = $jogo;
    }
}
$jogos = array_values($jogosPorId);
$jogosPopulares = $jogos;
usort($jogosPopulares, static function ($a, $b) {
    return ($b['catalog_rating'] ?? 0) <=> ($a['catalog_rating'] ?? 0);
});
$jogosPopulares = array_slice($jogosPopulares, 0, min(6, count($jogosPopulares)));
$idsSelecionados = array_fill_keys(array_map(static function ($jogo) {
    return (string) $jogo['id'];
}, $jogosPopulares), true);
$jogosRestantes = array_values(array_filter($jogos, static function ($jogo) use ($idsSelecionados) {
    return !isset($idsSelecionados[(string) $jogo['id']]);
}));
$jogosRecentes = $jogosRestantes;
usort($jogosRecentes, static function ($a, $b) {
    return ($b['year'] ?? 0) <=> ($a['year'] ?? 0);
});
$jogosRecentes = array_slice($jogosRecentes, 0, min(6, count($jogosRecentes)));
$idsRecentes = array_fill_keys(array_map(static function ($jogo) {
    return (string) $jogo['id'];
}, $jogosRecentes), true);
$jogosDestaque = array_values(array_filter($jogosRestantes, static function ($jogo) use ($idsRecentes) {
    return !isset($idsRecentes[(string) $jogo['id']]);
}));
usort($jogosDestaque, static function ($a, $b) {
    return ($b['catalog_rating'] ?? 0) <=> ($a['catalog_rating'] ?? 0);
});
$generos = array_values(array_unique(array_filter(array_column($jogos, 'genre'))));
sort($generos, SORT_NATURAL | SORT_FLAG_CASE);
$interactionScript = $basePath . '/Scripts/game-interactions.js';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#111522">
    <meta name="description" content="Descubra jogos, confira avaliações e encontre seu próximo favorito no GameHub.">
    <link rel="stylesheet" type="text/css" href="<?= htmlspecialchars($basePath . '/Styles/index.css', ENT_QUOTES, 'UTF-8') ?>">
    <title>GameHub — Descubra seu próximo jogo</title>
</head>
<body>
    <header class="site-header">
        <div class="header-inner">
            <a class="brand" href="<?= htmlspecialchars($basePath . '/index.php', ENT_QUOTES, 'UTF-8') ?>" aria-label="GameHub - início">
                <span class="brand-mark" aria-hidden="true">🎮</span>
                <span>GameHub</span>
            </a>
            <nav class="primary-nav" aria-label="Navegação principal">
                <a class="nav-link active" href="<?= htmlspecialchars($basePath . '/index.php', ENT_QUOTES, 'UTF-8') ?>" aria-current="page">Início</a>
                <a class="nav-link" href="<?= htmlspecialchars($viewPath . '/catalogo.php', ENT_QUOTES, 'UTF-8') ?>">Catálogo</a>
                <a class="nav-link" href="<?= htmlspecialchars($viewPath . '/favoritos.php', ENT_QUOTES, 'UTF-8') ?>">Favoritos</a>
                <a class="nav-link" href="<?= htmlspecialchars($viewPath . '/suporte.php', ENT_QUOTES, 'UTF-8') ?>">Suporte</a>
            </nav>
            <form class="header-search" action="<?= htmlspecialchars($viewPath . '/catalogo.php', ENT_QUOTES, 'UTF-8') ?>" method="get">
                <input type="search" name="q" placeholder="Pesquise pelo nome do jogo..." aria-label="Pesquisar jogos" minlength="2">
                <button class="search-button" type="submit">Pesquisar</button>
            </form>
            <a class="login-link" href="<?= htmlspecialchars($viewPath . ($isLoggedIn ? '/favoritos.php' : '/login.php'), ENT_QUOTES, 'UTF-8') ?>">
                <span aria-hidden="true"><?= $isLoggedIn ? '★' : '↪' ?></span>
                <?= $isLoggedIn ? 'Minha conta' : 'Entrar' ?>
            </a>
        </div>
    </header>

    <main>
        <section class="hero" aria-labelledby="hero-title">
            <div class="eyebrow"><span aria-hidden="true">✦</span> Descubra seu próximo jogo</div>
            <h1 id="hero-title">Encontre seu próximo jogo.<span>Compare. Avalie. Decida.</span></h1>
            <p class="hero-copy">Explore jogos, confira avaliações e detalhes em um só lugar. Encontre a aventura que combina com você.</p>
            <form class="hero-search" action="<?= htmlspecialchars($viewPath . '/catalogo.php', ENT_QUOTES, 'UTF-8') ?>" method="get">
                <input type="search" name="q" placeholder="Pesquise pelo nome do jogo..." aria-label="Pesquisar jogos no catálogo" minlength="2">
                <button class="search-button" type="submit">Pesquisar <span aria-hidden="true">→</span></button>
            </form>
            <p class="search-hint">Experimente buscar por
                <a href="<?= htmlspecialchars($viewPath . '/catalogo.php?q=Elden+Ring', ENT_QUOTES, 'UTF-8') ?>">Elden Ring</a>,
                <a href="<?= htmlspecialchars($viewPath . '/catalogo.php?q=Hollow+Knight', ENT_QUOTES, 'UTF-8') ?>">Hollow Knight</a>
                ou <a href="<?= htmlspecialchars($viewPath . '/catalogo.php?q=God+of+War', ENT_QUOTES, 'UTF-8') ?>">God of War</a>
            </p>
        </section>

        <div class="content">
            <form class="home-catalog-filters" id="home-game-filters" role="search">
                <label for="home-game-search">Pesquisar no catálogo completo</label>
                <input id="home-game-search" type="search" placeholder="Digite o nome do jogo" autocomplete="off">
                <label for="home-game-genre">Gênero</label>
                <select id="home-game-genre">
                    <option value="">Todos os gêneros</option>
                    <?php foreach ($generos as $genero): ?>
                        <option value="<?= htmlspecialchars($genero, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($genero, ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="search-button" type="submit">Filtrar</button>
                <p id="home-game-count" class="section-status" aria-live="polite">
                    <?= count($jogos) ?> <?= count($jogos) === 1 ? 'jogo no catálogo' : 'jogos no catálogo' ?>
                </p>
            </form>
            <p id="interaction-status" class="interaction-status" role="status" hidden></p>

            <section class="game-section" aria-labelledby="popular-title">
                <div class="section-heading">
                    <div>
                        <h2 id="popular-title"><span aria-hidden="true">✦ </span>Jogos populares</h2>
                        <p>Os títulos mais bem avaliados no catálogo.</p>
                    </div>
                    <a class="section-link" href="<?= htmlspecialchars($viewPath . '/catalogo.php', ENT_QUOTES, 'UTF-8') ?>">Ver catálogo <span aria-hidden="true">→</span></a>
                </div>
                <div class="game-grid" id="popular-games" aria-live="polite">
                    <?php foreach ($jogosPopulares as $gameCard): ?>
                        <?php $gameCardCatalogUrl = $viewPath . '/catalogo.php'; ?>
                        <?php require __DIR__ . '/View/partials/game-card.php'; ?>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="game-section" aria-labelledby="recent-title">
                <div class="section-heading">
                    <div>
                        <h2 id="recent-title"><span aria-hidden="true">◷ </span>Adicionados recentemente</h2>
                        <p>Descubra títulos que chegaram ao nosso catálogo.</p>
                    </div>
                    <a class="section-link" href="<?= htmlspecialchars($viewPath . '/catalogo.php', ENT_QUOTES, 'UTF-8') ?>">Ver catálogo <span aria-hidden="true">→</span></a>
                </div>
                <div class="game-grid" id="recent-games" aria-live="polite">
                    <?php foreach ($jogosRecentes as $gameCard): ?>
                        <?php $gameCardCatalogUrl = $viewPath . '/catalogo.php'; ?>
                        <?php require __DIR__ . '/View/partials/game-card.php'; ?>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="game-section" aria-labelledby="featured-title">
                <div class="section-heading">
                    <div>
                        <h2 id="featured-title"><span aria-hidden="true">★ </span>Jogos em destaque</h2>
                        <p>Confira os jogos mais bem avaliados e descubra seu próximo favorito.</p>
                    </div>
                    <a class="section-link" href="<?= htmlspecialchars($viewPath . '/catalogo.php', ENT_QUOTES, 'UTF-8') ?>">Ver catálogo <span aria-hidden="true">→</span></a>
                </div>
                <div class="game-grid" id="critic-games" aria-live="polite">
                    <?php foreach ($jogosDestaque as $gameCard): ?>
                        <?php $gameCardCatalogUrl = $viewPath . '/catalogo.php'; ?>
                        <?php require __DIR__ . '/View/partials/game-card.php'; ?>
                    <?php endforeach; ?>
                </div>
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

    <script>
        const homeFilters = document.getElementById('home-game-filters');
        const homeSearch = document.getElementById('home-game-search');
        const homeGenre = document.getElementById('home-game-genre');
        const homeCards = Array.from(document.querySelectorAll('.game-grid .game-card'));
        const homeCount = document.getElementById('home-game-count');

        function filterHomeGames() {
            const query = homeSearch.value.trim().toLocaleLowerCase('pt-BR');
            const genre = homeGenre.value;
            let visible = 0;

            homeCards.forEach((card) => {
                const matches = card.dataset.gameName.toLocaleLowerCase('pt-BR').includes(query)
                    && (!genre || card.dataset.gameGenre === genre);
                card.hidden = !matches;
                if (matches) visible++;
            });

            document.querySelectorAll('.game-section').forEach((section) => {
                section.hidden = !section.querySelector('.game-card:not([hidden])');
            });

            homeCount.textContent = `${visible} ${visible === 1 ? 'jogo encontrado' : 'jogos encontrados'}`;
        }

        homeFilters.addEventListener('submit', (event) => {
            event.preventDefault();
            filterHomeGames();
        });
        homeSearch.addEventListener('input', filterHomeGames);
        homeGenre.addEventListener('change', filterHomeGames);
    </script>
    <script src="<?= htmlspecialchars($interactionScript, ENT_QUOTES, 'UTF-8') ?>" defer></script>
</body>
</html>
