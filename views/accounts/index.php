<?php
$pageTitle = 'Contas - ' . APP_NAME;

// Incluir models necessários
require_once __DIR__ . '/../../models/Account.php';
require_once __DIR__ . '/../../models/Category.php';

$accountModel = new Account();
$categoryModel = new Category();

// Processar filtros
$filters = [
    'category_id' => $_GET['category'] ?? null,
    'status' => $_GET['status'] ?? null,
    'start_date' => $_GET['start_date'] ?? null,
    'end_date' => $_GET['end_date'] ?? null,
    'search' => $_GET['search'] ?? null,
    'account_type' => $_GET['account_type'] ?? null
];

// Filtros especiais
$specialFilter = $_GET['filter'] ?? null;
if ($specialFilter) {
    switch ($specialFilter) {
        case 'upcoming':
            $filters['start_date'] = date('Y-m-d');
            $filters['end_date'] = date('Y-m-d', strtotime('+7 days'));
            $filters['status'] = 'pending';
            break;
        case 'overdue':
            $filters['status'] = 'overdue';
            break;
        case 'paid_this_month':
            $filters['start_date'] = date('Y-m-01');
            $filters['end_date'] = date('Y-m-t');
            $filters['status'] = 'paid';
            break;
        case 'pending':
            $filters['status'] = 'pending';
            break;
    }
}

