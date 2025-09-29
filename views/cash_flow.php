<?php
/**
 * Página de Fluxo de Caixa
 */

require_once 'includes/functions.php';
require_once 'config/database.php';

// Conectar ao banco de dados
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Erro na conexão: " . $e->getMessage());
}

// Definir períodos disponíveis
$periods = [
    '30' => ['days' => 30, 'label' => '30 dias'],
    '60' => ['days' => 60, 'label' => '60 dias'],
    '90' => ['days' => 90, 'label' => '90 dias']
];

// Obter período selecionado
$selectedPeriod = $_GET['period'] ?? '30';
if (!isset($periods[$selectedPeriod])) {
    $selectedPeriod = '30';
}

$days = $periods[$selectedPeriod]['days'];

// Calcular datas
$startDate = date('Y-m-d');
$endDate = date('Y-m-d', strtotime("+{$days} days"));

// Buscar dados do fluxo de caixa
$query = "
    SELECT 
        a.*,
        c.name as category_name,
        c.color as category_color,
        CASE 
            WHEN a.parent_id IS NULL AND a.is_recurring = 1 THEN 'parent'
            WHEN a.parent_id IS NOT NULL THEN 'instance'
            ELSE 'single'
        END as account_type,
        CASE 
            WHEN a.amount >= 0 THEN 'income'
            ELSE 'expense'
        END as type
    FROM accounts a
    LEFT JOIN categories c ON a.category_id = c.id
    WHERE a.due_date BETWEEN ? AND ?
    AND a.status != 'cancelled'
    ORDER BY a.due_date ASC, a.amount DESC
";

$stmt = $pdo->prepare($query);
$stmt->execute([$startDate, $endDate]);
$accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Organizar dados por mês
$cashFlow = [];
$totals = ['total_income' => 0, 'total_expense' => 0, 'net_balance' => 0];

foreach ($accounts as $account) {
    $month = date('Y-m', strtotime($account['due_date']));
    
    if (!isset($cashFlow[$month])) {
        $cashFlow[$month] = [
            'income' => [],
            'expense' => [],
            'totals' => ['income' => 0, 'expense' => 0, 'balance' => 0]
        ];
    }
    
    if ($account['type'] === 'income') {
        $cashFlow[$month]['income'][] = $account;
        $cashFlow[$month]['totals']['income'] += $account['amount'];
        $totals['total_income'] += $account['amount'];
    } else {
        $cashFlow[$month]['expense'][] = $account;
        $cashFlow[$month]['totals']['expense'] += abs($account['amount']);
        $totals['total_expense'] += abs($account['amount']);
    }
}

// Calcular saldos
foreach ($cashFlow as &$month) {
    $month['totals']['balance'] = $month['totals']['income'] - $month['totals']['expense'];
}
$totals['net_balance'] = $totals['total_income'] - $totals['total_expense'];
$totals['net_flow'] = $totals['net_balance']; // Adicionar net_flow

// Calcular estatísticas adicionais
$totals['count_pending'] = 0;
$totals['count_paid'] = 0;
$totals['count_overdue'] = 0;
$totals['total_pending'] = 0;
$totals['total_paid'] = 0;
$totals['total_overdue'] = 0;

foreach ($accounts as $account) {
    switch ($account['status']) {
        case 'pending':
            $totals['count_pending']++;
            $totals['total_pending'] += abs($account['amount']);
            break;
        case 'paid':
            $totals['count_paid']++;
            $totals['total_paid'] += abs($account['amount']);
            break;
        case 'overdue':
            $totals['count_overdue']++;
            $totals['total_overdue'] += abs($account['amount']);
            break;
    }
}

$cashFlow['totals'] = $totals;
$cashFlow['accounts'] = $accounts; // Adicionar array de contas

// Função para obter classe CSS baseada no status
function getStatusClass($status) {
    switch ($status) {
        case 'paid': return 'bg-green-100 text-green-800';
        case 'pending': return 'bg-yellow-100 text-yellow-800';
        case 'overdue': return 'bg-red-100 text-red-800';
        default: return 'bg-gray-100 text-gray-800';
    }
}

// Função para obter ícone baseado no tipo
function getTypeIcon($type) {
    return $type === 'income' ? '↗️' : '↘️';
}
?>

