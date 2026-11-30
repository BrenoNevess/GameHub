<?php
require_once __DIR__ . '/../Model/SessionManager.php';

SessionManager::start();
$basePath = str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/View/logout.php')));
$basePath = rtrim($basePath, '/');
if ($basePath === '/') {
    $basePath = '';
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST'
    || !SessionManager::hasValidCsrfToken($_POST['csrf_token'] ?? null)) {
    http_response_code(400);
    exit('Solicitação inválida.');
}

SessionManager::logout();
header('Location: ' . $basePath . '/index.php');
exit;
