<?php
require_once __DIR__ . '/../Model/SessionManager.php';
require_once __DIR__ . '/../Control/ControlUsuario.php';
SessionManager::start();

$basePath = str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/View/painel-adm.php')));
$basePath = rtrim($basePath, '/');
if ($basePath === '/') {
    $basePath = '';
}
$viewPath = $basePath . '/View';
$adminUrl = $viewPath . '/painel-adm.php';
$loginUrl = $viewPath . '/login.php';

if (!SessionManager::isAuthenticated()) {
    header('Location: ' . $loginUrl);
    exit;
}

if (!SessionManager::isAdmin()) {
    http_response_code(403);
    header('Content-Type: text/html; charset=UTF-8');
    ?>
    <!DOCTYPE html>
    <html lang="pt-BR">
    <head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Acesso negado — GameHub</title></head>
    <body><main><h1>Acesso restrito</h1><p>Esta área é exclusiva para o administrador.</p><a href="<?= htmlspecialchars($basePath . '/index.php', ENT_QUOTES, 'UTF-8') ?>">Voltar ao GameHub</a></main></body>
    </html>
    <?php
    exit;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method !== 'GET' && $method !== 'POST') {
    header('Allow: GET, POST');
    http_response_code(405);
    exit;
}

$usuarios = new ControlUsuario();
if ($method === 'POST') {
    $flash = static function ($type, $message) {
        $_SESSION['admin_user_flash'] = ['type' => $type, 'message' => $message];
    };

    if (!SessionManager::hasValidCsrfToken($_POST['csrf_token'] ?? null)) {
        $flash('error', 'A sessão expirou. Atualize a página e tente novamente.');
    } else {
        try {
            $action = $_POST['action'] ?? '';
            if ($action === 'create') {
                $newUserId = $usuarios->cadastrarUsuario(
                    $_POST['nome'] ?? null,
                    $_POST['email'] ?? null,
                    $_POST['senha'] ?? null
                );
                $flash('success', 'Usuário #' . $newUserId . ' cadastrado.');
            } elseif ($action === 'update') {
                $userId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
                if ($userId === false || $userId < 1) {
                    throw new InvalidArgumentException('Usuário inválido.');
                }
                if (!$usuarios->editarUsuario($userId, $_POST['nome'] ?? null, $_POST['email'] ?? null)) {
                    throw new DomainException('Usuário não encontrado.');
                }
                $flash('success', 'Dados do usuário atualizados.');
            } elseif ($action === 'delete') {
                $userId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
                if ($userId === false || $userId < 2) {
                    throw new InvalidArgumentException('A conta administrativa não pode ser excluída.');
                }
                if (!$usuarios->excluirUsuario($userId)) {
                    throw new DomainException('Usuário não encontrado.');
                }
                $flash('success', 'Usuário excluído.');
            } else {
                throw new InvalidArgumentException('Ação administrativa inválida.');
            }
        } catch (InvalidArgumentException $e) {
            $flash('error', $e->getMessage());
        } catch (DomainException $e) {
            $flash('error', $e->getMessage());
        } catch (PDOException $e) {
            error_log('Admin user operation failed: ' . $e->getMessage());
            $flash('error', 'Não foi possível concluir a operação no banco de dados.');
        } catch (RuntimeException $e) {
            error_log('Admin user operation failed: ' . $e->getMessage());
            $flash('error', 'Não foi possível concluir a operação no banco de dados.');
        }
    }

    header('Location: ' . $adminUrl . '?section=users');
    exit;
}

$section = isset($_GET['section']) && $_GET['section'] === 'users' ? 'users' : 'overview';
$search = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$search = strlen($search) > 100 ? substr($search, 0, 100) : $search;
$page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
$page = $page === false || $page < 1 ? 1 : $page;
$pageSize = 20;
$totalUsers = 0;
$matchingUsers = 0;
$totalPages = 1;
$userRows = [];
$loadError = false;

try {
    $totalUsers = $usuarios->contarUsuarios();
    if ($section === 'users') {
        $matchingUsers = $usuarios->contarUsuarios($search);
        $totalPages = max(1, (int) ceil($matchingUsers / $pageSize));
        $page = min($page, $totalPages);
        $userRows = $usuarios->listarUsuarios($search, $pageSize, ($page - 1) * $pageSize);
    }
} catch (PDOException $e) {
    error_log('Admin user listing failed: ' . $e->getMessage());
    $loadError = true;
} catch (RuntimeException $e) {
    error_log('Admin user listing failed: ' . $e->getMessage());
    $loadError = true;
}
if ($loadError) {
    http_response_code(503);
}

