<?php
require_once __DIR__ . '/../../models/Account.php';
require_once __DIR__ . '/../../models/Category.php';

$accountModel = new Account();
$categoryModel = new Category();

// Buscar todas as contas para o calendário
$accounts = $accountModel->getAll();
// Filtrar para garantir que todas instâncias recorrentes (parent_id ou recorrência) sejam incluídas
$allAccounts = [];
foreach ($accounts as $account) {
    // Se for recorrente ou instância de recorrente, incluir
    if ($account['is_recurring'] || $account['parent_id']) {
        $allAccounts[] = $account;
    } else {
        $allAccounts[] = $account;
    }
}
$categories = $categoryModel->getAll();

$pageTitle = 'Calendário - ' . APP_NAME;

// Preparar dados para o FullCalendar
$calendarEvents = [];
foreach ($allAccounts as $account) {
    $color = '#3b82f6'; // Azul padrão
    // Definir cores baseadas no status
    switch ($account['status']) {
        case 'paid':
            $color = '#10b981'; // Verde
            break;
        case 'overdue':
            $color = '#ef4444'; // Vermelho
            break;
        case 'pending':
            if (isUpcoming($account['due_date'])) {
                $color = '#f59e0b'; // Amarelo para próximas
            } else {
                $color = '#3b82f6'; // Azul para pendentes normais
            }
            break;
    }
    // Exibir todas as instâncias recorrentes, inclusive as geradas automaticamente
    $calendarEvents[] = [
        'id' => $account['id'],
        'title' => $account['title'],
        'start' => $account['due_date'],
        'backgroundColor' => $color,
        'borderColor' => $color,
        'extendedProps' => [
            'amount' => $account['amount'],
            'status' => $account['status'],
            'category' => $account['category_name'] ?? 'Sem categoria',
            'payee' => $account['payee'] ?? '',
            'description' => $account['description'] ?? '',
            'recurrence_type' => $account['recurrence_type'] ?? 'none',
            'recurrence_interval' => $account['recurrence_interval'] ?? 1,
            'recurrence_end_date' => $account['recurrence_end_date'] ?? null,
            'parent_id' => $account['parent_id'] ?? null
        ]
    ];
}
?>

