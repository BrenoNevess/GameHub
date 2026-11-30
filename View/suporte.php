<?php
require_once __DIR__ . '/../Model/SessionManager.php';
SessionManager::start();

$basePath = str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/View/suporte.php')));
$basePath = rtrim($basePath, '/');
if ($basePath === '/') {
    $basePath = '';
}
$viewPath = $basePath . '/View';
$supportEmail = 'support@gamehub.com';
$isLoggedIn = SessionManager::isAuthenticated();
$isAdmin = SessionManager::isAdmin();
$csrfToken = SessionManager::csrfToken();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#111522">
    <meta name="description" content="Entre em contato com o suporte GameHub para relatar problemas ou enviar sugestões.">
    <link rel="stylesheet" href="<?= htmlspecialchars($basePath . '/Styles/common.css', ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars($basePath . '/Styles/suporte.css', ENT_QUOTES, 'UTF-8') ?>">
    <title>Suporte — GameHub</title>
</head>
<body data-authenticated="<?= $isLoggedIn ? 'true' : 'false' ?>">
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
                <?php if ($isAdmin): ?>
                    <a class="nav-link" href="<?= htmlspecialchars($viewPath . '/painel-adm.php', ENT_QUOTES, 'UTF-8') ?>">Painel ADM</a>
                <?php endif; ?>
            </nav>
            <form class="header-search" action="<?= htmlspecialchars($viewPath . '/catalogo.php', ENT_QUOTES, 'UTF-8') ?>" method="get">
                <input type="search" name="q" placeholder="Pesquise pelo nome do jogo..." aria-label="Pesquisar jogos" minlength="2">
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

    <main class="support-page">
        <section class="support-hero" aria-labelledby="support-title">
            <span class="support-eyebrow"><span aria-hidden="true">✦</span> Central de atendimento</span>
            <h1 id="support-title">Como podemos ajudar?</h1>
            <p>Relate um problema, tire uma dúvida ou envie uma sugestão. Conte os detalhes para que possamos entender melhor sua solicitação.</p>
        </section>

        <div class="support-layout">
            <section class="support-form-card" aria-labelledby="form-title">
                <div class="support-card-heading">
                    <div class="support-icon" aria-hidden="true">✉</div>
                    <div>
                        <h2 id="form-title">Fale com nossa equipe</h2>
                        <p>Preencha o formulário para preparar uma mensagem de e-mail.</p>
                    </div>
                </div>

                <form class="support-form" id="support-form">
                    <div class="support-fields">
                        <label class="support-field">
                            <span>Nome</span>
                            <input name="name" type="text" autocomplete="name" maxlength="120" placeholder="Seu nome" required>
                        </label>
                        <label class="support-field">
                            <span>E-mail para resposta</span>
                            <input name="email" type="email" autocomplete="email" maxlength="254" placeholder="voce@exemplo.com" required>
                        </label>
                        <label class="support-field support-field-full">
                            <span>Motivo do contato</span>
                            <select name="topic" required>
                                <option value="" selected disabled>Selecione uma opção</option>
                                <option value="Problema técnico">Problema técnico</option>
                                <option value="Conta e acesso">Conta e acesso</option>
                                <option value="Informações do catálogo">Informações do catálogo</option>
                                <option value="Sugestão">Sugestão</option>
                                <option value="Outro assunto">Outro assunto</option>
                            </select>
                        </label>
                        <label class="support-field support-field-full">
                            <span>Mensagem</span>
                            <textarea name="message" rows="6" maxlength="5000" placeholder="Descreva o que aconteceu e o que você estava tentando fazer." required></textarea>
                        </label>
                    </div>

                    <p class="support-privacy"><span aria-hidden="true">ⓘ</span> Não inclua senhas ou informações de pagamento. O Gmail será aberto com um rascunho para você revisar e enviar.</p>
                    <p class="support-feedback" id="support-feedback" role="status" aria-live="polite" hidden></p>
                    <div class="support-email-options" id="support-email-options" hidden>
                        <a class="search-button support-submit" id="support-gmail-link" href="#" target="_blank" rel="noopener noreferrer">Enviar E-mail</a>
                    </div>
                    <button class="search-button support-submit" type="submit">Preparar mensagem <span aria-hidden="true">→</span></button>
                </form>
            </section>

            <aside class="support-aside" aria-label="Contato e orientações">
                <section class="support-contact-card">
                    <div class="support-icon support-icon-mail" aria-hidden="true">＠</div>
                    <h2>Contato direto</h2>
                    <p>Se preferir, escreva diretamente para o endereço de suporte.</p>
                    <a class="support-email" href="mailto:<?= htmlspecialchars($supportEmail, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($supportEmail, ENT_QUOTES, 'UTF-8') ?></a>
                    <span class="support-response-note">A abertura depende do aplicativo de e-mail configurado.</span>
                </section>

                <section class="support-tips-card">
                    <h2>Inclua estas informações</h2>
                    <ul>
                        <li>O que você estava tentando fazer.</li>  
                        <li>Em qual página ou jogo ocorreu o problema.</li>
                        <li>Qual mensagem de erro apareceu, se houver.</li>
                    </ul>
                    <p class="support-security-note"><span aria-hidden="true">◇</span> Nunca envie sua senha ou dados de pagamento.</p>
                </section>
            </aside>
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
        const form = document.getElementById('support-form');
        const feedback = document.getElementById('support-feedback');
        const emailOptions = document.getElementById('support-email-options');
        const gmailLink = document.getElementById('support-gmail-link');
        const supportEmail = <?= json_encode($supportEmail, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

        form.addEventListener('submit', (event) => {
            event.preventDefault();
            if (!form.reportValidity()) {
                return;
            }

            const fields = new FormData(form);
            const subject = `[GameHub] ${fields.get('topic')}`;
            const body = [
                `Nome: ${fields.get('name')}`,
                `E-mail para resposta: ${fields.get('email')}`,
                `Motivo: ${fields.get('topic')}`,
                '',
                'Mensagem:',
                fields.get('message')
            ].join('\n');

            const gmailUrl = new URL('https://mail.google.com/mail/');
            gmailUrl.search = new URLSearchParams({
                view: 'cm',
                fs: '1',
                to: supportEmail,
                su: subject,
                body
            }).toString();
            gmailLink.href = gmailUrl.toString();

            feedback.textContent = 'O Gmail será aberto em uma nova aba com o rascunho. Revise e confirme o envio por lá.';
            feedback.hidden = false;
            emailOptions.hidden = false;
        });
    </script>
</body>
</html>
