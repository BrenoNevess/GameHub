<?php
session_start();

$basePath = str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/View/suporte.php')));
$basePath = rtrim($basePath, '/');
if ($basePath === '/') {
    $basePath = '';
}
$viewPath = $basePath . '/View';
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
    <meta name="description" content="Informações sobre o GameHub, seus recursos e os dados apresentados no catálogo.">
    <link rel="stylesheet" type="text/css" href="<?= htmlspecialchars($basePath . '/Styles/index.css', ENT_QUOTES, 'UTF-8') ?>">
    <title>Suporte — GameHub</title>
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
                <a class="nav-link" href="<?= htmlspecialchars($viewPath . '/favoritos.php', ENT_QUOTES, 'UTF-8') ?>">Favoritos</a>
                <a class="nav-link active" href="<?= htmlspecialchars($viewPath . '/suporte.php', ENT_QUOTES, 'UTF-8') ?>" aria-current="page">Suporte</a>
            </nav>
            <a class="login-link" href="<?= htmlspecialchars($viewPath . ($isLoggedIn ? '/favoritos.php' : '/login.php'), ENT_QUOTES, 'UTF-8') ?>">
                <span aria-hidden="true"><?= $isLoggedIn ? '★' : '↪' ?></span>
                <?= $isLoggedIn ? 'Minha conta' : 'Entrar' ?>
            </a>
        </div>
    </header>

    <main class="content about-content">
        <section class="about-hero" aria-labelledby="about-title">
            <div class="about-controller-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M6.5 8h11a4.5 4.5 0 0 1 4.3 5.8l-1.1 3.6a2.1 2.1 0 0 1-3.4 1l-2.2-1.8H8.9l-2.2 1.8a2.1 2.1 0 0 1-3.4-1l-1.1-3.6A4.5 4.5 0 0 1 6.5 8Z"/>
                    <path d="M7 11v4m-2-2h4m6-1h.01M18 14h.01"/>
                </svg>
            </div>
            <h1 class="about-title" id="about-title">Sobre o GameHub</h1>
            <p class="about-intro">Um projeto acadêmico criado para reunir informações essenciais de jogos em uma interface simples: descubra títulos, compare ofertas demonstrativas, consulte avaliações e veja estimativas de duração.</p>
        </section>

        <section class="about-cards" aria-label="Recursos do GameHub">
            <article class="about-card">
                <div class="about-card-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="10.8" cy="10.8" r="6.8"/>
                        <path d="m16 16 4.5 4.5"/>
                    </svg>
                </div>
                <h2>Busca direta</h2>
                <p>Encontre jogos pelo nome e filtre o catálogo por gênero.</p>
            </article>
            <article class="about-card">
                <div class="about-card-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 6h12m0 0-3-3m3 3-3 3M20 18H8m0 0 3-3m-3 3 3 3"/>
                        <path d="M4 12h4m8 0h4"/>
                    </svg>
                </div>
                <h2>Comparação simples</h2>
                <p>Visualize ofertas lado a lado e identifique o menor preço cadastrado.</p>
            </article>
            <article class="about-card">
                <div class="about-card-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-3-5.6 3 1.1-6.2L3 9.6l6.2-.9L12 3Z"/>
                    </svg>
                </div>
                <h2>Avaliação da comunidade</h2>
                <p>Usuários cadastrados podem atribuir uma nota de 1 a 5 estrelas.</p>
            </article>
        </section>

        <aside class="about-transparency" aria-labelledby="transparency-title">
            <span class="about-transparency-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="9"/>
                    <path d="M12 11v5m0-8h.01"/>
                </svg>
            </span>
            <div>
                <h2 id="transparency-title">Transparência dos dados</h2>
                <p>Preços, notas de referência e tempos de conclusão foram fornecidos para o catálogo e são atualizados manualmente. Não há consulta automática às lojas. As notas do catálogo são separadas das avaliações reais enviadas pelos usuários, cuja média é calculada pelo sistema.</p>
            </div>
        </aside>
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
</body>
</html>