<div class="max-w-7xl mx-auto">
    <!-- Cabeçalho -->
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">
                Calendário de Contas
            </h1>
            <p class="text-gray-600 dark:text-gray-400">
                Visualize suas contas em formato de calendário
            </p>
        </div>
        <div class="flex gap-3">
            <a href="?page=accounts&action=form" 
               class="py-2 px-3 inline-flex items-center gap-x-2 text-sm font-semibold rounded-lg border border-transparent bg-blue-600 text-white hover:bg-blue-700 disabled:opacity-50 disabled:pointer-events-none">
                <i class="fas fa-plus"></i>
                Nova Conta
            </a>
        </div>
    </div>

    <!-- Filtros -->
    <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-4 mb-6 dark:bg-slate-900 dark:border-gray-700">
        <div class="flex flex-wrap items-center gap-4">
            <div class="flex items-center gap-2">
                <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                    Categoria:
                </label>
                <select id="categoryFilter" class="py-1 px-2 text-sm border border-gray-200 rounded-lg dark:bg-slate-800 dark:border-gray-700 dark:text-white">
                    <option value="">Todas</option>
                    <?php foreach ($categories as $category): ?>
                    <option value="<?= $category['id'] ?>"><?= htmlspecialchars($category['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="flex items-center gap-2">
                <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                    Status:
                </label>
                <select id="statusFilter" class="py-1 px-2 text-sm border border-gray-200 rounded-lg dark:bg-slate-800 dark:border-gray-700 dark:text-white">
                    <option value="">Todos</option>
                    <option value="pending">Pendente</option>
                    <option value="paid">Pago</option>
                    <option value="overdue">Atrasado</option>
                </select>
            </div>
            
            <button onclick="applyFilters()" 
                    class="py-1 px-3 text-sm font-medium rounded-lg border border-gray-200 bg-white text-gray-800 hover:bg-gray-50 dark:bg-slate-800 dark:border-gray-700 dark:text-white dark:hover:bg-gray-700">
                <i class="fas fa-filter"></i>
                Filtrar
            </button>
            
            <button onclick="clearFilters()" 
                    class="py-1 px-3 text-sm font-medium rounded-lg border border-gray-200 bg-white text-gray-800 hover:bg-gray-50 dark:bg-slate-800 dark:border-gray-700 dark:text-white dark:hover:bg-gray-700">
                <i class="fas fa-times"></i>
                Limpar
            </button>
        </div>
    </div>

    <!-- Legenda -->
    <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-4 mb-6 dark:bg-slate-900 dark:border-gray-700">
        <h3 class="text-sm font-semibold text-gray-900 dark:text-white mb-3">Legenda:</h3>
        <div class="flex flex-wrap gap-4 text-sm">
            <div class="flex items-center gap-2">
                <div class="w-3 h-3 bg-blue-500 rounded"></div>
                <span class="text-gray-700 dark:text-gray-300">Pendente</span>
            </div>
            <div class="flex items-center gap-2">
                <div class="w-3 h-3 bg-yellow-500 rounded"></div>
                <span class="text-gray-700 dark:text-gray-300">Próximo ao vencimento</span>
            </div>
            <div class="flex items-center gap-2">
                <div class="w-3 h-3 bg-green-500 rounded"></div>
                <span class="text-gray-700 dark:text-gray-300">Pago</span>
            </div>
            <div class="flex items-center gap-2">
                <div class="w-3 h-3 bg-red-500 rounded"></div>
                <span class="text-gray-700 dark:text-gray-300">Atrasado</span>
            </div>
        </div>
    </div>

    <!-- Calendário -->
    <div class="bg-white border border-gray-200 rounded-xl shadow-sm dark:bg-slate-900 dark:border-gray-700">
        <div id="calendar" class="p-4"></div>
    </div>
</div>

<!-- Modal de Detalhes da Conta -->
<div id="accountModal" class="hs-overlay hidden size-full fixed top-0 start-0 z-[80] overflow-x-hidden overflow-y-auto">
    <div class="hs-overlay-open:mt-7 hs-overlay-open:opacity-100 hs-overlay-open:duration-500 mt-0 opacity-0 ease-out transition-all sm:max-w-lg sm:w-full m-3 sm:mx-auto">
        <div class="bg-white border border-gray-200 rounded-xl shadow-sm dark:bg-gray-800 dark:border-gray-700">
            <div class="flex justify-between items-center py-3 px-4 border-b dark:border-gray-700">
                <h3 id="modalTitle" class="font-bold text-gray-800 dark:text-white">
                    Detalhes da Conta
                </h3>
                <button type="button" class="flex justify-center items-center size-7 text-sm font-semibold rounded-full border border-transparent text-gray-800 hover:bg-gray-100 disabled:opacity-50 disabled:pointer-events-none dark:text-white dark:hover:bg-gray-700" data-hs-overlay="#accountModal">
                    <span class="sr-only">Fechar</span>
                    <svg class="flex-shrink-0 size-4" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m18 6-12 12"></path>
                        <path d="m6 6 12 12"></path>
                    </svg>
                </button>
            </div>
            <div class="p-4 overflow-y-auto">
                <div id="modalContent" class="space-y-4">
                    <!-- Conteúdo será preenchido via JavaScript -->
                </div>
            </div>
            <div class="flex justify-end items-center gap-x-2 py-3 px-4 border-t dark:border-gray-700">
                <button type="button" class="py-2 px-3 inline-flex items-center gap-x-2 text-sm font-medium rounded-lg border border-gray-200 bg-white text-gray-800 shadow-sm hover:bg-gray-50 disabled:opacity-50 disabled:pointer-events-none dark:bg-slate-900 dark:border-gray-700 dark:text-white dark:hover:bg-gray-800" data-hs-overlay="#accountModal">
                    Fechar
                </button>
                <a id="modalEditBtn" href="#" class="py-2 px-3 inline-flex items-center gap-x-2 text-sm font-semibold rounded-lg border border-transparent bg-blue-600 text-white hover:bg-blue-700 disabled:opacity-50 disabled:pointer-events-none">
                    Editar
                </a>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const calendarEl = document.getElementById('calendar');
    let allEvents = <?= json_encode($calendarEvents) ?>;
    
    const calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        locale: 'pt-br',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,listWeek'
        },
        buttonText: {
            today: 'Hoje',
            month: 'Mês',
            week: 'Semana',
            list: 'Lista'
        },
        events: allEvents,
        eventClick: function(info) {
            // Redireciona para a página de detalhes da conta ao clicar
            window.location.href = '?page=accounts&action=view&id=' + info.event.id;
            // Se quiser manter o modal, comente a linha acima e descomente abaixo:
            // showAccountModal(info.event);
        },
        eventDidMount: function(info) {
            // Adicionar tooltip
            info.el.setAttribute('title', 
                info.event.title + '\n' + 
                'Valor: ' + formatCurrency(info.event.extendedProps.amount) + '\n' +
                'Status: ' + getStatusText(info.event.extendedProps.status)
            );
        },
        height: 'auto',
        dayMaxEvents: 3,
        moreLinkClick: 'popover'
    });
    
    calendar.render();
    
    // Função para aplicar filtros
    window.applyFilters = function() {
        const categoryFilter = document.getElementById('categoryFilter').value;
        const statusFilter = document.getElementById('statusFilter').value;
        
        let filteredEvents = allEvents;
        
        if (categoryFilter) {
            filteredEvents = filteredEvents.filter(event => {
                // Buscar categoria do evento
                return true; // Implementar filtro por categoria se necessário
            });
        }
        
        if (statusFilter) {
            filteredEvents = filteredEvents.filter(event => 
                event.extendedProps.status === statusFilter
            );
        }
        
        calendar.removeAllEvents();
        calendar.addEventSource(filteredEvents);
    };
    
    // Função para limpar filtros
    window.clearFilters = function() {
        document.getElementById('categoryFilter').value = '';
        document.getElementById('statusFilter').value = '';
        calendar.removeAllEvents();
        calendar.addEventSource(allEvents);
    };
    
    // Função para mostrar modal
    function showAccountModal(event) {
        const props = event.extendedProps;
        
        document.getElementById('modalTitle').textContent = event.title;
        document.getElementById('modalEditBtn').href = '?page=accounts&action=form&id=' + event.id;
        
        const content = `
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Valor:</label>
                    <p class="text-lg font-semibold text-gray-900 dark:text-white">${formatCurrency(props.amount)}</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Status:</label>
                    <p class="text-gray-900 dark:text-white">${getStatusText(props.status)}</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Categoria:</label>
                    <p class="text-gray-900 dark:text-white">${props.category}</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Vencimento:</label>
                    <p class="text-gray-900 dark:text-white">${formatDate(event.start)}</p>
                </div>
                ${props.payee ? `
                <div class="col-span-2">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Favorecido:</label>
                    <p class="text-gray-900 dark:text-white">${props.payee}</p>
                </div>
                ` : ''}
                ${props.description ? `
                <div class="col-span-2">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Descrição:</label>
                    <p class="text-gray-900 dark:text-white">${props.description}</p>
                </div>
                ` : ''}
            </div>
        `;
        
        document.getElementById('modalContent').innerHTML = content;
        
        // Abrir modal
        HSOverlay.open(document.getElementById('accountModal'));
    }
    
    function getStatusText(status) {
        const statusMap = {
            'pending': 'Pendente',
            'paid': 'Pago',
            'overdue': 'Atrasado',
            'cancelled': 'Cancelado'
        };
        return statusMap[status] || status;
    }
    
    function formatCurrency(value) {
        return 'R$ ' + parseFloat(value).toLocaleString('pt-BR', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }
    
    function formatDate(date) {
        return new Date(date + 'T00:00:00').toLocaleDateString('pt-BR');
    }
});
</script>