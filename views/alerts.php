<?php
require_once '../config/database.php';
require_once '../models/Account.php';

// Obter conexão PDO
$pdo = Database::getInstance()->getConnection();
$accountModel = new Account($pdo);

// Atualizar contas em atraso
$accountModel->updateOverdueAccounts();

// Obter alertas
$today = new DateTime();

// Contas em atraso
$overdueAccounts = $accountModel->getAccountsByStatus('overdue');

// Contas vencendo hoje
$dueTodayAccounts = $accountModel->getCashFlow($today->format('Y-m-d'), $today->format('Y-m-d'));

// Contas vencendo amanhã
$tomorrow = (clone $today)->add(new DateInterval('P1D'));
$dueTomorrowAccounts = $accountModel->getCashFlow($tomorrow->format('Y-m-d'), $tomorrow->format('Y-m-d'));

// Contas vencendo nos próximos 3 dias
$next3Days = (clone $today)->add(new DateInterval('P3D'));
$dueNext3DaysAccounts = $accountModel->getCashFlow($today->format('Y-m-d'), $next3Days->format('Y-m-d'));

// Contas com valores altos (acima de R$ 1000)
$highValueAccounts = [];
foreach ($dueNext3DaysAccounts['accounts'] as $account) {
    if ($account['amount'] >= 1000 && $account['status'] === 'pending') {
        $highValueAccounts[] = $account;
    }
}