// Paginação
$page = max(1, intval($_GET['p'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

// Buscar contas
$accounts = $accountModel->getAll($filters);
$totalAccounts = $accountModel->count($filters);
$totalPages = ceil($totalAccounts / $limit);

// Buscar categorias para filtro
$categories = $categoryModel->getAll();
?>

<!-- Page Header -->
<div class="mb-8">
    <div class="sm:flex sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Contas</h1>
            <p class="mt-1 text-sm text-gray-500">Gerencie suas contas e pagamentos</p>
        </div>
        <div class="mt-4 sm:mt-0 flex space-x-3">
            <a href="?page=accounts&action=import" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                <i class="fas fa-upload mr-2"></i>
                Importar
            </a>
            <a href="?page=accounts&action=export" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                <i class="fas fa-download mr-2"></i>
                Exportar
            </a>
            <a href="?page=accounts&action=create" class="inline-flex items-center px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                <i class="fas fa-plus mr-2"></i>
                Nova Conta
            </a>
        </div>
    </div>
</div>

<!-- Tabs Navigation -->
<div class="mb-6">
    <div class="border-b border-gray-200">
        <nav class="-mb-px flex space-x-8" aria-label="Tabs">
            <?php 
            $currentTab = $filters['account_type'] ?? 'todas';
            $baseUrl = '?' . http_build_query(array_merge($_GET, ['page' => 'accounts']));
            ?>
            
            <!-- Todas as Contas -->
            <a href="<?= str_replace('&account_type=a_pagar', '', str_replace('&account_type=a_receber', '', $baseUrl)) ?>" 
               class="<?= $currentTab === 'todas' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' ?> whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm">
                <i class="fas fa-list mr-2"></i>
                Todas as Contas
                <?php
                // Contar todas as contas
                $allFilters = $filters;
                unset($allFilters['account_type']);
                $totalAll = $accountModel->count($allFilters);
                ?>
                <span class="<?= $currentTab === 'todas' ? 'bg-blue-100 text-blue-600' : 'bg-gray-100 text-gray-900' ?> ml-2 py-0.5 px-2.5 rounded-full text-xs font-medium">
                    <?= $totalAll ?>
                </span>
            </a>
            
            <!-- Contas a Receber -->
            <a href="<?= $baseUrl ?>&account_type=a_receber" 
               class="<?= $currentTab === 'a_receber' ? 'border-green-500 text-green-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' ?> whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm">
                <i class="fas fa-arrow-up mr-2"></i>
                A Receber
                <?php
                // Contar contas a receber
                $receberFilters = $filters;
                $receberFilters['account_type'] = 'a_receber';
                $totalReceber = $accountModel->count($receberFilters);
                ?>
                <span class="<?= $currentTab === 'a_receber' ? 'bg-green-100 text-green-600' : 'bg-gray-100 text-gray-900' ?> ml-2 py-0.5 px-2.5 rounded-full text-xs font-medium">
                    <?= $totalReceber ?>
                </span>
            </a>
            
            <!-- Contas a Pagar -->
            <a href="<?= $baseUrl ?>&account_type=a_pagar" 
               class="<?= $currentTab === 'a_pagar' ? 'border-red-500 text-red-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' ?> whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm">
                <i class="fas fa-arrow-down mr-2"></i>
                A Pagar
                <?php
                // Contar contas a pagar
                $pagarFilters = $filters;
                $pagarFilters['account_type'] = 'a_pagar';
                $totalPagar = $accountModel->count($pagarFilters);
                ?>
                <span class="<?= $currentTab === 'a_pagar' ? 'bg-red-100 text-red-600' : 'bg-gray-100 text-gray-900' ?> ml-2 py-0.5 px-2.5 rounded-full text-xs font-medium">
                    <?= $totalPagar ?>
                </span>
            </a>
        </nav>
    </div>
</div>

<!-- Filters -->
<div class="bg-white shadow rounded-lg mb-6">
    <div class="px-6 py-4 border-b border-gray-200">
        <h3 class="text-lg font-medium text-gray-900">Filtros</h3>
    </div>
    <form method="GET" class="p-6">
        <input type="hidden" name="page" value="accounts">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- Busca -->
            <div>
                <label for="search" class="block text-sm font-medium text-gray-700">Buscar</label>
                <input type="text" name="search" id="search" value="<?= htmlspecialchars($filters['search'] ?? '') ?>" placeholder="Título, descrição..." class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
            </div>
            
            <!-- Categoria -->
            <div>
                <label for="category" class="block text-sm font-medium text-gray-700">Categoria</label>
                <select name="category" id="category" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                    <option value="">Todas as categorias</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= $category['id'] ?>" <?= ($filters['category_id'] == $category['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($category['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <!-- Status -->
            <div>
                <label for="status" class="block text-sm font-medium text-gray-700">Status</label>
                <select name="status" id="status" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                    <option value="">Todos os status</option>
                    <option value="pending" <?= ($filters['status'] == 'pending') ? 'selected' : '' ?>>Pendente</option>
                    <option value="paid" <?= ($filters['status'] == 'paid') ? 'selected' : '' ?>>Pago</option>
                    <option value="overdue" <?= ($filters['status'] == 'overdue') ? 'selected' : '' ?>>Atrasado</option>
                    <option value="cancelled" <?= ($filters['status'] == 'cancelled') ? 'selected' : '' ?>>Cancelado</option>
                </select>
            </div>
            
            <!-- Data inicial -->
            <div>
                <label for="start_date" class="block text-sm font-medium text-gray-700">Data inicial</label>
                <input type="date" name="start_date" id="start_date" value="<?= htmlspecialchars($filters['start_date'] ?? '') ?>" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
            </div>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mt-4">
            <!-- Data final -->
            <div>
                <label for="end_date" class="block text-sm font-medium text-gray-700">Data final</label>
                <input type="date" name="end_date" id="end_date" value="<?= htmlspecialchars($filters['end_date'] ?? '') ?>" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
            </div>
            
            <!-- Botões -->
            <div class="flex items-end space-x-2">
                <button type="submit" class="inline-flex items-center px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                    <i class="fas fa-search mr-2"></i>
                    Filtrar
                </button>
                <a href="?page=accounts" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                    <i class="fas fa-times mr-2"></i>
                    Limpar
                </a>
            </div>
        </div>
    </form>
</div>

<!-- Results Summary -->
<div class="mb-4">
    <p class="text-sm text-gray-700">
        Mostrando <span class="font-medium"><?= min($offset + 1, $totalAccounts) ?></span> a 
        <span class="font-medium"><?= min($offset + $limit, $totalAccounts) ?></span> de 
        <span class="font-medium"><?= $totalAccounts ?></span> conta(s)
    </p>
</div>

<!-- Accounts Table -->
<div class="bg-white shadow overflow-hidden sm:rounded-lg">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Título</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tipo</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Vencimento</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Valor</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Recorrência</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Instâncias</th>
                    <th scope="col" class="px-6 py-3"></th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php foreach ($accounts as $account): ?>
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap"><?= htmlspecialchars($account['title']) ?></td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <?php if ($account['amount'] >= 0): ?>
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                    A Receber
                                </span>
                            <?php else: ?>
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">
                                    A Pagar
                                </span>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap"><?= htmlspecialchars($account['due_date']) ?></td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="<?= $account['amount'] >= 0 ? 'text-green-600 font-semibold' : 'text-red-600 font-semibold' ?>">
                                <?= formatCurrency($account['amount']) ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?= $account['status'] === 'paid' ? 'bg-green-100 text-green-800' : ($account['status'] === 'overdue' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800') ?>">
                                <?= getStatusText($account['status']) ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <?php if ($account['is_recurring'] || $account['parent_id']): ?>
                                <span class="bg-blue-100 text-blue-800 px-2 py-1 rounded-full text-xs">Recorrente</span>
                            <?php else: ?>
                                <span class="bg-gray-50 text-gray-500 px-2 py-1 rounded-full text-xs">Única</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <?php if ($account['is_recurring']): ?>
                                <?php
                                // Contar todas as instâncias (incluindo a conta pai)
                                $instanceCount = 1; // A conta pai é a primeira instância
                                foreach ($accounts as $a) {
                                    if ($a['parent_id'] == $account['id']) {
                                        $instanceCount++;
                                    }
                                }
                                ?>
                                <span class="text-xs text-blue-600">1/<?= $instanceCount ?></span>
                            <?php elseif ($account['parent_id']): ?>
                                <?php
                                // Calcular posição da instância (começando em 2, pois a conta pai é 1)
                                $parentInstances = [];
                                $totalInstances = 1; // Conta pai é a primeira
                                $currentPosition = 0;
                                
                                foreach ($accounts as $a) {
                                    if ($a['parent_id'] == $account['parent_id']) {
                                        $parentInstances[] = $a;
                                        $totalInstances++;
                                    }
                                }
                                
                                // Ordenar por data de vencimento para determinar a posição
                                usort($parentInstances, function($a, $b) {
                                    return strtotime($a['due_date']) - strtotime($b['due_date']);
                                });
                                
                                // Encontrar a posição atual (começando em 2)
                                for ($i = 0; $i < count($parentInstances); $i++) {
                                    if ($parentInstances[$i]['id'] == $account['id']) {
                                        $currentPosition = $i + 2; // +2 porque a conta pai é 1
                                        break;
                                    }
                                }
                                ?>
                                <span class="text-xs text-gray-500"><?= $currentPosition ?>/<?= $totalInstances ?></span>
                            <?php else: ?>
                                <span class="text-xs text-gray-400">-</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                            <a href="?page=accounts&action=view&id=<?= $account['id'] ?>" 
                               class="text-blue-600 hover:text-blue-900 mr-3" 
                               title="Ver detalhes">
                                <i class="fas fa-eye"></i>
                            </a>
                            <?php if (!empty($account['parent_id'])): ?>
                                <!-- Botão desabilitado para contas filhas -->
                                <span class="text-gray-400 mr-3 cursor-not-allowed" 
                                      title="Contas instância não podem ser editadas diretamente. Edite a conta pai.">
                                    <i class="fas fa-edit"></i>
                                </span>
                            <?php else: ?>
                                <a href="?page=accounts&action=form&id=<?= $account['id'] ?>" 
                                   class="text-green-600 hover:text-green-900 mr-3" 
                                   title="Editar conta">
                                    <i class="fas fa-edit"></i>
                                </a>
                            <?php endif; ?>
                            <a href="?page=accounts&action=deleteRecurring&id=<?= $account['id'] ?>" 
                               class="text-red-600 hover:text-red-900"
                               title="Excluir conta"
                               onclick="return confirm('Tem certeza que deseja excluir esta conta? <?= $account['parent_id'] || !empty($account['recurrence_type']) ? 'TODAS AS INSTÂNCIAS RECORRENTES SERÃO EXCLUÍDAS!' : '' ?>')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Pagination -->
<?php if ($totalPages > 1): ?>
<div class="bg-white px-4 py-3 flex items-center justify-between border-t border-gray-200 sm:px-6 mt-6">
    <div class="flex-1 flex justify-between sm:hidden">
        <?php if ($page > 1): ?>
            <a href="?<?= http_build_query(array_merge($_GET, ['p' => $page - 1])) ?>" class="relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                Anterior
            </a>
        <?php endif; ?>
        <?php if ($page < $totalPages): ?>
            <a href="?<?= http_build_query(array_merge($_GET, ['p' => $page + 1])) ?>" class="ml-3 relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                Próximo
            </a>
        <?php endif; ?>
    </div>
    <div class="hidden sm:flex-1 sm:flex sm:items-center sm:justify-between">
        <div>
            <p class="text-sm text-gray-700">
                Página <span class="font-medium"><?= $page ?></span> de <span class="font-medium"><?= $totalPages ?></span>
            </p>
        </div>
        <div>
            <nav class="relative z-0 inline-flex rounded-md shadow-sm -space-x-px" aria-label="Pagination">
                <?php if ($page > 1): ?>
                    <a href="?<?= http_build_query(array_merge($_GET, ['p' => $page - 1])) ?>" class="relative inline-flex items-center px-2 py-2 rounded-l-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                <?php endif; ?>
                
                <?php
                $startPage = max(1, $page - 2);
                $endPage = min($totalPages, $page + 2);
                
                for ($i = $startPage; $i <= $endPage; $i++):
                ?>
                    <a href="?<?= http_build_query(array_merge($_GET, ['p' => $i])) ?>" class="relative inline-flex items-center px-4 py-2 border border-gray-300 bg-white text-sm font-medium <?= $i === $page ? 'text-blue-600 bg-blue-50' : 'text-gray-700 hover:bg-gray-50' ?>">
                        <?= $i ?>
                    </a>
                <?php endfor; ?>
                
                <?php if ($page < $totalPages): ?>
                    <a href="?<?= http_build_query(array_merge($_GET, ['p' => $page + 1])) ?>" class="relative inline-flex items-center px-2 py-2 rounded-r-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50">
                        <i class="fas fa-chevron-right"></i>
                    </a>
                <?php endif; ?>
            </nav>
        </div>
    </div>
</div>
<?php endif; ?>