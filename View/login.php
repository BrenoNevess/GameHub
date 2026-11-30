<?php
require_once __DIR__ . '/../Model/SessionManager.php';
require_once __DIR__ . '/../Control/ControlUsuario.php';

SessionManager::start();
$isLoggedIn = SessionManager::isAuthenticated();
$basePath = str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/View/login.php')));
$basePath = rtrim($basePath, '/');
if ($basePath === '/') $basePath = '';
if ($isLoggedIn) {
    header('Location: ' . $basePath . '/index.php');
    exit;
}
$error = '';
$emailValue = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $emailValue = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
    if (!SessionManager::hasValidCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Sua sessão expirou. Atualize a página e tente novamente.';
    } else {
        try {
            $user = (new ControlUsuario())->autenticarUsuario(
                $emailValue,
                $_POST['password'] ?? null
            );
            if ($user) {
                SessionManager::login($user);
                header('Location: ' . $basePath . '/index.php');
                exit;
            }
            $error = 'E-mail ou senha inválidos.';
        } catch (PDOException $e) {
            error_log('Falha ao autenticar usuário: ' . $e->getMessage());
            http_response_code(500);
            $error = 'Não foi possível acessar sua conta no momento.';
        }
    }
}
$csrfToken = SessionManager::csrfToken();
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
            <form class="auth-form" id="login-form" method="post">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <label for="email">E-mail</label>
                <input id="email" name="email" type="email" autocomplete="email" placeholder="voce@exemplo.com" maxlength="254" value="<?= e($emailValue) ?>" required>
                <label for="password">Senha</label>
                <input id="password" name="password" type="password" autocomplete="current-password" placeholder="Sua senha" required>
                <p class="auth-message<?= $error !== '' ? ' is-error' : '' ?>" id="auth-message" role="status" aria-live="polite"><?= e($error) ?></p>
                <button class="auth-submit" type="submit">Entrar <span aria-hidden="true">→</span></button>
            </form>
            <p class="auth-switch">Ainda não tem uma conta? <a href="<?= e($basePath . '/View/cadastro.php') ?>">Criar conta</a></p>
        </section>
        <p class="auth-aside">Seu próximo jogo favorito está esperando por você.</p>
    </main>
</body>
</html>