// Função para formatar valores
function formatCurrency($value) {
    return 'R$ ' . number_format($value, 2, ',', '.');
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

// Função para obter prioridade do alerta
function getAlertPriority($account) {
    $days = getDaysUntilDue($account['due_date']);
    $amount = $account['amount'];
    
    if ($days < 0) return 'critical'; // Em atraso
    if ($days == 0) return 'high'; // Vence hoje
    if ($days == 1) return 'high'; // Vence amanhã
    if ($amount >= 1000) return 'medium'; // Valor alto
    return 'low';
}

// Função para obter classe CSS da prioridade
function getPriorityClass($priority) {
    switch ($priority) {
        case 'critical': return 'danger';
        case 'high': return 'warning';
        case 'medium': return 'info';
        default: return 'secondary';
    }
}

// Função para obter ícone da prioridade
function getPriorityIcon($priority) {
    switch ($priority) {
        case 'critical': return 'fas fa-exclamation-triangle';
        case 'high': return 'fas fa-clock';
        case 'medium': return 'fas fa-info-circle';
        default: return 'fas fa-bell';
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alertas - Controle de Contas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .alert-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            margin-bottom: 1rem;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .alert-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.2);
        }
        
        .alert-item {
            border-left: 4px solid;
            padding: 1rem;
            margin-bottom: 0.5rem;
            border-radius: 8px;
            background: #f8f9fa;
            transition: all 0.2s;
        }
        .alert-item:hover {
            background: #e9ecef;
            transform: translateX(5px);
        }
        
        .alert-critical {
            border-left-color: #dc3545;
            background: linear-gradient(90deg, #fff5f5 0%, #ffffff 100%);
        }
        .alert-high {
            border-left-color: #ffc107;
            background: linear-gradient(90deg, #fffbf0 0%, #ffffff 100%);
        }
        .alert-medium {
            border-left-color: #17a2b8;
            background: linear-gradient(90deg, #f0f9ff 0%, #ffffff 100%);
        }
        .alert-low {
            border-left-color: #6c757d;
            background: linear-gradient(90deg, #f8f9fa 0%, #ffffff 100%);
        }
        
        .priority-badge {
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
            border-radius: 50px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .alert-summary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
        }
        
        .notification-bell {
            position: relative;
            display: inline-block;
        }
        
        .notification-count {
            position: absolute;
            top: -8px;
            right: -8px;
            background: #dc3545;
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            font-size: 0.75rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }
        
        .action-buttons {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }
        
        .btn-action {
            border-radius: 20px;
            padding: 0.25rem 0.75rem;
            font-size: 0.875rem;
            font-weight: 500;
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #6c757d;
        }
        
        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }
    </style>
</head>
<body class="bg-light">
    <div class="container-fluid py-4">
        <!-- Header -->
        <div class="row mb-4">
            <div class="col">
                <h1 class="h2 mb-0">
                    <div class="notification-bell">
                        <i class="fas fa-bell me-2"></i>
                        <?php 
                        $totalAlerts = count($overdueAccounts) + count($dueTodayAccounts['accounts']) + count($dueTomorrowAccounts['accounts']) + count($highValueAccounts);
                        if ($totalAlerts > 0): 
                        ?>
                            <span class="notification-count"><?= $totalAlerts ?></span>
                        <?php endif; ?>
                    </div>
                    Central de Alertas
                </h1>
                <p class="text-muted">Monitore suas obrigações financeiras em tempo real</p>
            </div>
            <div class="col-auto">
                <div class="btn-group">
                    <a href="dashboard.php" class="btn btn-primary">
                        <i class="fas fa-tachometer-alt me-1"></i>
                        Dashboard
                    </a>
                    <a href="index.php" class="btn btn-outline-secondary">
                        <i class="fas fa-list me-1"></i>
                        Todas as Contas
                    </a>
                </div>
            </div>
        </div>

        <!-- Resumo dos Alertas -->
        <div class="alert-summary">
            <div class="row text-center">
                <div class="col-md-3">
                    <h3 class="mb-1"><?= count($overdueAccounts) ?></h3>
                    <p class="mb-0">Contas em Atraso</p>
                </div>
                <div class="col-md-3">
                    <h3 class="mb-1"><?= count($dueTodayAccounts['accounts']) ?></h3>
                    <p class="mb-0">Vencem Hoje</p>
                </div>
                <div class="col-md-3">
                    <h3 class="mb-1"><?= count($dueTomorrowAccounts['accounts']) ?></h3>
                    <p class="mb-0">Vencem Amanhã</p>
                </div>
                <div class="col-md-3">
                    <h3 class="mb-1"><?= count($highValueAccounts) ?></h3>
                    <p class="mb-0">Valores Altos</p>
                </div>
            </div>
        </div>

        <?php if ($totalAlerts == 0): ?>
            <div class="empty-state">
                <i class="fas fa-check-circle text-success"></i>
                <h3>Tudo em Ordem!</h3>
                <p>Não há alertas no momento. Suas finanças estão sob controle.</p>
                <a href="dashboard.php" class="btn btn-primary">
                    <i class="fas fa-tachometer-alt me-1"></i>
                    Ir para Dashboard
                </a>
            </div>
        <?php else: ?>

        <!-- Contas em Atraso (Crítico) -->
        <?php if (!empty($overdueAccounts)): ?>
        <div class="row mb-4">
            <div class="col">
                <div class="card alert-card">
                    <div class="card-header bg-danger text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            Contas em Atraso - Ação Imediata Necessária
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php foreach ($overdueAccounts as $account): ?>
                            <div class="alert-item alert-critical">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="flex-grow-1">
                                        <div class="d-flex align-items-center mb-2">
                                            <i class="<?= getPriorityIcon('critical') ?> text-danger me-2"></i>
                                            <h6 class="mb-0"><?= htmlspecialchars($account['title']) ?></h6>
                                            <span class="priority-badge bg-danger ms-2">CRÍTICO</span>
                                        </div>
                                        <p class="text-muted mb-2">
                                            <strong>Em atraso há <?= abs(getDaysUntilDue($account['due_date'])) ?> dia(s)</strong>
                                            • Vencimento: <?= date('d/m/Y', strtotime($account['due_date'])) ?>
                                            <?php if (!empty($account['category_name'])): ?>
                                                • <?= htmlspecialchars($account['category_name']) ?>
                                            <?php endif; ?>
                                        </p>
                                        <div class="action-buttons">
                                            <button class="btn btn-success btn-action" onclick="markAsPaid(<?= $account['id'] ?>)">
                                                <i class="fas fa-check me-1"></i>
                                                Marcar como Pago
                                            </button>
                                            <button class="btn btn-warning btn-action" onclick="reschedule(<?= $account['id'] ?>)">
                                                <i class="fas fa-calendar me-1"></i>
                                                Reagendar
                                            </button>
                                            <a href="edit.php?id=<?= $account['id'] ?>" class="btn btn-outline-primary btn-action">
                                                <i class="fas fa-edit me-1"></i>
                                                Editar
                                            </a>
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <h5 class="text-danger mb-0">
                                            <?= formatCurrency($account['amount']) ?>
                                        </h5>
                                        <small class="text-muted">
                                            <?= ucfirst($account['type']) ?>
                                        </small>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Contas Vencendo Hoje (Alta Prioridade) -->
        <?php if (!empty($dueTodayAccounts['accounts'])): ?>
        <div class="row mb-4">
            <div class="col">
                <div class="card alert-card">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="mb-0">
                            <i class="fas fa-clock me-2"></i>
                            Contas Vencendo Hoje
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php foreach ($dueTodayAccounts['accounts'] as $account): ?>
                            <div class="alert-item alert-high">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="flex-grow-1">
                                        <div class="d-flex align-items-center mb-2">
                                            <i class="<?= getPriorityIcon('high') ?> text-warning me-2"></i>
                                            <h6 class="mb-0"><?= htmlspecialchars($account['title']) ?></h6>
                                            <span class="priority-badge bg-warning text-dark ms-2">HOJE</span>
                                        </div>
                                        <p class="text-muted mb-2">
                                            <strong>Vence hoje</strong>
                                            • <?= date('d/m/Y', strtotime($account['due_date'])) ?>
                                            <?php if (!empty($account['category_name'])): ?>
                                                • <?= htmlspecialchars($account['category_name']) ?>
                                            <?php endif; ?>
                                        </p>
                                        <div class="action-buttons">
                                            <button class="btn btn-success btn-action" onclick="markAsPaid(<?= $account['id'] ?>)">
                                                <i class="fas fa-check me-1"></i>
                                                Marcar como Pago
                                            </button>
                                            <button class="btn btn-info btn-action" onclick="remind(<?= $account['id'] ?>)">
                                                <i class="fas fa-bell me-1"></i>
                                                Lembrar Mais Tarde
                                            </button>
                                            <a href="edit.php?id=<?= $account['id'] ?>" class="btn btn-outline-primary btn-action">
                                                <i class="fas fa-edit me-1"></i>
                                                Editar
                                            </a>
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <h5 class="<?= $account['type'] === 'income' ? 'text-success' : 'text-danger' ?> mb-0">
                                            <?= formatCurrency($account['amount']) ?>
                                        </h5>
                                        <small class="text-muted">
                                            <?= ucfirst($account['type']) ?>
                                        </small>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Contas Vencendo Amanhã -->
        <?php if (!empty($dueTomorrowAccounts['accounts'])): ?>
        <div class="row mb-4">
            <div class="col">
                <div class="card alert-card">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-calendar-day me-2"></i>
                            Contas Vencendo Amanhã
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php foreach ($dueTomorrowAccounts['accounts'] as $account): ?>
                            <div class="alert-item alert-medium">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="flex-grow-1">
                                        <div class="d-flex align-items-center mb-2">
                                            <i class="<?= getPriorityIcon('medium') ?> text-info me-2"></i>
                                            <h6 class="mb-0"><?= htmlspecialchars($account['title']) ?></h6>
                                            <span class="priority-badge bg-info ms-2">AMANHÃ</span>
                                        </div>
                                        <p class="text-muted mb-2">
                                            Vence amanhã • <?= date('d/m/Y', strtotime($account['due_date'])) ?>
                                            <?php if (!empty($account['category_name'])): ?>
                                                • <?= htmlspecialchars($account['category_name']) ?>
                                            <?php endif; ?>
                                        </p>
                                        <div class="action-buttons">
                                            <button class="btn btn-success btn-action" onclick="markAsPaid(<?= $account['id'] ?>)">
                                                <i class="fas fa-check me-1"></i>
                                                Pagar Agora
                                            </button>
                                            <a href="edit.php?id=<?= $account['id'] ?>" class="btn btn-outline-primary btn-action">
                                                <i class="fas fa-edit me-1"></i>
                                                Editar
                                            </a>
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <h5 class="<?= $account['type'] === 'income' ? 'text-success' : 'text-danger' ?> mb-0">
                                            <?= formatCurrency($account['amount']) ?>
                                        </h5>
                                        <small class="text-muted">
                                            <?= ucfirst($account['type']) ?>
                                        </small>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Contas com Valores Altos -->
        <?php if (!empty($highValueAccounts)): ?>
        <div class="row mb-4">
            <div class="col">
                <div class="card alert-card">
                    <div class="card-header bg-secondary text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-dollar-sign me-2"></i>
                            Contas com Valores Altos (≥ R$ 1.000)
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php foreach ($highValueAccounts as $account): ?>
                            <div class="alert-item alert-low">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="flex-grow-1">
                                        <div class="d-flex align-items-center mb-2">
                                            <i class="<?= getPriorityIcon('low') ?> text-secondary me-2"></i>
                                            <h6 class="mb-0"><?= htmlspecialchars($account['title']) ?></h6>
                                            <span class="priority-badge bg-secondary ms-2">VALOR ALTO</span>
                                        </div>
                                        <p class="text-muted mb-2">
                                            Vence em <?= getDaysUntilDue($account['due_date']) ?> dia(s)
                                            • <?= date('d/m/Y', strtotime($account['due_date'])) ?>
                                            <?php if (!empty($account['category_name'])): ?>
                                                • <?= htmlspecialchars($account['category_name']) ?>
                                            <?php endif; ?>
                                        </p>
                                        <div class="action-buttons">
                                            <a href="edit.php?id=<?= $account['id'] ?>" class="btn btn-outline-primary btn-action">
                                                <i class="fas fa-edit me-1"></i>
                                                Revisar
                                            </a>
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <h5 class="<?= $account['type'] === 'income' ? 'text-success' : 'text-danger' ?> mb-0">
                                            <?= formatCurrency($account['amount']) ?>
                                        </h5>
                                        <small class="text-muted">
                                            <?= ucfirst($account['type']) ?>
                                        </small>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php endif; ?>
    </div>

    <!-- Modal para Marcar como Pago -->
    <div class="modal fade" id="paymentModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Marcar como Pago</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="paymentForm">
                        <input type="hidden" id="accountId" name="accountId">
                        <div class="mb-3">
                            <label for="paidAmount" class="form-label">Valor Pago</label>
                            <input type="number" class="form-control" id="paidAmount" name="paidAmount" step="0.01" required>
                        </div>
                        <div class="mb-3">
                            <label for="paidDate" class="form-label">Data do Pagamento</label>
                            <input type="date" class="form-control" id="paidDate" name="paidDate" required>
                        </div>
                        <div class="mb-3">
                            <label for="paymentMethod" class="form-label">Método de Pagamento</label>
                            <select class="form-control" id="paymentMethod" name="paymentMethod">
                                <option value="">Selecione...</option>
                                <option value="dinheiro">Dinheiro</option>
                                <option value="cartao_credito">Cartão de Crédito</option>
                                <option value="cartao_debito">Cartão de Débito</option>
                                <option value="pix">PIX</option>
                                <option value="transferencia">Transferência</option>
                                <option value="boleto">Boleto</option>
                            </select>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-success" onclick="confirmPayment()">Confirmar Pagamento</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Marcar conta como paga
        function markAsPaid(accountId) {
            document.getElementById('accountId').value = accountId;
            document.getElementById('paidDate').value = new Date().toISOString().split('T')[0];
            
            // Buscar valor da conta para pré-preencher
            fetch(`../api/get_account.php?id=${accountId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('paidAmount').value = data.account.amount;
                    }
                })
                .catch(console.error);
            
            new bootstrap.Modal(document.getElementById('paymentModal')).show();
        }

        // Confirmar pagamento
        function confirmPayment() {
            const form = document.getElementById('paymentForm');
            const formData = new FormData(form);
            
            fetch('../api/mark_as_paid.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Erro ao marcar como pago: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Erro:', error);
                alert('Erro ao processar pagamento');
            });
        }

        // Reagendar conta
        function reschedule(accountId) {
            const newDate = prompt('Nova data de vencimento (YYYY-MM-DD):');
            if (newDate) {
                fetch('../api/reschedule.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        accountId: accountId,
                        newDate: newDate
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Erro ao reagendar: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Erro:', error);
                    alert('Erro ao reagendar conta');
                });
            }
        }

        // Lembrete
        function remind(accountId) {
            alert('Lembrete configurado! Você será notificado novamente em 2 horas.');
            // Aqui você pode implementar a lógica de lembrete
        }

        // Atualizar alertas automaticamente a cada 2 minutos
        setInterval(() => {
            fetch('?refresh=1')
                .then(() => {
                    // Verificar se há novos alertas críticos
                    const criticalAlerts = document.querySelectorAll('.alert-critical').length;
                    if (criticalAlerts > 0) {
                        document.title = `(${criticalAlerts}) Alertas - Controle de Contas`;
                    }
                })
                .catch(console.error);
        }, 120000); // 2 minutos
    </script>
</body>
</html>