$flash = $_SESSION['admin_user_flash'] ?? null;
unset($_SESSION['admin_user_flash']);
$adminName = $_SESSION['user']['name'] ?? 'Administrador';
$csrfToken = SessionManager::csrfToken();
$escape = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$sectionTitle = $section === 'users' ? 'Gerenciar usuários' : 'Visão geral';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#111522">
    <title><?= $escape($sectionTitle) ?> — Painel ADM GameHub</title>
    <link rel="stylesheet" href="<?= $escape($basePath . '/Styles/common.css') ?>">
    <link rel="stylesheet" href="<?= $escape($basePath . '/Styles/admin.css') ?>">
</head>
<body class="admin-page">
    <header class="admin-header">
        <a class="brand" href="<?= $escape($basePath . '/index.php') ?>" aria-label="GameHub - início">
            <span class="brand-mark" aria-hidden="true">🎮</span>
            <span>GameHub</span>
        </a>
        <span class="admin-header-label">Painel administrativo</span>
        <div class="admin-header-actions">
            <span class="admin-identity">ADM · <?= $escape($adminName) ?></span>
            <a class="admin-back-link" href="<?= $escape($basePath . '/index.php') ?>">Voltar ao GameHub</a>
            <form action="<?= $escape($viewPath . '/logout.php') ?>" method="post">
                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                <button class="admin-logout" type="submit">Sair</button>
            </form>
        </div>
    </header>

    <div class="admin-shell">
        <aside class="admin-sidebar" aria-label="Navegação administrativa">
            <p class="admin-sidebar-title">Administração</p>
            <nav class="admin-sidebar-nav">
                <a class="admin-side-link<?= $section === 'overview' ? ' is-active' : '' ?>" href="<?= $escape($adminUrl) ?>"<?= $section === 'overview' ? ' aria-current="page"' : '' ?>>
                    <span aria-hidden="true">◫</span> Visão geral
                </a>
                <a class="admin-side-link<?= $section === 'users' ? ' is-active' : '' ?>" href="<?= $escape($adminUrl . '?section=users') ?>"<?= $section === 'users' ? ' aria-current="page"' : '' ?>>
                    <span aria-hidden="true">♙</span> Usuários
                </a>
            </nav>
            <p class="admin-sidebar-note">Gerenciamento seguro de contas</p>
        </aside>

        <main class="admin-main">
            <div class="admin-page-heading">
                <div>
                    <p class="admin-eyebrow">GameHub / Administração</p>
                    <h1><?= $escape($sectionTitle) ?></h1>
                    <p class="admin-page-description">Gerencie contas sem exibir senhas ou informações de favoritos.</p>
                </div>
                <?php if ($section !== 'users'): ?>
                    <a class="admin-button" href="<?= $escape($adminUrl . '?section=users') ?>">Gerenciar usuários <span aria-hidden="true">→</span></a>
                <?php endif; ?>
            </div>

            <?php if (is_array($flash) && isset($flash['message'])): ?>
                <p class="admin-notice <?= ($flash['type'] ?? '') === 'success' ? 'is-success' : 'is-error' ?>" role="status"><?= $escape($flash['message']) ?></p>
            <?php endif; ?>

            <?php if ($loadError): ?>
                <section class="admin-panel">
                    <p class="admin-load-error">Não foi possível carregar os usuários. Verifique a conexão com o banco de dados e tente novamente.</p>
                </section>
            <?php elseif ($section === 'overview'): ?>
                <section class="admin-stat-grid" aria-label="Resumo de usuários">
                    <a class="admin-stat-card" href="<?= $escape($adminUrl . '?section=users') ?>">
                        <span class="admin-stat-icon" aria-hidden="true">♙</span>
                        <span class="admin-stat-label">Contas cadastradas</span>
                        <strong><?= (int) $totalUsers ?></strong>
                        <span class="admin-stat-foot">Acessar usuários <span aria-hidden="true">→</span></span>
                    </a>
                    <div class="admin-stat-card">
                        <span class="admin-stat-icon" aria-hidden="true">★</span>
                        <span class="admin-stat-label">Administrador</span>
                        <strong>ID 1</strong>
                        <span class="admin-stat-foot">Acesso administrativo</span>
                    </div>
                </section>

                <section class="admin-panel admin-welcome">
                    <div class="admin-panel-heading">
                        <div>
                            <h2>Gerenciamento de usuários</h2>
                            <p>Consulte, cadastre, atualize ou remova contas do GameHub.</p>
                        </div>
                    </div>
                    <a class="admin-shortcut" href="<?= $escape($adminUrl . '?section=users') ?>">
                        <span>Abrir lista de usuários</span><span aria-hidden="true">→</span>
                    </a>
                </section>
            <?php else: ?>
                <section class="admin-panel">
                    <div class="admin-panel-heading admin-toolbar">
                        <div>
                            <h2>Contas cadastradas</h2>
                            <p><?= (int) $matchingUsers ?> usuário(s) encontrado(s). Senhas e favoritos não são exibidos.</p>
                        </div>
                        <form class="admin-search" action="<?= $escape($adminUrl) ?>" method="get">
                            <input type="hidden" name="section" value="users">
                            <label class="sr-only" for="user-search">Buscar usuários</label>
                            <input id="user-search" name="q" type="search" maxlength="100" value="<?= $escape($search) ?>" placeholder="Buscar por nome ou e-mail">
                            <button class="admin-button secondary" type="submit">Buscar</button>
                        </form>
                    </div>

                    <div class="admin-table-wrap">
                        <table class="admin-table">
                            <thead><tr><th>ID</th><th>Nome</th><th>E-mail</th><th>Ações</th></tr></thead>
                            <tbody>
                                <?php if ($userRows === []): ?>
                                    <tr><td class="admin-empty" colspan="4">Nenhum usuário encontrado.</td></tr>
                                <?php endif; ?>
                                <?php foreach ($userRows as $user): ?>
                                    <?php $userId = (int) $user['id']; ?>
                                    <tr>
                                        <td><span class="admin-user-id">#<?= $userId ?></span><?php if ($userId === 1): ?><span class="admin-badge">Administrador</span><?php endif; ?></td>
                                        <td><?= $escape($user['nome']) ?></td>
                                        <td><?= $escape($user['email']) ?></td>
                                        <td class="admin-row-actions">
                                            <details class="admin-edit-details">
                                                <summary>Editar</summary>
                                                <form class="admin-edit-form" action="<?= $escape($adminUrl) ?>" method="post">
                                                    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                                                    <input type="hidden" name="action" value="update">
                                                    <input type="hidden" name="user_id" value="<?= $userId ?>">
                                                    <label>Nome<input name="nome" type="text" maxlength="120" value="<?= $escape($user['nome']) ?>" required></label>
                                                    <label>E-mail<input name="email" type="email" maxlength="254" value="<?= $escape($user['email']) ?>" required></label>
                                                    <button class="admin-button" type="submit">Salvar alterações</button>
                                                </form>
                                            </details>
                                            <?php if ($userId !== 1): ?>
                                                <form action="<?= $escape($adminUrl) ?>" method="post" onsubmit="return confirm('Excluir esta conta? Os favoritos vinculados também serão removidos pelo banco de dados.');">
                                                    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="user_id" value="<?= $userId ?>">
                                                    <button class="admin-danger-button" type="submit">Excluir</button>
                                                </form>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php if ($totalPages > 1): ?>
                        <nav class="admin-pagination" aria-label="Paginação de usuários">
                            <?php if ($page > 1): ?>
                                <a href="<?= $escape($adminUrl . '?' . http_build_query(['section' => 'users', 'q' => $search, 'page' => $page - 1])) ?>">← Anterior</a>
                            <?php endif; ?>
                            <span>Página <?= (int) $page ?> de <?= (int) $totalPages ?></span>
                            <?php if ($page < $totalPages): ?>
                                <a href="<?= $escape($adminUrl . '?' . http_build_query(['section' => 'users', 'q' => $search, 'page' => $page + 1])) ?>">Próxima →</a>
                            <?php endif; ?>
                        </nav>
                    <?php endif; ?>
                </section>

                <section class="admin-panel admin-form-panel">
                    <div class="admin-panel-heading">
                        <div><h2>Cadastrar usuário</h2><p>A senha é armazenada com hash e nunca aparece na lista.</p></div>
                    </div>
                    <form class="admin-create-form" action="<?= $escape($adminUrl) ?>" method="post">
                        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                        <input type="hidden" name="action" value="create">
                        <label>Nome<input name="nome" type="text" maxlength="120" autocomplete="name" required></label>
                        <label>E-mail<input name="email" type="email" maxlength="254" autocomplete="email" required></label>
                        <label>Senha inicial<input name="senha" type="password" minlength="8" maxlength="72" autocomplete="new-password" required></label>
                        <button class="admin-button" type="submit">Cadastrar usuário</button>
                    </form>
                </section>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>
