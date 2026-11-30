<?php
session_start();
$userId = $_SESSION['user_id'] ?? null;
$isLoggedIn = (is_int($userId) || (is_string($userId) && ctype_digit($userId))) && (int) $userId > 0;
$basePath = str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/View/cadastro.php')));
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
    <title>Criar conta — GameHub</title>
    <link rel="stylesheet" href="<?= e($basePath . '/Styles/common.css') ?>">
    <link rel="stylesheet" href="<?= e($basePath . '/Styles/auth.css') ?>">
    <link rel="stylesheet" href="<?= e($basePath . '/Styles/cadastro.css') ?>">
</head>
<body class="auth-page">
    <header class="auth-header">
        <a class="brand" href="<?= e($basePath . '/index.php') ?>" aria-label="GameHub - início">
            <span class="brand-mark" aria-hidden="true">🎮</span><span>GameHub</span>
        </a>
        <a class="auth-home-link" href="<?= e($basePath . '/index.php') ?>">Voltar ao início</a>
    </header>
    <main class="auth-main">
        <section class="auth-card auth-card-register" aria-labelledby="auth-title">
            <div class="auth-symbol" aria-hidden="true">✦</div>
            <p class="auth-eyebrow">FAÇA PARTE DA COMUNIDADE</p>
            <h1 id="auth-title">Crie sua conta</h1>
            <p class="auth-description">Monte sua coleção e acompanhe sua jornada gamer.</p>
            <form class="auth-form" id="register-form" novalidate>
                <label for="name">Nome</label>
                <input id="name" name="name" type="text" autocomplete="name" placeholder="Como podemos chamar você?" maxlength="120" required>
                <label for="email">E-mail</label>
                <input id="email" name="email" type="email" autocomplete="email" placeholder="voce@exemplo.com" maxlength="254" required>
                <label for="password">Senha</label>
                <input id="password" name="password" type="password" autocomplete="new-password" placeholder="Pelo menos 8 caracteres" minlength="8" maxlength="72" required>
                <label for="password-confirm">Confirme sua senha</label>
                <input id="password-confirm" name="password_confirm" type="password" autocomplete="new-password" placeholder="Digite a senha novamente" minlength="8" maxlength="72" required>
                <p class="auth-message" id="auth-message" role="status" aria-live="polite"></p>
                <button class="auth-submit" type="submit">Criar conta <span aria-hidden="true">→</span></button>
            </form>
            <p class="auth-switch">Já tem uma conta? <a href="<?= e($basePath . '/View/login.php') ?>">Entrar</a></p>
        </section>
        <p class="auth-aside">Um lugar para descobrir e organizar os jogos que você ama.</p>
    </main>
    <script>
        const basePath = <?= json_encode($basePath, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        const form = document.getElementById('register-form');
        const message = document.getElementById('auth-message');
        const nameInput = document.getElementById('name');
        const emailInput = document.getElementById('email');
        const passwordInput = document.getElementById('password');
        const confirmationInput = document.getElementById('password-confirm');

        function showAuthError(text, input) {
            message.textContent = text;
            message.className = 'auth-message is-error';
            form.querySelectorAll('[aria-invalid="true"]').forEach((field) => field.removeAttribute('aria-invalid'));
            if (input) {
                input.setAttribute('aria-invalid', 'true');
                input.focus();
            }
        }

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            message.textContent = '';
            message.className = 'auth-message';
            form.querySelectorAll('[aria-invalid="true"]').forEach((field) => field.removeAttribute('aria-invalid'));
            const name = nameInput.value.trim();
            const email = emailInput.value.trim();
            const password = passwordInput.value;
            const confirmation = confirmationInput.value;
            if (!name) {
                showAuthError('Informe seu nome.', nameInput);
                return;
            }
            if (!email) {
                showAuthError('Informe seu e-mail.', emailInput);
                return;
            }
            if (!emailInput.checkValidity()) {
                showAuthError('Informe um e-mail válido.', emailInput);
                return;
            }
            if (password.length < 8) {
                showAuthError('A senha deve ter pelo menos 8 caracteres.', passwordInput);
                return;
            }
            if (password !== confirmation) {
                showAuthError('As senhas não conferem.', confirmationInput);
                return;
            }
            const submit = form.querySelector('button[type="submit"]');
            submit.disabled = true;
            submit.textContent = 'Criando conta…';
            try {
                const response = await fetch(`${basePath}/api/auth/register`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({
                        name,
                        email,
                        password
                    })
                });
                let result = null;
                try {
                    result = await response.json();
                } catch {
                    result = null;
                }
                if (!response.ok) throw new Error(result.error || 'Não foi possível criar sua conta. Tente novamente.');
                localStorage.setItem('gamehub_access_token', result.data.access_token);
                localStorage.setItem('gamehub_user', JSON.stringify(result.data.user));
                window.location.assign(`${basePath}/index.php`);
            } catch (error) {
                showAuthError(error instanceof TypeError
                    ? 'Não foi possível conectar ao servidor. Verifique se o GameHub está em execução.'
                    : error.message);
                submit.disabled = false;
                submit.innerHTML = 'Criar conta <span aria-hidden="true">→</span>';
            }
        });
    </script>
</body>
</html>
