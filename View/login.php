<?php
session_start();
$userId = $_SESSION['user_id'] ?? null;
$isLoggedIn = (is_int($userId) || (is_string($userId) && ctype_digit($userId))) && (int) $userId > 0;
$basePath = str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/View/login.php')));
$basePath = rtrim($basePath, '/');
if ($basePath === '/') $basePath = '';
if ($isLoggedIn) {
    header('Location: ' . $basePath . '/index.php');
    exit;
}
function e($value) { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#111522">
    <title>Entrar — GameHub</title>
    <link rel="stylesheet" href="<?= e($basePath . '/Styles/common.css') ?>">
    <link rel="stylesheet" href="<?= e($basePath . '/Styles/auth.css') ?>">
    <link rel="stylesheet" href="<?= e($basePath . '/Styles/login.css') ?>">
</head>
<body class="auth-page">
    <header class="auth-header">
        <a class="brand" href="<?= e($basePath . '/index.php') ?>" aria-label="GameHub - início">
            <span class="brand-mark" aria-hidden="true">🎮</span><span>GameHub</span>
        </a>
        <a class="auth-home-link" href="<?= e($basePath . '/index.php') ?>">Voltar ao início</a>
    </header>
    <main class="auth-main">
        <section class="auth-card auth-card-login" aria-labelledby="auth-title">
            <div class="auth-symbol" aria-hidden="true">↪</div>
            <p class="auth-eyebrow">BEM-VINDO DE VOLTA</p>
            <h1 id="auth-title">Entre na sua conta</h1>
            <p class="auth-description">Acesse sua coleção e continue descobrindo jogos.</p>
            <form class="auth-form" id="login-form" novalidate>
                <label for="email">E-mail</label>
                <input id="email" name="email" type="email" autocomplete="email" placeholder="voce@exemplo.com" maxlength="254" required>
                <label for="password">Senha</label>
                <input id="password" name="password" type="password" autocomplete="current-password" placeholder="Sua senha" required>
                <p class="auth-message" id="auth-message" role="status" aria-live="polite"></p>
                <button class="auth-submit" type="submit">Entrar <span aria-hidden="true">→</span></button>
            </form>
            <p class="auth-switch">Ainda não tem uma conta? <a href="<?= e($basePath . '/View/cadastro.php') ?>">Criar conta</a></p>
        </section>
        <p class="auth-aside">Seu próximo jogo favorito está esperando por você.</p>
    </main>
    <script>
        const basePath = <?= json_encode($basePath, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        const form = document.getElementById('login-form');
        const message = document.getElementById('auth-message');
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            message.textContent = '';
            message.className = 'auth-message';
            const submit = form.querySelector('button[type="submit"]');
            submit.disabled = true;
            submit.textContent = 'Entrando…';
            try {
                const response = await fetch(`${basePath}/api/auth/login`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({
                        email: document.getElementById('email').value.trim(),
                        password: document.getElementById('password').value
                    })
                });
                const result = await response.json();
                if (!response.ok) throw new Error(result.error || 'Não foi possível entrar. Tente novamente.');
                const data = result.data;
                localStorage.setItem('gamehub_access_token', data.access_token);
                localStorage.setItem('gamehub_user', JSON.stringify(data.user));
                window.location.assign(`${basePath}/index.php`);
            } catch (error) {
                message.textContent = error instanceof TypeError
                    ? 'Não foi possível conectar ao servidor. Verifique se o GameHub está em execução.'
                    : error.message;
                message.classList.add('is-error');
                submit.disabled = false;
                submit.innerHTML = 'Entrar <span aria-hidden="true">→</span>';
            }
        });
    </script>
</body>
</html>
