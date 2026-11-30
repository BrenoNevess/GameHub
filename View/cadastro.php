<?php
require_once __DIR__ . '/../Model/SessionManager.php';
require_once __DIR__ . '/../Control/ControlUsuario.php';

SessionManager::start();
$isLoggedIn = SessionManager::isAuthenticated();
$basePath = str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/View/cadastro.php')));
$basePath = rtrim($basePath, '/');
if ($basePath === '/') $basePath = '';
if ($isLoggedIn) {
    header('Location: ' . $basePath . '/index.php');
    exit;
}
$error = '';
$nameValue = '';
$emailValue = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $nameValue = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
    $emailValue = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
    if (!SessionManager::hasValidCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Sua sessão expirou. Atualize a página e tente novamente.';
    } elseif (($_POST['password'] ?? null) !== ($_POST['password_confirm'] ?? null)) {
        $error = 'As senhas não conferem.';
    } else {
        try {
            $userId = (new ControlUsuario())->cadastrarUsuario(
                $nameValue,
                $emailValue,
                $_POST['password'] ?? null
            );
            SessionManager::login([
                'id' => $userId,
                'nome' => $nameValue,
                'email' => strtolower($emailValue),
            ]);
            header('Location: ' . $basePath . '/index.php');
            exit;
        } catch (InvalidArgumentException | DomainException $e) {
            $error = $e->getMessage();
        } catch (PDOException $e) {
            error_log('Falha ao cadastrar usuário: ' . $e->getMessage());
            http_response_code(500);
            $error = 'Não foi possível criar sua conta no momento.';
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
            <form class="auth-form" id="register-form" method="post">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <label for="name">Nome</label>
                <input id="name" name="name" type="text" autocomplete="name" placeholder="Como podemos chamar você?" maxlength="120" value="<?= e($nameValue) ?>" required>
                <label for="email">E-mail</label>
                <input id="email" name="email" type="email" autocomplete="email" placeholder="voce@exemplo.com" maxlength="254" value="<?= e($emailValue) ?>" required>
                <label for="password">Senha</label>
                <input id="password" name="password" type="password" autocomplete="new-password" placeholder="Pelo menos 8 caracteres" minlength="8" maxlength="72" required>
                <label for="password-confirm">Confirme sua senha</label>
                <input id="password-confirm" name="password_confirm" type="password" autocomplete="new-password" placeholder="Digite a senha novamente" minlength="8" maxlength="72" required>
                <p class="auth-message<?= $error !== '' ? ' is-error' : '' ?>" id="auth-message" role="status" aria-live="polite"><?= e($error) ?></p>
                <button class="auth-submit" type="submit">Criar conta <span aria-hidden="true">→</span></button>
            </form>
            <p class="auth-switch">Já tem uma conta? <a href="<?= e($basePath . '/View/login.php') ?>">Entrar</a></p>
        </section>
        <p class="auth-aside">Um lugar para descobrir e organizar os jogos que você ama.</p>
    </main>
</body>
</html>
