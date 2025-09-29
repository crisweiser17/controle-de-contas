<?php
$pageTitle = 'Dashboard - ' . APP_NAME;

// Incluir models necessários
require_once __DIR__ . '/../../models/Account.php';
require_once __DIR__ . '/../../models/Category.php';

$accountModel = new Account();
$categoryModel = new Category();

// Obter estatísticas
$stats = $accountModel->getStats();
$upcomingAccounts = $accountModel->getUpcoming(7);
$overdueAccounts = $accountModel->getOverdue();
$categoryStats = $categoryModel->getStats();
?>

<!-- Page Header -->
<div class="mb-8">
    <div class="sm:flex sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Dashboard</h1>
            <p class="mt-1 text-sm text-gray-500">Visão geral das suas contas e finanças</p>
        </div>
        <div class="mt-4 sm:mt-0">
            <a href="?page=accounts&action=create" class="inline-flex items-center px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                <i class="fas fa-plus mr-2"></i>
                Nova Conta
            </a>
        </div>
    </div>
</div>

<!-- Stats Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <!-- Próximos 7 dias -->
    <div class="bg-white overflow-hidden shadow rounded-lg card-hover">
        <div class="p-5">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <div class="w-8 h-8 bg-blue-500 rounded-md flex items-center justify-center">
                        <i class="fas fa-calendar-week text-white text-sm"></i>
                    </div>
                </div>
                <div class="ml-5 w-0 flex-1">
                    <dl>
                        <dt class="text-sm font-medium text-gray-500 truncate">Próximos 7 dias</dt>
                        <dd class="flex items-baseline">
                            <div class="text-2xl font-semibold text-gray-900"><?= count($upcomingAccounts) ?></div>
                            <div class="ml-2 text-sm text-gray-600">
                                <?= formatCurrency($stats['upcoming_amount'] ?? 0) ?>
                            </div>
                        </dd>
                    </dl>
                </div>
            </div>
        </div>
        <div class="bg-gray-50 px-5 py-3">
            <div class="text-sm">
                <a href="?page=accounts&filter=upcoming" class="font-medium text-blue-600 hover:text-blue-500">
                    Ver todas <span class="sr-only">contas próximas</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Atrasadas -->
    <div class="bg-white overflow-hidden shadow rounded-lg card-hover">
        <div class="p-5">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <div class="w-8 h-8 bg-red-500 rounded-md flex items-center justify-center">
                        <i class="fas fa-exclamation-triangle text-white text-sm"></i>
                    </div>
                </div>
                <div class="ml-5 w-0 flex-1">
                    <dl>
                        <dt class="text-sm font-medium text-gray-500 truncate">Atrasadas</dt>
                        <dd class="flex items-baseline">
                            <div class="text-2xl font-semibold text-gray-900"><?= count($overdueAccounts) ?></div>
                            <div class="ml-2 text-sm text-gray-600">
                                <?= formatCurrency($stats['overdue_amount'] ?? 0) ?>
                            </div>
                        </dd>
                    </dl>
                </div>
            </div>
        </div>
        <div class="bg-gray-50 px-5 py-3">
            <div class="text-sm">
                <a href="?page=accounts&filter=overdue" class="font-medium text-red-600 hover:text-red-500">
                    Ver todas <span class="sr-only">contas atrasadas</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Pago este mês -->
    <div class="bg-white overflow-hidden shadow rounded-lg card-hover">
        <div class="p-5">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <div class="w-8 h-8 bg-green-500 rounded-md flex items-center justify-center">
                        <i class="fas fa-check-circle text-white text-sm"></i>
                    </div>
                </div>
                <div class="ml-5 w-0 flex-1">
                    <dl>
                        <dt class="text-sm font-medium text-gray-500 truncate">Pago este mês</dt>
                        <dd class="flex items-baseline">
                            <div class="text-2xl font-semibold text-gray-900"><?= $stats['paid_this_month_count'] ?? 0 ?></div>
                            <div class="ml-2 text-sm text-gray-600">
                                <?= formatCurrency($stats['paid_this_month_amount'] ?? 0) ?>
                            </div>
                        </dd>
                    </dl>
                </div>
            </div>
        </div>
        <div class="bg-gray-50 px-5 py-3">
            <div class="text-sm">
                <a href="?page=accounts&filter=paid_this_month" class="font-medium text-green-600 hover:text-green-500">
                    Ver todas <span class="sr-only">contas pagas</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Total pendente -->
    <div class="bg-white overflow-hidden shadow rounded-lg card-hover">
        <div class="p-5">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <div class="w-8 h-8 bg-yellow-500 rounded-md flex items-center justify-center">
                        <i class="fas fa-clock text-white text-sm"></i>
                    </div>
                </div>
                <div class="ml-5 w-0 flex-1">
                    <dl>
                        <dt class="text-sm font-medium text-gray-500 truncate">Total pendente</dt>
                        <dd class="flex items-baseline">
                            <div class="text-2xl font-semibold text-gray-900"><?= $stats['pending_count'] ?? 0 ?></div>
                            <div class="ml-2 text-sm text-gray-600">
                                <?= formatCurrency($stats['pending_amount'] ?? 0) ?>
                            </div>
                        </dd>
                    </dl>
                </div>
            </div>
        </div>
        <div class="bg-gray-50 px-5 py-3">
            <div class="text-sm">
                <a href="?page=accounts&filter=pending" class="font-medium text-yellow-600 hover:text-yellow-500">
                    Ver todas <span class="sr-only">contas pendentes</span>
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Content Grid -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
    <!-- Próximas Contas -->
    <div class="bg-white shadow rounded-lg">
        <div class="px-6 py-4 border-b border-gray-200">
            <h3 class="text-lg font-medium text-gray-900">Próximas Contas</h3>
            <p class="mt-1 text-sm text-gray-500">Contas que vencem nos próximos 7 dias</p>
        </div>
        <div class="divide-y divide-gray-200">
            <?php if (empty($upcomingAccounts)): ?>
                <div class="px-6 py-8 text-center">
                    <i class="fas fa-calendar-check text-gray-300 text-4xl mb-4"></i>
                    <p class="text-gray-500">Nenhuma conta vence nos próximos 7 dias</p>
                </div>
            <?php else: ?>
                <?php foreach ($upcomingAccounts as $account): ?>
                    <div class="px-6 py-4 hover:bg-gray-50">
                        <div class="flex items-center justify-between">
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0">
                                        <div class="w-2 h-2 bg-blue-400 rounded-full"></div>
                                    </div>
                                    <div class="ml-3">
                                        <p class="text-sm font-medium text-gray-900 truncate">
                                            <?= htmlspecialchars($account['title']) ?>
                                        </p>
                                        <p class="text-sm text-gray-500">
                                            <?= htmlspecialchars($account['category_name'] ?? 'Sem categoria') ?>
                                        </p>
                                    </div>
                                </div>
                            </div>
                            <div class="flex items-center space-x-4">
                                <div class="text-right">
                                    <p class="text-sm font-medium text-gray-900">
                                        <?= formatCurrency($account['amount']) ?>
                                    </p>
                                    <p class="text-sm text-gray-500">
                                        <?= formatDate($account['due_date']) ?>
                                    </p>
                                </div>
                                <div class="flex space-x-2">
                                    <button onclick="markAsPaid(<?= $account['id'] ?>)" class="text-green-600 hover:text-green-900" title="Marcar como pago">
                                        <i class="fas fa-check text-sm"></i>
                                    </button>
                                    <?php if (!empty($account['parent_id'])): ?>
                                        <span class="text-gray-400 cursor-not-allowed" title="Contas instância não podem ser editadas diretamente. Edite a conta pai.">
                                            <i class="fas fa-edit text-sm"></i>
                                        </span>
                                    <?php else: ?>
                                        <a href="?page=accounts&action=edit&id=<?= $account['id'] ?>" class="text-blue-600 hover:text-blue-900" title="Editar">
                                            <i class="fas fa-edit text-sm"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <?php if (!empty($upcomingAccounts)): ?>
            <div class="px-6 py-3 bg-gray-50 border-t border-gray-200">
                <a href="?page=accounts&filter=upcoming" class="text-sm font-medium text-blue-600 hover:text-blue-500">
                    Ver todas as próximas contas →
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Contas Atrasadas -->
    <div class="bg-white shadow rounded-lg">
        <div class="px-6 py-4 border-b border-gray-200">
            <h3 class="text-lg font-medium text-gray-900">Contas Atrasadas</h3>
            <p class="mt-1 text-sm text-gray-500">Contas que já passaram do vencimento</p>
        </div>
        <div class="divide-y divide-gray-200">
            <?php if (empty($overdueAccounts)): ?>
                <div class="px-6 py-8 text-center">
                    <i class="fas fa-smile text-green-300 text-4xl mb-4"></i>
                    <p class="text-gray-500">Parabéns! Nenhuma conta atrasada</p>
                </div>
            <?php else: ?>
                <?php foreach ($overdueAccounts as $account): ?>
                    <div class="px-6 py-4 hover:bg-red-50">
                        <div class="flex items-center justify-between">
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0">
                                        <div class="w-2 h-2 bg-red-400 rounded-full"></div>
                                    </div>
                                    <div class="ml-3">
                                        <p class="text-sm font-medium text-gray-900 truncate">
                                            <?= htmlspecialchars($account['title']) ?>
                                        </p>
                                        <p class="text-sm text-gray-500">
                                            <?= htmlspecialchars($account['category_name'] ?? 'Sem categoria') ?>
                                        </p>
                                    </div>
                                </div>
                            </div>
                            <div class="flex items-center space-x-4">
                                <div class="text-right">
                                    <p class="text-sm font-medium text-gray-900">
                                        <?= formatCurrency($account['amount']) ?>
                                    </p>
                                    <p class="text-sm text-red-600">
                                        <?= formatDate($account['due_date']) ?>
                                    </p>
                                </div>
                                <div class="flex space-x-2">
                                    <button onclick="markAsPaid(<?= $account['id'] ?>)" class="text-green-600 hover:text-green-900" title="Marcar como pago">
                                        <i class="fas fa-check text-sm"></i>
                                    </button>
                                    <?php if (!empty($account['parent_id'])): ?>
                                        <span class="text-gray-400 cursor-not-allowed" title="Contas instância não podem ser editadas diretamente. Edite a conta pai.">
                                            <i class="fas fa-edit text-sm"></i>
                                        </span>
                                    <?php else: ?>
                                        <a href="?page=accounts&action=edit&id=<?= $account['id'] ?>" class="text-blue-600 hover:text-blue-900" title="Editar">
                                            <i class="fas fa-edit text-sm"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <?php if (!empty($overdueAccounts)): ?>
            <div class="px-6 py-3 bg-gray-50 border-t border-gray-200">
                <a href="?page=accounts&filter=overdue" class="text-sm font-medium text-red-600 hover:text-red-500">
                    Ver todas as contas atrasadas →
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Categorias Overview -->
<?php if (!empty($categoryStats)): ?>
<div class="mt-8">
    <div class="bg-white shadow rounded-lg">
        <div class="px-6 py-4 border-b border-gray-200">
            <h3 class="text-lg font-medium text-gray-900">Resumo por Categoria</h3>
            <p class="mt-1 text-sm text-gray-500">Distribuição de contas pendentes por categoria</p>
        </div>
        <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <?php foreach ($categoryStats as $category): ?>
                    <div class="border border-gray-200 rounded-lg p-4 hover:bg-gray-50">
                        <div class="flex items-center justify-between">
                            <div>
                                <h4 class="text-sm font-medium text-gray-900">
                                    <?= htmlspecialchars($category['name']) ?>
                                </h4>
                                <p class="text-sm text-gray-500">
                                    <?= $category['pending_count'] ?> conta(s)
                                </p>
                            </div>
                            <div class="text-right">
                                <p class="text-sm font-medium text-gray-900">
                                    <?= formatCurrency($category['pending_amount']) ?>
                                </p>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>