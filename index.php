<?php
/**
 * Arquivo principal da aplicação
 */

require_once 'config/config.php';

// Iniciar sessão
session_start();

// Roteamento simples
$page = $_GET['page'] ?? 'dashboard';
$action = $_GET['action'] ?? 'index';

// Páginas permitidas
$allowedPages = [
    'dashboard' => 'views/dashboard/index.php',
    'accounts' => 'views/accounts/index.php',
    'categories' => 'views/categories/index.php',
    'calendar' => 'views/calendar/index.php',
    'reports' => 'views/reports/index.php',
    'cash_flow' => 'views/cash_flow.php',
    'settings' => 'views/settings/index.php'
];

// Processar ações específicas
$action = $_GET['action'] ?? null;

// Roteamento para ações de contas
if ($page === 'accounts' && $action) {
    switch ($action) {
        case 'create':
        case 'edit':
        case 'form':
            $pageFile = 'views/accounts/form.php';
            break;
        case 'view':
            $pageFile = 'views/accounts/view.php';
            break;
        case 'export':
        case 'import':
        case 'mark_paid':
        case 'delete':
        case 'save':
            require_once 'controllers/AccountController.php';
            $controller = new AccountController();
            
            if ($action === 'export') {
                $controller->export();
            } elseif ($action === 'import') {
                $controller->import();
            } elseif ($action === 'save') {
                $controller->save();
            } elseif ($action === 'delete') {
                $controller->delete();
            }
            exit;
            break;
        default:
            $pageFile = $allowedPages[$page];
    }
} elseif ($page === 'settings' && $action) {
    // Roteamento para ações de configurações
    switch ($action) {
        case 'categories':
            $pageFile = 'views/settings/categories.php';
            break;
        case 'general':
        case 'backup':
        case 'notifications':
        case 'users':
        case 'about':
            // Páginas futuras de configurações
            $pageFile = 'views/settings/index.php';
            break;
        default:
            $pageFile = $allowedPages[$page];
    }
} else {
    $pageFile = $allowedPages[$page] ?? $allowedPages['dashboard'];
}

// Incluir o cabeçalho
include 'views/layout/header.php';

// Incluir a página solicitada
if (file_exists($pageFile)) {
    include $pageFile;
} else {
    include 'views/dashboard/index.php';
}

// Incluir o rodapé
include 'views/layout/footer.php';
?>