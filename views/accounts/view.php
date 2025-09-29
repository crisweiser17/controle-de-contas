<?php
require_once __DIR__ . '/../../models/Account.php';

$accountModel = new Account();
$accountId = isset($_GET['id']) ? intval($_GET['id']) : null;

$errorMessage = null;
$account = null;
if (!$accountId) {
    $errorMessage = 'ID da conta não fornecido';
} else {
    $account = $accountModel->getById($accountId);
    if (!$account) {
        $errorMessage = 'Conta não encontrada';
    }
}

// Buscar histórico da conta somente se a conta existir
$history = $account ? $accountModel->getHistory($accountId) : [];

// Buscar informações da instância se for conta recorrente
$instanceInfo = $account ? $accountModel->getInstanceNumber($accountId) : null;

// Buscar instâncias recorrentes se for uma conta pai recorrente
$recurringInstances = [];
if ($account && $account['is_recurring'] && !$account['parent_id']) {
    $recurringInstances = $accountModel->getRecurringInstances($accountId);
}

$pageTitle = ($account ? 'Visualizar Conta' : 'Conta não encontrada') . ' - ' . APP_NAME;
?>

<?php if ($errorMessage): ?>
<div class="max-w-3xl mx-auto bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-md mt-6">
  <div class="flex">
    <div class="flex-shrink-0">
      <i class="fas fa-exclamation-circle"></i>
    </div>
    <div class="ml-3">
      <h3 class="text-sm font-medium"><?= htmlspecialchars($errorMessage) ?></h3>
      <p class="mt-2 text-sm">Use o botão abaixo para voltar à lista de contas.</p>
      <a href="?page=accounts" class="mt-3 inline-flex items-center px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
        <i class="fas fa-arrow-left mr-2"></i>
        Voltar
      </a>
    </div>
  </div>
