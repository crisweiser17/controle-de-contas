<?php
$pageTitle = ($action === 'create' ? 'Nova Conta' : 'Editar Conta') . ' - ' . APP_NAME;

// Incluir models necessários
require_once __DIR__ . '/../../models/Account.php';
require_once __DIR__ . '/../../models/Category.php';

$accountModel = new Account();
$categoryModel = new Category();

// Buscar categorias
$categories = $categoryModel->getAll();

// Se for edição, validar ID e buscar dados da conta antes de qualquer saída
$account = null;
$accountId = null;
$isEdit = ($action === 'edit' || $action === 'form');
$pageTitle = ($isEdit ? 'Editar Conta' : 'Nova Conta') . ' - ' . APP_NAME;
if ($isEdit) {
    $accountId = isset($_GET['id']) ? intval($_GET['id']) : null;
    if (!$accountId) {
        $_SESSION['error_message'] = 'ID da conta não foi fornecido.';
        $isEdit = false; // desabilita modo edição
    } else {
        $account = $accountModel->getById($accountId);
        if (!$account) {
            $_SESSION['error_message'] = 'Conta não encontrada.';
            $isEdit = false; // desabilita modo edição
        } elseif (!empty($account['parent_id'])) {
            // Impedir edição direta de contas filhas (instâncias recorrentes)
            $_SESSION['error_message'] = 'Contas instância não podem ser editadas diretamente. Edite a conta pai para propagar as alterações.';
            header('Location: ?page=accounts&action=view&id=' . $account['parent_id']);
            exit;
        }
    }
}

// Processamento do formulário movido para o controlador (AccountController::save)
// O formulário envia para ?page=accounts&action=save, evitando redirecionamentos após saída de cabeçalho.
$errors = $_SESSION['form_errors'] ?? [];

// Valores padrão para o formulário
$formData = $account ?? [
    'title' => '',
    'description' => '',
    'category_id' => '',
    'payee' => '',
    'amount' => 0,
    'due_date' => date('Y-m-d'),
    'status' => 'pending',
    'recurrence_type' => 'none',
    'recurrence_interval' => 1,
    'recurrence_end_date' => '',
    'adjust_business_day' => 0
];
// Se houver dados do formulário armazenados na sessão (após validação falhar), mescla-os
if (!empty($_SESSION['form_data'])) {
    $formData = array_merge($formData, $_SESSION['form_data']);
}
unset($_SESSION['form_errors'], $_SESSION['form_data']);

// Sobrescrever com dados do POST se houver erros
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($errors)) {
    $formData = array_merge($formData, $_POST);
}
?>

<!-- Page Header -->
<div class="mb-8">
    <div class="sm:flex sm:items-center sm:justify-between">
        <div>
            <nav class="flex" aria-label="Breadcrumb">
                <ol class="flex items-center space-x-4">
                    <li>
                        <a href="?page=accounts" class="text-gray-400 hover:text-gray-500">
                            <i class="fas fa-file-invoice-dollar"></i>
                            <span class="sr-only">Contas</span>
                        </a>
                    </li>
                    <li>
                        <div class="flex items-center">
                            <i class="fas fa-chevron-right text-gray-400 mx-2"></i>
                            <span class="text-sm font-medium text-gray-500">
                                <?= $isEdit ? 'Editar Conta' : 'Nova Conta' ?>
                            </span>
                        </div>
                    </li>
                </ol>
            </nav>
            <h1 class="mt-2 text-2xl font-bold text-gray-900">
                <?= $isEdit ? 'Editar Conta' : 'Nova Conta' ?>
            </h1>
            <p class="mt-1 text-sm text-gray-500">
                <?= $isEdit ? 'Atualize os dados da conta' : 'Preencha os dados para criar uma nova conta' ?>
            </p>
        </div>
        <div class="mt-4 sm:mt-0">
            <a href="?page=accounts" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                <i class="fas fa-arrow-left mr-2"></i>
                Voltar
            </a>
        </div>
    </div>
</div>

