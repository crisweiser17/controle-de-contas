<?php
require_once 'models/Account.php';
require_once 'models/Category.php';
require_once 'classes/DataExporter.php';

$pageTitle = 'Relatórios - ' . APP_NAME;

// Instanciar modelos
$accountModel = new Account();
$categoryModel = new Category();
$exporter = new DataExporter();

// Parâmetros de filtro
$startDate = $_GET['start_date'] ?? date('Y-m-01'); // Primeiro dia do mês atual
$endDate = $_GET['end_date'] ?? date('Y-m-t'); // Último dia do mês atual
$categoryId = $_GET['category_id'] ?? '';
$status = $_GET['status'] ?? '';

// Buscar dados para relatórios
$categories = $categoryModel->getForSelect();
$categoryStats = $categoryModel->getStatsByPeriod($startDate, $endDate);
$accountStats = $accountModel->getStatsByPeriod($startDate, $endDate);

// Processar exportação
if (isset($_GET['export'])) {
    $exportType = $_GET['export'];
    $filters = [
        'start_date' => $startDate,
        'end_date' => $endDate,
        'category_id' => $categoryId,
        'status' => $status
    ];
    
    switch ($exportType) {
        case 'csv':
            $exporter->exportAccountsToCSV($filters);
            exit;
        case 'pdf':
            $exporter->generateAccountReport($filters, 'pdf');
            exit;
        case 'html':
            $exporter->generateAccountReport($filters, 'html');
            exit;
    }
}
?>