</div>
<?php else: ?>
<div class="max-w-4xl mx-auto">
    <!-- Cabeçalho -->
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">
                <?= htmlspecialchars($account['title']) ?>
            </h1>
            <p class="text-gray-600 dark:text-gray-400">
                Detalhes da conta
            </p>
        </div>
        <div class="flex gap-3">
            <a href="?page=accounts&action=form&id=<?= $account['id'] ?>" 
               class="py-2 px-3 inline-flex items-center gap-x-2 text-sm font-medium rounded-lg border border-gray-200 bg-white text-gray-800 shadow-sm hover:bg-gray-50 disabled:opacity-50 disabled:pointer-events-none dark:bg-slate-900 dark:border-gray-700 dark:text-white dark:hover:bg-gray-800">
                <i class="fas fa-edit"></i>
                Editar
            </a>
            <a href="?page=accounts" 
               class="py-2 px-3 inline-flex items-center gap-x-2 text-sm font-medium rounded-lg border border-gray-200 bg-white text-gray-800 shadow-sm hover:bg-gray-50 disabled:opacity-50 disabled:pointer-events-none dark:bg-slate-900 dark:border-gray-700 dark:text-white dark:hover:bg-gray-800">
                <i class="fas fa-arrow-left"></i>
                Voltar
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Informações Principais -->
        <div class="lg:col-span-2">
            <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-6 dark:bg-slate-900 dark:border-gray-700">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">
                    Informações da Conta
                </h2>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            Título
                        </label>
                        <p class="text-gray-900 dark:text-white">
                            <?= htmlspecialchars($account['title']) ?>
                        </p>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            Categoria
                        </label>
                        <p class="text-gray-900 dark:text-white">
                            <?= htmlspecialchars($account['category_name'] ?? 'Sem categoria') ?>
                        </p>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            Favorecido
                        </label>
                        <p class="text-gray-900 dark:text-white">
                            <?= htmlspecialchars($account['payee'] ?? '-') ?>
                        </p>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            Valor
                        </label>
                        <p class="text-lg font-semibold text-gray-900 dark:text-white">
                            <?= formatCurrency($account['amount']) ?>
                        </p>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            Vencimento
                        </label>
                        <p class="text-red-600 dark:text-red-400 font-semibold">
                            <?= formatDate($account['due_date']) ?>
                        </p>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            Status
                        </label>
                        <div>
                            <?= getStatusBadge($account['status']) ?>
                        </div>
                    </div>
                    
                    <?php if ($account['recurrence_type'] !== 'none' || $instanceInfo): ?>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            Recorrência
                        </label>
                        <div class="space-y-1">
                            <?php if ($account['recurrence_type'] !== 'none'): ?>
                            <p class="text-gray-900 dark:text-white">
                                <?= getRecurrenceText($account['recurrence_type'], $account['recurrence_interval']) ?>
                                <?php if ($account['recurrence_end_date']): ?>
                                    até <?= formatDate($account['recurrence_end_date']) ?>
                                <?php endif; ?>
                            </p>
                            <?php endif; ?>
                            
                            <?php if ($instanceInfo): ?>
                            <div class="flex items-center gap-2">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-400">
                                    <i class="fas fa-repeat mr-1"></i>
                                    Instância <?= $instanceInfo['current'] ?>/<?= $instanceInfo['total'] ?>
                                    <?php if ($instanceInfo['is_parent']): ?>
                                        (Conta Principal)
                                    <?php endif; ?>
                                </span>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($account['description']): ?>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            Descrição
                        </label>
                        <p class="text-gray-900 dark:text-white">
                            <?= nl2br(htmlspecialchars($account['description'])) ?>
                        </p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Ações Rápidas -->
        <div class="space-y-6">
            <!-- Status e Ações -->
            <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-6 dark:bg-slate-900 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">
                    Ações
                </h3>
                
                <div class="space-y-3">
                    <?php if ($account['status'] === 'pending'): ?>
                    <button onclick="markAsPaid(<?= $account['id'] ?>)" 
                            class="w-full py-2 px-3 inline-flex justify-center items-center gap-x-2 text-sm font-semibold rounded-lg border border-transparent bg-green-600 text-white hover:bg-green-700 disabled:opacity-50 disabled:pointer-events-none">
                        <i class="fas fa-check"></i>
                        Marcar como Pago
                    </button>
                    <?php endif; ?>
                    
                    <a href="?page=accounts&action=form&id=<?= $account['id'] ?>" 
                       class="w-full py-2 px-3 inline-flex justify-center items-center gap-x-2 text-sm font-medium rounded-lg border border-gray-200 bg-white text-gray-800 shadow-sm hover:bg-gray-50 disabled:opacity-50 disabled:pointer-events-none dark:bg-slate-900 dark:border-gray-700 dark:text-white dark:hover:bg-gray-800">
                        <i class="fas fa-edit"></i>
                        Editar Conta
                    </a>
                    
                    <button onclick="deleteAccount(<?= $account['id'] ?>)" 
                            class="w-full py-2 px-3 inline-flex justify-center items-center gap-x-2 text-sm font-medium rounded-lg border border-red-200 bg-white text-red-600 shadow-sm hover:bg-red-50 disabled:opacity-50 disabled:pointer-events-none dark:bg-slate-900 dark:border-red-700 dark:text-red-400 dark:hover:bg-red-900/20">
                        <i class="fas fa-trash"></i>
                        Excluir Conta
                    </button>
                </div>
            </div>

            <!-- Informações Adicionais -->
            <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-6 dark:bg-slate-900 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">
                    Informações
                </h3>
                
                <div class="space-y-3 text-sm">
                    <div class="flex justify-between">
                        <span class="text-gray-600 dark:text-gray-400">Criado em:</span>
                        <span class="text-gray-900 dark:text-white">
                            <?= formatDate($account['created_at']) ?>
                        </span>
                    </div>
                    
                    <?php if ($account['updated_at'] !== $account['created_at']): ?>
                    <div class="flex justify-between">
                        <span class="text-gray-600 dark:text-gray-400">Atualizado em:</span>
                        <span class="text-gray-900 dark:text-white">
                            <?= formatDate($account['updated_at']) ?>
                        </span>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($account['paid_date'])): ?>
                    <div class="flex justify-between">
                        <span class="text-gray-600 dark:text-gray-400">Pago em:</span>
                        <span class="text-gray-900 dark:text-white">
                            <?= formatDate($account['paid_date']) ?>
                        </span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Instâncias Recorrentes -->
    <?php if (!empty($recurringInstances)): ?>
    <div class="mt-8">
        <div class="bg-white border border-gray-200 rounded-xl shadow-sm dark:bg-slate-900 dark:border-gray-700">
            <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                    <i class="fas fa-repeat text-blue-600 mr-2"></i>
                    Instâncias Recorrentes
                </h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                    <?= count($recurringInstances) ?> instância(s) programada(s)
                </p>
            </div>
            
            <div class="p-6">
                <div class="grid gap-3">
                    <?php foreach ($recurringInstances as $instance): ?>
                    <div class="flex items-center justify-between p-3 bg-gray-50 dark:bg-slate-800 rounded-lg border border-gray-100 dark:border-gray-600">
                        <div class="flex items-center gap-3">
                            <div class="flex-shrink-0">
                                <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center dark:bg-blue-900/20">
                                    <i class="fas fa-calendar text-blue-600 text-xs dark:text-blue-400"></i>
                                </div>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-gray-900 dark:text-white">
                                    <?= formatDate($instance['due_date']) ?>
                                </p>
                                <?php if (!empty($instance['category_name'])): ?>
                                <p class="text-xs text-gray-500 dark:text-gray-400">
                                    <span class="inline-block w-2 h-2 rounded-full mr-1" style="background-color: <?= htmlspecialchars($instance['category_color'] ?? '#6B7280') ?>"></span>
                                    <?= htmlspecialchars($instance['category_name']) ?>
                                </p>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="text-right">
                            <p class="text-sm font-semibold text-gray-900 dark:text-white">
                                R$ <?= number_format($instance['amount'], 2, ',', '.') ?>
                            </p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                <?php if ($instance['paid_date']): ?>
                                    <span class="text-green-600 dark:text-green-400">
                                        <i class="fas fa-check-circle mr-1"></i>Pago
                                    </span>
                                <?php elseif (strtotime($instance['due_date']) < time()): ?>
                                    <span class="text-red-600 dark:text-red-400">
                                        <i class="fas fa-exclamation-circle mr-1"></i>Vencido
                                    </span>
                                <?php else: ?>
                                    <span class="text-yellow-600 dark:text-yellow-400">
                                        <i class="fas fa-clock mr-1"></i>Pendente
                                    </span>
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Histórico -->
    <?php if (!empty($history)): ?>
    <div class="mt-8">
        <div class="bg-white border border-gray-200 rounded-xl shadow-sm dark:bg-slate-900 dark:border-gray-700">
            <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                    Histórico de Alterações
                </h3>
            </div>
            
            <div class="p-6">
                <div class="space-y-4">
                    <?php foreach ($history as $entry): ?>
                    <div class="flex gap-4">
                        <div class="flex-shrink-0">
                            <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center dark:bg-blue-900/20">
                                <i class="fas fa-history text-blue-600 text-xs dark:text-blue-400"></i>
                            </div>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm text-gray-900 dark:text-white">
                                <?= htmlspecialchars($entry['description'] ?? $entry['action'] ?? 'Alteração registrada') ?>
                            </p>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                <?= formatDate($entry['created_at']) ?>
                            </p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<script>