<!-- Errors -->
<?php if (!empty($errors)): ?>
    <div class="mb-6 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-md">
        <div class="flex">
            <div class="flex-shrink-0">
                <i class="fas fa-exclamation-circle"></i>
            </div>
            <div class="ml-3">
                <h3 class="text-sm font-medium">Corrija os seguintes erros:</h3>
                <ul class="mt-2 text-sm list-disc list-inside">
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Form -->
<form method="POST" action="?page=accounts&action=save" class="space-y-6" id="account-form">
<?php if ($accountId): ?>
    <input type="hidden" name="id" value="<?= (int)$accountId ?>">
<?php endif; ?>
    <div class="bg-white shadow rounded-lg">
        <div class="px-6 py-4 border-b border-gray-200">
            <h3 class="text-lg font-medium text-gray-900">Informações Básicas</h3>
        </div>
        <div class="p-6 space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Título -->
                <div>
                    <label for="title" class="block text-sm font-medium text-gray-700">
                        Título <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="title" id="title" required 
                           value="<?= htmlspecialchars($formData['title'] ?? '') ?>"
                           placeholder="Ex: Conta de luz, Salário, etc."
                           class="mt-1 block w-full px-3 py-3 bg-blue-50 border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>
                
                <!-- Categoria -->
                <div>
                    <label for="category_id" class="block text-sm font-medium text-gray-700">Categoria</label>
                    <select name="category_id" id="category_id" required 
                            class="mt-1 block w-full px-3 py-3 bg-blue-50 border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                        <option value="">Selecione uma categoria</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= $category['id'] ?>" 
                                    <?= ($formData['category_id'] == $category['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($category['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <!-- Descrição -->
            <div>
                <label for="description" class="block text-sm font-medium text-gray-700">Descrição</label>
                <textarea name="description" id="description" rows="3"
                              placeholder="Descrição adicional (opcional)"
                              class="mt-1 block w-full px-3 py-3 bg-blue-50 border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm"><?= htmlspecialchars($formData['description'] ?? '') ?></textarea>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Tipo de Conta -->
                <div>
                    <label for="account_type_select" class="block text-sm font-medium text-gray-700">
                        Tipo de Conta <span class="text-red-500">*</span>
                    </label>
                    <select name="account_type_select" id="account_type_select" required
                            class="mt-1 block w-full px-3 py-3 bg-blue-50 border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                            onchange="updateAmountField()">
                        <option value="">Selecione o tipo</option>
                        <option value="income" <?= (isset($formData['amount']) && is_numeric($formData['amount']) && $formData['amount'] > 0) ? 'selected' : '' ?>>
                            💰 A Receber (Receita)
                        </option>
                        <option value="expense" <?= (isset($formData['amount']) && is_numeric($formData['amount']) && $formData['amount'] < 0) ? 'selected' : '' ?>>
                            💸 A Pagar (Despesa)
                        </option>
                    </select>
                </div>
                
                <!-- Favorecido -->
                <div>
                    <label for="payee" class="block text-sm font-medium text-gray-700">Favorecido/Fornecedor</label>
                    <input type="text" name="payee" id="payee" 
                           value="<?= htmlspecialchars($formData['payee'] ?? '') ?>"
                           placeholder="Quem recebe o pagamento"
                           class="mt-1 block w-full px-3 py-3 bg-blue-50 border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>
            </div>
            
            <div class="grid grid-cols-1 gap-6">
                <!-- Valor -->
                <div>
                    <label for="amount" class="block text-sm font-medium text-gray-700">
                        Valor <span class="text-red-500">*</span>
                    </label>
                    <div class="mt-1 relative rounded-md shadow-sm">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <span class="text-gray-500 sm:text-sm">R$</span>
                        </div>
                        <input type="number" name="amount" id="amount" required step="0.01" min="0.01"
                               value="<?= $formData['amount'] ? htmlspecialchars(abs($formData['amount'])) : '' ?>"
                               placeholder="0.00"
                               class="pl-10 pr-3 py-3 block w-full bg-blue-50 border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                        <input type="hidden" name="amount_sign" id="amount_sign" value="<?= (is_numeric($formData['amount']) && $formData['amount'] < 0) ? '-1' : '1' ?>">
                    </div>
                    <p class="mt-1 text-xs text-gray-500">
                        Informe apenas o valor (sem sinal). O tipo da conta determinará se é receita ou despesa.
                    </p>
                </div>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Data de Vencimento -->
                <div>
                    <label for="due_date" class="block text-sm font-medium text-gray-700">
                        Data de Vencimento <span class="text-red-500">*</span>
                    </label>
                    <input type="date" name="due_date" id="due_date" required 
                           value="<?= htmlspecialchars($formData['due_date'] ?? '') ?>"
                           class="mt-1 block w-full px-3 py-3 bg-blue-50 border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>
                
                <!-- Status -->
                <div>
                    <label for="status" class="block text-sm font-medium text-gray-700">Status</label>
                    <select name="status" id="status" 
                            class="mt-1 block w-full px-3 py-3 bg-blue-50 border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                        <option value="pending" <?= ($formData['status'] === 'pending') ? 'selected' : '' ?>>Pendente</option>
                        <option value="paid" <?= ($formData['status'] === 'paid') ? 'selected' : '' ?>>Pago</option>
                        <option value="cancelled" <?= ($formData['status'] === 'cancelled') ? 'selected' : '' ?>>Cancelado</option>
                    </select>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Recorrência -->
    <div class="bg-white shadow rounded-lg">
        <div class="px-6 py-4 border-b border-gray-200">
            <h3 class="text-lg font-medium text-gray-900">Configurações de Recorrência</h3>
            <p class="mt-1 text-sm text-gray-500">Configure se esta conta se repete automaticamente</p>
        </div>
        <div class="p-6 space-y-6">
            <!-- Tipo de Recorrência -->
            <div>
                <label for="recurrence_type" class="block text-sm font-medium text-gray-700">Tipo de Recorrência</label>
                <select name="recurrence_type" id="recurrence_type" 
                            class="mt-1 block w-full px-3 py-3 bg-blue-50 border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                            onchange="toggleRecurrenceFields()">
                    <option value="none" <?= ($formData['recurrence_type'] === 'none') ? 'selected' : '' ?>>Não se repete</option>
                    <option value="weekly" <?= ($formData['recurrence_type'] === 'weekly') ? 'selected' : '' ?>>Semanal</option>
                    <option value="monthly" <?= ($formData['recurrence_type'] === 'monthly') ? 'selected' : '' ?>>Mensal</option>
                    <option value="yearly" <?= ($formData['recurrence_type'] === 'yearly') ? 'selected' : '' ?>>Anual</option>
                    <option value="custom" <?= ($formData['recurrence_type'] === 'custom') ? 'selected' : '' ?>>Personalizada</option>
                </select>
            </div>
            
            <!-- Campos de recorrência (mostrados condicionalmente) -->
            <div id="recurrence-fields" class="space-y-6" style="display: <?= ($formData['recurrence_type'] !== 'none') ? 'block' : 'none' ?>;">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Intervalo -->
                    <div id="interval-field" style="display: <?= ($formData['recurrence_type'] === 'custom') ? 'block' : 'none' ?>;">
                        <label for="recurrence_interval" class="block text sm font-medium text-gray-700">
                            Repetir a cada (dias)
                        </label>
                        <input type="number" name="recurrence_interval" id="recurrence_interval" min="1" 
                           value="<?= htmlspecialchars($formData['recurrence_interval'] ?? '1') ?>"
                           placeholder="1"
                           class="mt-1 block w-full px-3 py-3 bg-blue-50 border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                    </div>
                    
                    <!-- Número de repetições -->
                    <div id="repetitions-field">
                        <label for="recurrence_repetitions" class="block text-sm font-medium text-gray-700">
                            Quantas vezes repetir?
                        </label>
                        <input type="number" name="recurrence_repetitions" id="recurrence_repetitions" min="1" max="999"
                               value="<?= htmlspecialchars($formData['recurrence_repetitions'] ?? '') ?>"
                               placeholder="Ex: 12 (para 12 meses)"
                               class="mt-1 block w-full px-3 py-3 bg-blue-50 border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                        <p class="mt-1 text-xs text-gray-500">
                            Deixe em branco para repetir indefinidamente ou até a data de fim
                        </p>
                    </div>
                </div>
                
                <div class="grid grid-cols-1 gap-6">
                    <!-- Data de fim -->
                    <div>
                        <label for="recurrence_end_date" class="block text-sm font-medium text-gray-700">
                            Data de fim (opcional)
                        </label>
                        <input type="date" name="recurrence_end_date" id="recurrence_end_date" 
                               value="<?= htmlspecialchars($formData['recurrence_end_date'] ?? '') ?>"
                               class="mt-1 block w-full px-3 py-3 bg-blue-50 border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                        <p class="mt-1 text-xs text-gray-500">
                            Alternativa ao número de repetições. Se ambos forem especificados, o que ocorrer primeiro será usado.
                        </p>
                    </div>
                </div>
                
                <!-- Ajuste para dia útil -->
                <div class="flex items-center">
                    <input type="checkbox" name="adjust_business_day" id="adjust_business_day" value="1"
                           <?= $formData['adjust_business_day'] ? 'checked' : '' ?>
                           class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                    <label for="adjust_business_day" class="ml-2 block text-sm text-gray-900">
                        Ajustar para próximo dia útil se cair em fim de semana
                    </label>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Botões -->
    <div class="flex justify-end space-x-3">
        <a href="?page=accounts" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
            Cancelar
        </a>
        <button type="submit" class="inline-flex items-center px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
            <i class="fas fa-save mr-2"></i>
            <?= $isEdit ? 'Salvar Alterações' : 'Criar Conta' ?>
        </button>
    </div>
</form>

<script>
function toggleRecurrenceFields() {
    const recurrenceType = document.getElementById('recurrence_type').value;
    const recurrenceFields = document.getElementById('recurrence-fields');
    const intervalField = document.getElementById('interval-field');
    const repetitionsField = document.getElementById('repetitions-field');
    
    if (recurrenceType === 'none') {
        recurrenceFields.style.display = 'none';
    } else {
        recurrenceFields.style.display = 'block';
        
        // Mostrar campo de intervalo apenas para recorrência personalizada
        if (recurrenceType === 'custom') {
            intervalField.style.display = 'block';
        } else {
            intervalField.style.display = 'none';
        }
        
        // Mostrar campo de repetições para todos os tipos exceto 'none'
        repetitionsField.style.display = 'block';
    }
}

function updateAmountField() {
    const accountType = document.getElementById('account_type_select').value;
    const amountSignField = document.getElementById('amount_sign');
    
    if (accountType === 'income') {
        amountSignField.value = '1';
    } else if (accountType === 'expense') {
        amountSignField.value = '-1';
    }
}

// Validação do formulário
document.getElementById('account-form').addEventListener('submit', function(e) {
    const accountType = document.getElementById('account_type_select').value;
    const amount = document.getElementById('amount').value;
    const amountSign = document.getElementById('amount_sign').value;
    
    if (!accountType) {
        e.preventDefault();
        alert('Por favor, selecione o tipo de conta (A Receber ou A Pagar).');
        return;
    }
    
    // Criar um campo hidden para enviar o valor com sinal correto
    if (accountType && amount) {
        const finalAmount = parseFloat(amount) * parseInt(amountSign);
        
        // Criar campo hidden para o valor final
        const hiddenAmountField = document.createElement('input');
        hiddenAmountField.type = 'hidden';
        hiddenAmountField.name = 'final_amount';
        hiddenAmountField.value = finalAmount;
        this.appendChild(hiddenAmountField);
    }
    
    if (!validateForm('account-form')) {
        e.preventDefault();
        alert('Por favor, preencha todos os campos obrigatórios.');
    }
});

// Inicializar o campo de tipo baseado no valor atual (para edição)
document.addEventListener('DOMContentLoaded', function() {
    const amountField = document.getElementById('amount');
    const accountTypeField = document.getElementById('account_type_select');
    const amountSignField = document.getElementById('amount_sign');
    
    // Se estamos editando e há um valor, definir o tipo correto
    if (amountField.value && !accountTypeField.value) {
        const currentSign = amountSignField.value;
        if (currentSign === '1') {
            accountTypeField.value = 'income';
        } else if (currentSign === '-1') {
            accountTypeField.value = 'expense';
        }
    }
});
</script>