<div class="max-w-7xl mx-auto">
    <!-- Cabeçalho -->
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">
                Relatórios
            </h1>
            <p class="text-gray-600 dark:text-gray-400">
                Análise e exportação de dados financeiros
            </p>
        </div>
    </div>

    <!-- Filtros -->
    <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-6 mb-6 dark:bg-slate-900 dark:border-gray-700">
        <form method="GET" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">
            <input type="hidden" name="page" value="reports">
            
            <div>
                <label for="start_date" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                    Data Inicial
                </label>
                <input type="date" 
                       id="start_date" 
                       name="start_date" 
                       value="<?= htmlspecialchars($startDate) ?>"
                       class="py-2 px-3 block w-full border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:ring-blue-500 dark:bg-slate-900 dark:border-gray-700 dark:text-gray-400">
            </div>
            
            <div>
                <label for="end_date" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                    Data Final
                </label>
                <input type="date" 
                       id="end_date" 
                       name="end_date" 
                       value="<?= htmlspecialchars($endDate) ?>"
                       class="py-2 px-3 block w-full border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:ring-blue-500 dark:bg-slate-900 dark:border-gray-700 dark:text-gray-400">
            </div>
            
            <div>
                <label for="category_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                    Categoria
                </label>
                <select id="category_id" 
                        name="category_id"
                        class="py-2 px-3 block w-full border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:ring-blue-500 dark:bg-slate-900 dark:border-gray-700 dark:text-gray-400">
                    <option value="">Todas as categorias</option>
                    <?php foreach ($categories as $category): ?>
                    <option value="<?= $category['id'] ?>" <?= $categoryId == $category['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($category['name']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div>
                <label for="status" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                    Status
                </label>
                <select id="status" 
                        name="status"
                        class="py-2 px-3 block w-full border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:ring-blue-500 dark:bg-slate-900 dark:border-gray-700 dark:text-gray-400">
                    <option value="">Todos os status</option>
                    <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>Pendente</option>
                    <option value="paid" <?= $status === 'paid' ? 'selected' : '' ?>>Pago</option>
                    <option value="overdue" <?= $status === 'overdue' ? 'selected' : '' ?>>Atrasado</option>
                </select>
            </div>
            
            <div class="flex items-end">
                <button type="submit" 
                        class="w-full py-2 px-3 inline-flex justify-center items-center gap-x-2 text-sm font-medium rounded-lg border border-transparent bg-blue-600 text-white hover:bg-blue-700">
                    <i class="fas fa-filter"></i>
                    Filtrar
                </button>
            </div>
        </form>
    </div>

    <!-- Estatísticas Gerais -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
        <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-6 dark:bg-slate-900 dark:border-gray-700">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <div class="w-8 h-8 bg-blue-100 rounded-lg flex items-center justify-center dark:bg-blue-900/20">
                        <i class="fas fa-receipt text-blue-600 dark:text-blue-400"></i>
                    </div>
                </div>
                <div class="ml-4">
                    <h3 class="text-sm font-medium text-gray-500 dark:text-gray-400">
                        Total de Contas
                    </h3>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white">
                        <?= $accountStats['total_count'] ?? 0 ?>
                    </p>
                </div>
            </div>
        </div>
        
        <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-6 dark:bg-slate-900 dark:border-gray-700">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <div class="w-8 h-8 bg-green-100 rounded-lg flex items-center justify-center dark:bg-green-900/20">
                        <i class="fas fa-check-circle text-green-600 dark:text-green-400"></i>
                    </div>
                </div>
                <div class="ml-4">
                    <h3 class="text-sm font-medium text-gray-500 dark:text-gray-400">
                        Contas Pagas
                    </h3>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white">
                        <?= formatCurrency($accountStats['paid_amount'] ?? 0) ?>
                    </p>
                </div>
            </div>
        </div>
        
        <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-6 dark:bg-slate-900 dark:border-gray-700">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <div class="w-8 h-8 bg-yellow-100 rounded-lg flex items-center justify-center dark:bg-yellow-900/20">
                        <i class="fas fa-clock text-yellow-600 dark:text-yellow-400"></i>
                    </div>
                </div>
                <div class="ml-4">
                    <h3 class="text-sm font-medium text-gray-500 dark:text-gray-400">
                        Contas Pendentes
                    </h3>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white">
                        <?= formatCurrency($accountStats['pending_amount'] ?? 0) ?>
                    </p>
                </div>
            </div>
        </div>
        
        <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-6 dark:bg-slate-900 dark:border-gray-700">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <div class="w-8 h-8 bg-red-100 rounded-lg flex items-center justify-center dark:bg-red-900/20">
                        <i class="fas fa-exclamation-triangle text-red-600 dark:text-red-400"></i>
                    </div>
                </div>
                <div class="ml-4">
                    <h3 class="text-sm font-medium text-gray-500 dark:text-gray-400">
                        Contas Atrasadas
                    </h3>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white">
                        <?= formatCurrency($accountStats['overdue_amount'] ?? 0) ?>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Fluxo de Caixa -->
    <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-6 mb-6 dark:bg-slate-900 dark:border-gray-700">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                    <i class="fas fa-chart-line mr-2"></i>
                    Fluxo de Caixa
                </h3>
                <p class="text-gray-600 dark:text-gray-400">
                    Análise de receitas e despesas por período
                </p>
            </div>
        </div>
        
        <!-- Abas de Período -->
        <div class="flex justify-center mb-8">
            <div class="inline-flex bg-gray-100 rounded-lg p-1 space-x-1">
                <a href="?page=cash_flow&period=30" 
                   class="group flex items-center px-6 py-3 rounded-md text-sm font-medium transition-all duration-200 bg-white text-blue-600 shadow-sm border border-blue-200 hover:bg-blue-50">
                    <i class="fas fa-calendar-alt mr-2 text-blue-500"></i>
                    <div class="text-left">
                        <div class="font-semibold">30 Dias</div>
                        <div class="text-xs text-blue-500">Próximo mês</div>
                    </div>
                </a>
                
                <a href="?page=cash_flow&period=60" 
                   class="group flex items-center px-6 py-3 rounded-md text-sm font-medium transition-all duration-200 text-gray-600 hover:text-gray-900 hover:bg-gray-50">
                    <i class="fas fa-calendar-week mr-2 text-green-500"></i>
                    <div class="text-left">
                        <div class="font-semibold">60 Dias</div>
                        <div class="text-xs text-gray-500">Próximos 2 meses</div>
                    </div>
                </a>
                
                <a href="?page=cash_flow&period=90" 
                   class="group flex items-center px-6 py-3 rounded-md text-sm font-medium transition-all duration-200 text-gray-600 hover:text-gray-900 hover:bg-gray-50">
                    <i class="fas fa-calendar mr-2 text-purple-500"></i>
                    <div class="text-left">
                        <div class="font-semibold">90 Dias</div>
                        <div class="text-xs text-gray-500">Próximos 3 meses</div>
                    </div>
                </a>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Relatório por Categoria -->
        <div class="bg-white border border-gray-200 rounded-xl shadow-sm dark:bg-slate-900 dark:border-gray-700">
            <div class="p-6 border-b border-gray-200 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                    Relatório por Categoria
                </h3>
            </div>
            <div class="p-6">
                <?php if (!empty($categoryStats)): ?>
                <div class="space-y-4">
                    <?php foreach ($categoryStats as $stat): ?>
                    <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg dark:bg-gray-800">
                        <div class="flex items-center gap-3">
                            <div class="w-4 h-4 rounded-full" style="background-color: <?= htmlspecialchars($stat['color']) ?>"></div>
                            <div>
                                <h4 class="font-medium text-gray-900 dark:text-white">
                                    <?= htmlspecialchars($stat['name']) ?>
                                </h4>
                                <p class="text-sm text-gray-600 dark:text-gray-400">
                                    <?= $stat['account_count'] ?> conta(s)
                                </p>
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="font-semibold text-gray-900 dark:text-white">
                                <?= formatCurrency($stat['total_amount']) ?>
                            </div>
                            <div class="text-sm text-gray-600 dark:text-gray-400">
                                Pendente: <?= formatCurrency($stat['pending_amount']) ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="text-center py-8">
                    <i class="fas fa-chart-pie text-4xl text-gray-300 dark:text-gray-600 mb-4"></i>
                    <p class="text-gray-600 dark:text-gray-400">
                        Nenhum dado encontrado para o período selecionado
                    </p>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Ações de Exportação -->
        <div class="bg-white border border-gray-200 rounded-xl shadow-sm dark:bg-slate-900 dark:border-gray-700">
            <div class="p-6 border-b border-gray-200 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                    Exportar Dados
                </h3>
            </div>
            <div class="p-6 space-y-4">
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 dark:bg-blue-900/20 dark:border-blue-800">
                    <h4 class="font-medium text-blue-900 dark:text-blue-300 mb-2">
                        <i class="fas fa-file-csv"></i>
                        Exportar para CSV
                    </h4>
                    <p class="text-sm text-blue-800 dark:text-blue-400 mb-3">
                        Baixe os dados em formato CSV para análise em planilhas
                    </p>
                    <a href="?page=reports&export=csv&<?= http_build_query($_GET) ?>" 
                       class="inline-flex items-center gap-2 text-sm font-medium text-blue-600 hover:text-blue-700 dark:text-blue-400 dark:hover:text-blue-300">
                        <i class="fas fa-download"></i>
                        Baixar CSV
                    </a>
                </div>
                
                <div class="bg-green-50 border border-green-200 rounded-lg p-4 dark:bg-green-900/20 dark:border-green-800">
                    <h4 class="font-medium text-green-900 dark:text-green-300 mb-2">
                        <i class="fas fa-file-pdf"></i>
                        Relatório em PDF
                    </h4>
                    <p class="text-sm text-green-800 dark:text-green-400 mb-3">
                        Gere um relatório completo em formato PDF
                    </p>
                    <a href="?page=reports&export=pdf&<?= http_build_query($_GET) ?>" 
                       class="inline-flex items-center gap-2 text-sm font-medium text-green-600 hover:text-green-700 dark:text-green-400 dark:hover:text-green-300">
                        <i class="fas fa-download"></i>
                        Gerar PDF
                    </a>
                </div>
                
                <div class="bg-purple-50 border border-purple-200 rounded-lg p-4 dark:bg-purple-900/20 dark:border-purple-800">
                    <h4 class="font-medium text-purple-900 dark:text-purple-300 mb-2">
                        <i class="fas fa-file-code"></i>
                        Relatório em HTML
                    </h4>
                    <p class="text-sm text-purple-800 dark:text-purple-400 mb-3">
                        Visualize o relatório diretamente no navegador
                    </p>
                    <a href="?page=reports&export=html&<?= http_build_query($_GET) ?>" 
                       target="_blank"
                       class="inline-flex items-center gap-2 text-sm font-medium text-purple-600 hover:text-purple-700 dark:text-purple-400 dark:hover:text-purple-300">
                        <i class="fas fa-external-link-alt"></i>
                        Visualizar HTML
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Atualizar filtros automaticamente quando as datas mudarem
document.getElementById('start_date').addEventListener('change', function() {
    if (this.value && document.getElementById('end_date').value) {
        this.form.submit();
    }
});

document.getElementById('end_date').addEventListener('change', function() {
    if (this.value && document.getElementById('start_date').value) {
        this.form.submit();
    }
});

// Validar datas
document.querySelector('form').addEventListener('submit', function(e) {
    const startDate = document.getElementById('start_date').value;
    const endDate = document.getElementById('end_date').value;
    
    if (startDate && endDate && startDate > endDate) {
        e.preventDefault();
        showAlert('error', 'A data inicial não pode ser maior que a data final');
    }
});
</script>