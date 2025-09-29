<?php
require_once '../config/database.php';
require_once '../models/Account.php';

// Obter conexão PDO
$pdo = Database::getInstance()->getConnection();
$accountModel = new Account($pdo);

// Atualizar contas em atraso
$accountModel->updateOverdueAccounts();

// Obter dados para o dashboard
$today = new DateTime();
$next30Days = (clone $today)->add(new DateInterval('P30D'))->format('Y-m-d');

// Contas em atraso
$overdueAccounts = $accountModel->getAccountsByStatus('overdue', 10);

// Próximas contas a vencer (próximos 7 dias)
$upcomingAccounts = $accountModel->getCashFlow($today->format('Y-m-d'), (clone $today)->add(new DateInterval('P7D'))->format('Y-m-d'));

// Maiores obrigações dos próximos 30 dias
$biggestObligations = $accountModel->getCashFlow($today->format('Y-m-d'), $next30Days);
usort($biggestObligations['accounts'], function($a, $b) {
    return $b['amount'] <=> $a['amount'];
});
$biggestObligations['accounts'] = array_slice($biggestObligations['accounts'], 0, 10);

// Estatísticas gerais
$stats = $accountModel->getStats();

// Resumo mensal
$monthlySummary = $accountModel->getMonthlySummary();

// Função para formatar valores
function formatCurrency($value) {
    return 'R$ ' . number_format($value, 2, ',', '.');
}

// Função para obter classe CSS baseada no status
function getStatusClass($status) {
    switch ($status) {
        case 'paid': return 'success';
        case 'pending': return 'warning';
        case 'overdue': return 'danger';
        default: return 'secondary';
    }
}