function markAsPaid(accountId) {
    if (confirm('Tem certeza que deseja marcar esta conta como paga?')) {
        ajaxRequest('?page=accounts&action=mark_paid', 'POST', {id: accountId})
            .then(response => {
                if (response.success) {
                    showAlert('success', response.message);
                    setTimeout(() => {
                        window.location.reload();
                    }, 1000);
                } else {
                    showAlert('error', response.message);
                }
            })
            .catch(error => {
                showAlert('error', 'Erro ao marcar conta como paga');
            });
    }
}

function deleteAccount(accountId) {
    if (confirm('Tem certeza que deseja excluir esta conta? Esta ação não pode ser desfeita.')) {
        ajaxRequest('?page=accounts&action=delete', 'POST', {id: accountId})
            .then(response => {
                if (response.success) {
                    showAlert('success', response.message);
                    setTimeout(() => {
                        window.location.href = '?page=accounts';
                    }, 1000);
                } else {
                    showAlert('error', response.message);
                }
            })
            .catch(error => {
                showAlert('error', 'Erro ao excluir conta');
            });
    }
}
</script>

<?php
function getRecurrenceText($type, $interval) {
    switch ($type) {
        case 'daily':
            return $interval == 1 ? 'Diário' : "A cada {$interval} dias";
        case 'weekly':
            return $interval == 1 ? 'Semanal' : "A cada {$interval} semanas";
        case 'monthly':
            return $interval == 1 ? 'Mensal' : "A cada {$interval} meses";
        case 'yearly':
            return $interval == 1 ? 'Anual' : "A cada {$interval} anos";
        default:
            return 'Única';
    }
}
?>