<div class="max-w-7xl mx-auto px-4 py-6">
        <!-- Header -->
        <div class="mb-6">
            <div class="flex justify-between items-center mb-4">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900 flex items-center">
                        <i class="fas fa-chart-line mr-2"></i>
                        Fluxo de Caixa
                    </h1>
                    <p class="text-gray-600">Análise financeira para planejamento</p>
                </div>
                <div>
                    <a href="index.php" class="bg-white border border-gray-300 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-50 transition-colors">
                        <i class="fas fa-arrow-left mr-1"></i>
                        Voltar
                    </a>
                </div>
            </div>

            <!-- Período Tabs -->
            <div class="flex bg-gray-100 rounded-lg p-1 space-x-1">
                <?php foreach ($periods as $key => $period): ?>
                    <a class="flex-1 text-center px-4 py-2 rounded-md text-sm font-medium transition-all duration-200 <?= $selectedPeriod === $key ? 'bg-white text-blue-600 shadow-sm border border-blue-200' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-50' ?>" 
                       href="index.php?page=cash_flow&period=<?= $key ?>">
                        <?= $period['label'] ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Resumo Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="bg-white rounded-lg shadow-sm border-l-4 border-green-500 p-6 hover:shadow-md transition-shadow">
                <div class="flex justify-between items-center">
                    <div>
                        <h6 class="text-gray-600 text-sm font-medium mb-1">Receitas</h6>
                        <h4 class="text-2xl font-bold text-gray-900"><?= formatCurrency($cashFlow['totals']['total_income']) ?></h4>
                    </div>
                    <i class="fas fa-arrow-up text-3xl text-green-500 opacity-75"></i>
                </div>
            </div>
            <div class="bg-white rounded-lg shadow-sm border-l-4 border-red-500 p-6 hover:shadow-md transition-shadow">
                <div class="flex justify-between items-center">
                    <div>
                        <h6 class="text-gray-600 text-sm font-medium mb-1">Despesas</h6>
                        <h4 class="text-2xl font-bold text-gray-900"><?= formatCurrency($cashFlow['totals']['total_expense']) ?></h4>
                    </div>
                    <i class="fas fa-arrow-down text-3xl text-red-500 opacity-75"></i>
                </div>
            </div>
            <div class="bg-white rounded-lg shadow-sm border-l-4 border-blue-500 p-6 hover:shadow-md transition-shadow">
                <div class="flex justify-between items-center">
                    <div>
                        <h6 class="text-gray-600 text-sm font-medium mb-1">Saldo Líquido</h6>
                        <h4 class="text-2xl font-bold <?= $cashFlow['totals']['net_flow'] >= 0 ? 'text-green-600' : 'text-red-600' ?>">
                            <?= formatCurrency($cashFlow['totals']['net_flow']) ?>
                        </h4>
                    </div>
                    <i class="fas fa-balance-scale text-3xl text-blue-500 opacity-75"></i>
                </div>
            </div>
            <div class="bg-white rounded-lg shadow-sm border-l-4 border-gray-500 p-6 hover:shadow-md transition-shadow">
                <div class="flex justify-between items-center">
                    <div>
                        <h6 class="text-gray-600 text-sm font-medium mb-1">Total de Contas</h6>
                        <h4 class="text-2xl font-bold text-gray-900"><?= count($cashFlow['accounts']) ?></h4>
                        <small class="text-gray-500">
                            <?= $cashFlow['totals']['count_overdue'] ?> em atraso
                        </small>
                    </div>
                    <i class="fas fa-file-invoice text-3xl text-gray-500 opacity-75"></i>
                </div>
            </div>
        </div>

        <!-- Status Summary -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="bg-white rounded-lg shadow-sm border-l-4 border-yellow-500 p-6 hover:shadow-md transition-shadow">
                <div class="text-center">
                    <h5 class="text-yellow-600 font-medium mb-2">Pendentes</h5>
                    <h3 class="text-2xl font-bold text-gray-900"><?= formatCurrency($cashFlow['totals']['total_pending']) ?></h3>
                    <small class="text-gray-500"><?= $cashFlow['totals']['count_pending'] ?> contas</small>
                </div>
            </div>
            <div class="bg-white rounded-lg shadow-sm border-l-4 border-green-500 p-6 hover:shadow-md transition-shadow">
                <div class="text-center">
                    <h5 class="text-green-600 font-medium mb-2">Pagas</h5>
                    <h3 class="text-2xl font-bold text-gray-900"><?= formatCurrency($cashFlow['totals']['total_paid']) ?></h3>
                    <small class="text-gray-500"><?= $cashFlow['totals']['count_paid'] ?> contas</small>
                </div>
            </div>
            <div class="bg-white rounded-lg shadow-sm border-l-4 border-red-500 p-6 hover:shadow-md transition-shadow">
                <div class="text-center">
                    <h5 class="text-red-600 font-medium mb-2">Em Atraso</h5>
                    <h3 class="text-2xl font-bold text-gray-900"><?= formatCurrency($cashFlow['totals']['total_overdue']) ?></h3>
                    <small class="text-gray-500"><?= $cashFlow['totals']['count_overdue'] ?> contas</small>
                </div>
            </div>
        </div>

        <!-- Lista de Contas -->
        <div class="bg-white rounded-lg shadow-sm">
            <div class="border-b border-gray-200 px-6 py-4 flex justify-between items-center">
                <h5 class="text-lg font-semibold text-gray-900 flex items-center">
                    <i class="fas fa-list mr-2"></i>
                    Contas do Período (<?= date('d/m/Y', strtotime($startDate)) ?> - <?= date('d/m/Y', strtotime($endDate)) ?>)
                </h5>
                <div class="flex space-x-2">
                    <input type="radio" class="sr-only" name="filter" id="all" checked>
                    <label class="px-3 py-1 text-sm border border-gray-300 rounded-md cursor-pointer hover:bg-gray-50" for="all">Todas</label>
                    
                    <input type="radio" class="sr-only" name="filter" id="pending">
                    <label class="px-3 py-1 text-sm border border-yellow-300 text-yellow-700 rounded-md cursor-pointer hover:bg-yellow-50" for="pending">Pendentes</label>
                    
                    <input type="radio" class="sr-only" name="filter" id="overdue">
                    <label class="px-3 py-1 text-sm border border-red-300 text-red-700 rounded-md cursor-pointer hover:bg-red-50" for="overdue">Atrasadas</label>
                </div>
            </div>
            <div class="p-6">
                <?php if (empty($accounts)): ?>
                    <div class="text-center py-12">
                        <i class="fas fa-inbox text-5xl text-gray-400 mb-4"></i>
                        <p class="text-gray-500">Nenhuma conta encontrada para este período.</p>
                    </div>
                <?php else: ?>
                    <div class="space-y-6">
                        <?php 
                        // Agrupar por mês
                        $accountsByMonth = [];
                        foreach ($accounts as $account) {
                            $month = date('Y-m', strtotime($account['due_date']));
                            $accountsByMonth[$month][] = $account;
                        }
                        ?>
                        
                        <?php foreach ($accountsByMonth as $month => $monthAccounts): ?>
                            <div class="space-y-3">
                                <h6 class="text-gray-600 font-medium flex items-center">
                                    <i class="fas fa-calendar mr-2"></i>
                                    <?= date('F Y', strtotime($month . '-01')) ?>
                                </h6>
                                
                                <?php foreach ($monthAccounts as $account): ?>
                                    <div class="border-l-4 <?= $account['type'] === 'income' ? 'border-green-500 bg-green-50' : 'border-red-500 bg-red-50' ?> <?= $account['status'] === 'overdue' ? 'bg-red-100 border-red-600' : '' ?> rounded-lg p-4 account-item" 
                                         data-status="<?= $account['status'] ?>">
                                        <div class="grid grid-cols-1 md:grid-cols-6 gap-4 items-center">
                                            <div class="md:col-span-3">
                                                <div class="flex items-center">
                                                    <span class="mr-2 text-lg"><?= getTypeIcon($account['type']) ?></span>
                                                    <div>
                                                        <h6 class="font-medium text-gray-900 mb-1"><?= htmlspecialchars($account['title']) ?></h6>
                                                        <small class="text-gray-600">
                                                            <?= htmlspecialchars($account['category_name'] ?? 'Sem categoria') ?>
                                                            <?php if ($account['account_type'] === 'instance'): ?>
                                                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800 ml-1">Recorrente</span>
                                                            <?php endif; ?>
                                                        </small>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="text-center">
                                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium <?= getStatusClass($account['status']) ?>">
                                                    <?= ucfirst($account['status']) ?>
                                                </span>
                                            </div>
                                            <div class="text-center">
                                                <small class="text-gray-600">
                                                    <?= date('d/m/Y', strtotime($account['due_date'])) ?>
                                                </small>
                                            </div>
                                            <div class="text-right">
                                                <strong class="<?= $account['type'] === 'income' ? 'text-green-600' : 'text-red-600' ?> text-lg">
                                                    <?= formatCurrency($account['amount']) ?>
                                                </strong>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        // Filtros
        document.querySelectorAll('input[name="filter"]').forEach(radio => {
            radio.addEventListener('change', function() {
                const filter = this.id;
                const accounts = document.querySelectorAll('.account-item');
                
                accounts.forEach(account => {
                    if (filter === 'all') {
                        account.style.display = 'block';
                    } else {
                        account.style.display = account.dataset.status === filter ? 'block' : 'none';
                    }
                });
            });
        });

        // Atualizar automaticamente contas em atraso a cada 5 minutos
        setInterval(() => {
            fetch('?update_overdue=1')
                .then(() => {
                    // Recarregar página se houver mudanças significativas
                    location.reload();
                })
                .catch(console.error);
        }, 300000); // 5 minutos
    </script>
</div>