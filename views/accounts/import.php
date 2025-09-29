<?php
$pageTitle = 'Importar Contas - ' . APP_NAME;
?>

<div class="max-w-4xl mx-auto">
    <!-- Cabeçalho -->
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">
                Importar Contas
            </h1>
            <p class="text-gray-600 dark:text-gray-400">
                Importe contas a partir de um arquivo CSV
            </p>
        </div>
        <div class="flex gap-3">
            <a href="?page=accounts" 
               class="py-2 px-3 inline-flex items-center gap-x-2 text-sm font-medium rounded-lg border border-gray-200 bg-white text-gray-800 shadow-sm hover:bg-gray-50 disabled:opacity-50 disabled:pointer-events-none dark:bg-slate-900 dark:border-gray-700 dark:text-white dark:hover:bg-gray-800">
                <i class="fas fa-arrow-left"></i>
                Voltar
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Formulário de Importação -->
        <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-6 dark:bg-slate-900 dark:border-gray-700">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">
                Upload do Arquivo
            </h2>
            
            <form action="?page=accounts&action=import" method="POST" enctype="multipart/form-data" class="space-y-4">
                <div>
                    <label for="csv_file" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Arquivo CSV
                    </label>
                    <input type="file" 
                           id="csv_file" 
                           name="csv_file" 
                           accept=".csv,.txt"
                           required
                           class="block w-full text-sm text-gray-900 border border-gray-300 rounded-lg cursor-pointer bg-gray-50 dark:text-gray-400 focus:outline-none dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400">
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        Apenas arquivos CSV são aceitos (máximo 5MB)
                    </p>
                </div>
                
                <div class="flex items-center">
                    <input type="checkbox" 
                           id="has_header" 
                           name="has_header" 
                           checked
                           class="w-4 h-4 text-blue-600 bg-gray-100 border-gray-300 rounded focus:ring-blue-500 dark:focus:ring-blue-600 dark:ring-offset-gray-800 focus:ring-2 dark:bg-gray-700 dark:border-gray-600">
                    <label for="has_header" class="ml-2 text-sm font-medium text-gray-700 dark:text-gray-300">
                        Arquivo possui cabeçalho na primeira linha
                    </label>
                </div>
                
                <button type="submit" 
                        class="w-full py-2 px-3 inline-flex justify-center items-center gap-x-2 text-sm font-semibold rounded-lg border border-transparent bg-blue-600 text-white hover:bg-blue-700 disabled:opacity-50 disabled:pointer-events-none">
                    <i class="fas fa-upload"></i>
                    Importar Contas
                </button>
            </form>
        </div>

        <!-- Instruções -->
        <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-6 dark:bg-slate-900 dark:border-gray-700">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">
                Formato do Arquivo
            </h2>
            
            <div class="space-y-4">
                <div>
                    <h3 class="text-sm font-semibold text-gray-900 dark:text-white mb-2">
                        Colunas Obrigatórias:
                    </h3>
                    <ul class="text-sm text-gray-600 dark:text-gray-400 space-y-1">
                        <li>• <strong>title</strong> - Título da conta</li>
                        <li>• <strong>amount</strong> - Valor (formato: 1234.56)</li>
                        <li>• <strong>due_date</strong> - Data de vencimento (YYYY-MM-DD)</li>
                    </ul>
                </div>
                
                <div>
                    <h3 class="text-sm font-semibold text-gray-900 dark:text-white mb-2">
                        Colunas Opcionais:
                    </h3>
                    <ul class="text-sm text-gray-600 dark:text-gray-400 space-y-1">
                        <li>• <strong>description</strong> - Descrição</li>
                        <li>• <strong>payee</strong> - Favorecido</li>
                        <li>• <strong>category_name</strong> - Nome da categoria</li>
                        <li>• <strong>status</strong> - Status (pending, paid, overdue)</li>
                        <li>• <strong>recurrence_type</strong> - Tipo de recorrência</li>
                        <li>• <strong>recurrence_interval</strong> - Intervalo</li>
                    </ul>
                </div>
                
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 dark:bg-blue-900/20 dark:border-blue-800">
                    <h3 class="text-sm font-semibold text-blue-900 dark:text-blue-300 mb-2">
                        <i class="fas fa-info-circle"></i>
                        Exemplo de CSV:
                    </h3>
                    <pre class="text-xs text-blue-800 dark:text-blue-400 overflow-x-auto">
title,amount,due_date,description,category_name
"Conta de Luz",150.50,2024-02-15,"Energia elétrica","Utilidades"
"Aluguel",1200.00,2024-02-05,"Aluguel do apartamento","Moradia"
                    </pre>
                </div>
            </div>
        </div>
    </div>

    <!-- Exemplo de Download -->
    <div class="mt-6">
        <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-6 dark:bg-slate-900 dark:border-gray-700">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                        Modelo de Arquivo
                    </h3>
                    <p class="text-gray-600 dark:text-gray-400">
                        Baixe um arquivo de exemplo para usar como modelo
                    </p>
                </div>
                <button onclick="downloadTemplate()" 
                        class="py-2 px-3 inline-flex items-center gap-x-2 text-sm font-medium rounded-lg border border-gray-200 bg-white text-gray-800 shadow-sm hover:bg-gray-50 disabled:opacity-50 disabled:pointer-events-none dark:bg-slate-900 dark:border-gray-700 dark:text-white dark:hover:bg-gray-800">
                    <i class="fas fa-download"></i>
                    Baixar Modelo
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function downloadTemplate() {
    const csvContent = `title,amount,due_date,description,payee,category_name,status
"Conta de Luz",150.50,2024-02-15,"Energia elétrica","Companhia Elétrica","Utilidades","pending"
"Aluguel",1200.00,2024-02-05,"Aluguel do apartamento","Imobiliária","Moradia","pending"
"Internet",89.90,2024-02-10,"Internet banda larga","Provedor","Utilidades","pending"`;

    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    
    if (link.download !== undefined) {
        const url = URL.createObjectURL(blob);
        link.setAttribute('href', url);
        link.setAttribute('download', 'modelo_contas.csv');
        link.style.visibility = 'hidden';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }
}

// Validação do formulário
document.querySelector('form').addEventListener('submit', function(e) {
    const fileInput = document.getElementById('csv_file');
    const file = fileInput.files[0];
    
    if (!file) {
        e.preventDefault();
        showAlert('error', 'Por favor, selecione um arquivo CSV');
        return;
    }
    
    if (file.size > 5 * 1024 * 1024) { // 5MB
        e.preventDefault();
        showAlert('error', 'O arquivo deve ter no máximo 5MB');
        return;
    }
    
    const allowedTypes = ['text/csv', 'application/csv', 'text/plain'];
    if (!allowedTypes.includes(file.type) && !file.name.toLowerCase().endsWith('.csv')) {
        e.preventDefault();
        showAlert('error', 'Por favor, selecione apenas arquivos CSV');
        return;
    }
});
</script>