// Função para calcular dias até vencimento
function getDaysUntilDue($dueDate) {
    $today = new DateTime();
    $due = new DateTime($dueDate);
    $diff = $today->diff($due);
    
    if ($due < $today) {
        return -$diff->days; // Negativo para contas em atraso
    }
    return $diff->days;
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Controle de Contas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .dashboard-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .dashboard-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.2);
        }
        
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .stat-card.income {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
        }
        .stat-card.expense {
            background: linear-gradient(135deg, #fc466b 0%, #3f5efb 100%);
        }
        .stat-card.overdue {
            background: linear-gradient(135deg, #ff6b6b 0%, #ee5a24 100%);
        }
        
        .account-item {
            border-left: 4px solid;
            padding: 1rem;
            margin-bottom: 0.5rem;
            border-radius: 8px;
            background: #f8f9fa;
            transition: all 0.2s;
        }
        .account-item:hover {
            background: #e9ecef;
            transform: translateX(5px);
        }
        .account-item.income { border-left-color: #28a745; }
        .account-item.expense { border-left-color: #dc3545; }
        .account-item.overdue { 
            border-left-color: #e74c3c;
            background: #fff5f5;
        }
        
        .priority-high { border-left-color: #e74c3c !important; }
        .priority-medium { border-left-color: #f39c12 !important; }
        .priority-low { border-left-color: #27ae60 !important; }
        
        .quick-action-btn {
            border-radius: 50px;
            padding: 0.5rem 1.5rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .progress-ring {
            width: 120px;
            height: 120px;
        }
        
        .alert-urgent {
            border-left: 5px solid #e74c3c;
            background: linear-gradient(90deg, #fff5f5 0%, #ffffff 100%);
        }
        
        .metric-icon {
            font-size: 2.5rem;
            opacity: 0.8;
        }
    </style>
</head>
<body class="bg-light">
    <div class="container-fluid py-4">
        <!-- Header -->
        <div class="row mb-4">
            <div class="col">
                <h1 class="h2 mb-0">
                    <i class="fas fa-tachometer-alt me-2"></i>
                    Dashboard Financeiro
                </h1>
                <p class="text-muted">Visão geral das suas obrigações financeiras</p>
            </div>
            <div class="col-auto">
                <div class="btn-group">
                    <a href="cash_flow.php" class="btn btn-primary quick-action-btn">
                        <i class="fas fa-chart-line me-1"></i>
                        Fluxo de Caixa
                    </a>
                    <a href="index.php" class="btn btn-outline-secondary quick-action-btn">
                        <i class="fas fa-list me-1"></i>
                        Todas as Contas
                    </a>
                </div>
            </div>
        </div>

        <!-- Alertas Urgentes -->
        <?php if (!empty($overdueAccounts)): ?>
        <div class="row mb-4">
            <div class="col">
                <div class="alert alert-urgent" role="alert">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-exclamation-triangle fa-2x text-danger me-3"></i>
                        <div>
                            <h5 class="alert-heading mb-1">Atenção! Contas em Atraso</h5>
                            <p class="mb-0">
                                Você tem <strong><?= count($overdueAccounts) ?></strong> conta(s) em atraso. 
                                <a href="#overdue-section" class="alert-link">Clique aqui para revisar</a>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Cards de Estatísticas -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card dashboard-card stat-card">
                    <div class="card-body text-center">
                        <i class="fas fa-file-invoice-dollar metric-icon mb-3"></i>
                        <h3 class="mb-1"><?= $stats['total_accounts'] ?></h3>
                        <p class="mb-0">Total de Contas</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card dashboard-card stat-card income">
                    <div class="card-body text-center">
                        <i class="fas fa-arrow-up metric-icon mb-3"></i>
                        <h3 class="mb-1"><?= formatCurrency($monthlySummary['total_income']) ?></h3>
                        <p class="mb-0">Receitas do Mês</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card dashboard-card stat-card expense">
                    <div class="card-body text-center">
                        <i class="fas fa-arrow-down metric-icon mb-3"></i>
                        <h3 class="mb-1"><?= formatCurrency($monthlySummary['total_expenses']) ?></h3>
                        <p class="mb-0">Despesas do Mês</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card dashboard-card stat-card overdue">
                    <div class="card-body text-center">
                        <i class="fas fa-exclamation-circle metric-icon mb-3"></i>
                        <h3 class="mb-1"><?= count($overdueAccounts) ?></h3>
                        <p class="mb-0">Contas em Atraso</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Contas em Atraso -->
            <div class="col-md-6 mb-4">
                <div class="card dashboard-card" id="overdue-section">
                    <div class="card-header bg-danger text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            Contas em Atraso
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($overdueAccounts)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                                <p class="text-muted">Parabéns! Nenhuma conta em atraso.</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($overdueAccounts as $account): ?>
                                <div class="account-item overdue">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-1"><?= htmlspecialchars($account['title']) ?></h6>
                                            <small class="text-muted">
                                                Venceu há <?= abs(getDaysUntilDue($account['due_date'])) ?> dia(s)
                                            </small>
                                        </div>
                                        <div class="text-end">
                                            <strong class="text-danger">
                                                <?= formatCurrency($account['amount']) ?>
                                            </strong>
                                            <br>
                                            <small class="text-muted">
                                                <?= date('d/m/Y', strtotime($account['due_date'])) ?>
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Próximas a Vencer -->
            <div class="col-md-6 mb-4">
                <div class="card dashboard-card">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="mb-0">
                            <i class="fas fa-clock me-2"></i>
                            Próximas a Vencer (7 dias)
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($upcomingAccounts['accounts'])): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-calendar-check fa-3x text-success mb-3"></i>
                                <p class="text-muted">Nenhuma conta vencendo nos próximos 7 dias.</p>
                            </div>
                        <?php else: ?>
                            <?php foreach (array_slice($upcomingAccounts['accounts'], 0, 5) as $account): ?>
                                <div class="account-item <?= $account['type'] ?>">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-1"><?= htmlspecialchars($account['title']) ?></h6>
                                            <small class="text-muted">
                                                <?php 
                                                $days = getDaysUntilDue($account['due_date']);
                                                if ($days == 0) echo 'Vence hoje';
                                                elseif ($days == 1) echo 'Vence amanhã';
                                                else echo "Vence em {$days} dias";
                                                ?>
                                            </small>
                                        </div>
                                        <div class="text-end">
                                            <strong class="<?= $account['type'] === 'income' ? 'text-success' : 'text-danger' ?>">
                                                <?= formatCurrency($account['amount']) ?>
                                            </strong>
                                            <br>
                                            <small class="text-muted">
                                                <?= date('d/m/Y', strtotime($account['due_date'])) ?>
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Maiores Obrigações -->
        <div class="row">
            <div class="col">
                <div class="card dashboard-card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-chart-bar me-2"></i>
                            Maiores Obrigações (Próximos 30 dias)
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($biggestObligations['accounts'])): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                <p class="text-muted">Nenhuma obrigação encontrada para os próximos 30 dias.</p>
                            </div>
                        <?php else: ?>
                            <div class="row">
                                <?php foreach ($biggestObligations['accounts'] as $index => $account): ?>
                                    <div class="col-md-6 mb-3">
                                        <div class="account-item <?= $account['type'] ?> priority-<?= $index < 3 ? 'high' : ($index < 6 ? 'medium' : 'low') ?>">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div class="flex-grow-1">
                                                    <div class="d-flex align-items-center mb-1">
                                                        <span class="badge bg-secondary me-2">#<?= $index + 1 ?></span>
                                                        <h6 class="mb-0"><?= htmlspecialchars($account['title']) ?></h6>
                                                    </div>
                                                    <small class="text-muted">
                                                        <?= htmlspecialchars($account['category_name'] ?? 'Sem categoria') ?>
                                                        • <?= date('d/m/Y', strtotime($account['due_date'])) ?>
                                                        <?php if ($account['account_type'] === 'instance'): ?>
                                                            <span class="badge bg-info ms-1">Recorrente</span>
                                                        <?php endif; ?>
                                                    </small>
                                                </div>
                                                <div class="text-end">
                                                    <strong class="<?= $account['type'] === 'income' ? 'text-success' : 'text-danger' ?>">
                                                        <?= formatCurrency($account['amount']) ?>
                                                    </strong>
                                                    <br>
                                                    <span class="badge bg-<?= getStatusClass($account['status']) ?>">
                                                        <?= ucfirst($account['status']) ?>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Resumo Mensal -->
        <div class="row mt-4">
            <div class="col">
                <div class="card dashboard-card">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-calendar-alt me-2"></i>
                            Resumo do Mês Atual
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-md-3">
                                <h4 class="text-success"><?= formatCurrency($monthlySummary['total_income']) ?></h4>
                                <p class="text-muted">Receitas</p>
                            </div>
                            <div class="col-md-3">
                                <h4 class="text-danger"><?= formatCurrency($monthlySummary['total_expenses']) ?></h4>
                                <p class="text-muted">Despesas</p>
                            </div>
                            <div class="col-md-3">
                                <h4 class="<?= ($monthlySummary['total_income'] - $monthlySummary['total_expenses']) >= 0 ? 'text-success' : 'text-danger' ?>">
                                    <?= formatCurrency($monthlySummary['total_income'] - $monthlySummary['total_expenses']) ?>
                                </h4>
                                <p class="text-muted">Saldo</p>
                            </div>
                            <div class="col-md-3">
                                <h4 class="text-primary"><?= $monthlySummary['paid_count'] ?></h4>
                                <p class="text-muted">Contas Pagas</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Atualizar automaticamente a cada 5 minutos
        setInterval(() => {
            fetch('?refresh=1')
                .then(() => {
                    // Recarregar apenas se houver mudanças críticas
                    location.reload();
                })
                .catch(console.error);
        }, 300000); // 5 minutos

        // Animação suave para scroll até seção de contas em atraso
        document.querySelectorAll('a[href="#overdue-section"]').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                document.getElementById('overdue-section').scrollIntoView({
                    behavior: 'smooth'
                });
            });
        });
    </script>
</body>
</html>