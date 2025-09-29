<?php
/**
 * Classe para exportação de dados
 */

class DataExporter {
    private $db;
    private $accountModel;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
        $this->accountModel = new Account();
    }
    
    /**
     * Exportar contas para CSV
     */
    public function exportAccountsToCSV($filters = []) {
        $account = new Account();
        $accounts = $account->getAll($filters);
        
        $filename = 'contas_' . date('Y-m-d_H-i-s') . '.csv';
        $filepath = UPLOAD_PATH . $filename;
        
        // Criar diretório se não existir
        if (!is_dir(UPLOAD_PATH)) {
            mkdir(UPLOAD_PATH, 0755, true);
        }
        
        $file = fopen($filepath, 'w');
        
        // BOM para UTF-8
        fwrite($file, "\xEF\xBB\xBF");
        
        // Cabeçalhos
        $headers = [
            'ID',
            'Título',
            'Descrição',
            'Categoria',
            'Favorecido',
            'Valor',
            'Data Vencimento',
            'Status',
            'Valor Pago',
            'Data Pagamento',
            'Método Pagamento',
            'Recorrente',
            'Tipo Recorrência',
            'Criado em'
        ];
        
        fputcsv($file, $headers, ';', '"', '\\');
        
        // Dados
        foreach ($accounts as $acc) {
            $row = [
                $acc['id'],
                $acc['title'],
                $acc['description'],
                $acc['category_name'],
                $acc['payee'],
                number_format($acc['amount'], 2, ',', '.'),
                date('d/m/Y', strtotime($acc['due_date'])),
                $this->translateStatus($acc['status']),
                $acc['paid_amount'] ? number_format($acc['paid_amount'], 2, ',', '.') : '',
                $acc['paid_date'] ? date('d/m/Y', strtotime($acc['paid_date'])) : '',
                $acc['payment_method'],
                $acc['is_recurring'] ? 'Sim' : 'Não',
                $this->translateRecurrenceType($acc['recurrence_type']),
                date('d/m/Y H:i', strtotime($acc['created_at']))
            ];
            
            fputcsv($file, $row, ';', '"', '\\');
        }
        
        fclose($file);
        
        return [
            'filename' => $filename,
            'filepath' => $filepath,
            'count' => count($accounts)
        ];
    }
    
    /**
     * Exportar categorias para CSV
     */
    public function exportCategoriesToCSV() {
        $category = new Category();
        $categories = $category->getAll();
        
        $filename = 'categorias_' . date('Y-m-d_H-i-s') . '.csv';
        $filepath = UPLOAD_PATH . $filename;
        
        if (!is_dir(UPLOAD_PATH)) {
            mkdir(UPLOAD_PATH, 0755, true);
        }
        
        $file = fopen($filepath, 'w');
        fwrite($file, "\xEF\xBB\xBF");
        
        $headers = [
            'ID',
            'Nome',
            'Descrição',
            'Cor',
            'Ícone',
            'Qtd Contas',
            'Valor Pendente',
            'Criado em'
        ];
        
        fputcsv($file, $headers, ';', '"', '\\');
        
        foreach ($categories as $cat) {
            $row = [
                $cat['id'],
                $cat['name'],
                $cat['description'],
                $cat['color'],
                $cat['icon'],
                $cat['account_count'],
                number_format($cat['pending_amount'], 2, ',', '.'),
                date('d/m/Y H:i', strtotime($cat['created_at']))
            ];
            
            fputcsv($file, $row, ';', '"', '\\');
        }
        
        fclose($file);
        
        return [
            'filename' => $filename,
            'filepath' => $filepath,
            'count' => count($categories)
        ];
    }
    
    /**
     * Importar contas de CSV
     */
    public function importAccountsFromCSV($csvFile) {
        if (!file_exists($csvFile)) {
            return ['error' => 'Arquivo não encontrado'];
        }
        
        $file = fopen($csvFile, 'r');
        
        // Pular BOM se existir
        $bom = fread($file, 3);
        if ($bom !== "\xEF\xBB\xBF") {
            rewind($file);
        }
        
        // Ler cabeçalhos
        $headers = fgetcsv($file, 0, ';');
        if (!$headers) {
            return ['error' => 'Arquivo CSV inválido'];
        }
        
        $account = new Account();
        $category = new Category();
        $categories = [];
        
        // Cache de categorias
        foreach ($category->getAll() as $cat) {
            $categories[strtolower($cat['name'])] = $cat['id'];
        }
        
        $imported = 0;
        $errors = [];
        $line = 1;
        
        while (($row = fgetcsv($file, 0, ';')) !== false) {
            $line++;
            
            try {
                // Mapear dados
                $data = [
                    'title' => $row[1] ?? '',
                    'description' => $row[2] ?? null,
                    'payee' => $row[4] ?? null,
                    'amount' => $this->parseAmount($row[5] ?? '0'),
                    'due_date' => $this->parseDate($row[6] ?? ''),
                    'status' => $this->parseStatus($row[7] ?? 'pending'),
                    'is_recurring' => ($row[11] ?? '') === 'Sim',
                    'recurrence_type' => $this->parseRecurrenceType($row[12] ?? 'none')
                ];
                
                // Buscar categoria
                $categoryName = strtolower(trim($row[3] ?? ''));
                if ($categoryName && isset($categories[$categoryName])) {
                    $data['category_id'] = $categories[$categoryName];
                }
                
                // Validar dados obrigatórios
                if (empty($data['title']) || empty($data['due_date']) || $data['amount'] <= 0) {
                    $errors[] = "Linha {$line}: Dados obrigatórios faltando";
                    continue;
                }
                
                // Criar conta
                if ($account->create($data)) {
                    $imported++;
                } else {
                    $errors[] = "Linha {$line}: Erro ao criar conta";
                }
                
            } catch (Exception $e) {
                $errors[] = "Linha {$line}: " . $e->getMessage();
            }
        }
        
        fclose($file);
        
        return [
            'imported' => $imported,
            'errors' => $errors,
            'total_lines' => $line - 1
        ];
    }
    
    /**
     * Gerar relatório em PDF (básico)
     */
    public function generateAccountsReport($filters = []) {
        $account = new Account();
        $accounts = $account->getAll($filters);
        
        $html = $this->generateReportHTML($accounts, $filters);
        
        // Salvar HTML temporário
        $filename = 'relatorio_' . date('Y-m-d_H-i-s') . '.html';
        $filepath = UPLOAD_PATH . $filename;
        
        if (!is_dir(UPLOAD_PATH)) {
            mkdir(UPLOAD_PATH, 0755, true);
        }
        
        file_put_contents($filepath, $html);
        
        return [
            'filename' => $filename,
            'filepath' => $filepath,
            'count' => count($accounts)
        ];
    }
    
    /**
     * Gerar HTML do relatório
     */
    private function generateReportHTML($accounts, $filters) {
        $title = 'Relatório de Contas';
        $date = date('d/m/Y H:i');
        
        $filterText = '';
        if (!empty($filters['date_from']) || !empty($filters['date_to'])) {
            $filterText .= 'Período: ';
            if (!empty($filters['date_from'])) {
                $filterText .= date('d/m/Y', strtotime($filters['date_from']));
            }
            $filterText .= ' até ';
            if (!empty($filters['date_to'])) {
                $filterText .= date('d/m/Y', strtotime($filters['date_to']));
            }
        }
        
        $totalAmount = array_sum(array_column($accounts, 'amount'));
        $paidAmount = array_sum(array_map(function($acc) {
            return $acc['status'] === 'paid' ? $acc['paid_amount'] : 0;
        }, $accounts));
        $pendingAmount = $totalAmount - $paidAmount;
        
        $html = "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <title>{$title}</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 20px; }
                .header { text-align: center; margin-bottom: 30px; }
                .summary { background: #f8f9fa; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
                .summary-item { display: inline-block; margin-right: 30px; }
                table { width: 100%; border-collapse: collapse; margin-top: 20px; }
                th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                th { background-color: #f2f2f2; }
                .status-pending { color: #f59e0b; }
                .status-paid { color: #10b981; }
                .status-overdue { color: #ef4444; }
                .status-cancelled { color: #6b7280; }
                .text-right { text-align: right; }
            </style>
        </head>
        <body>
            <div class='header'>
                <h1>{$title}</h1>
                <p>Gerado em: {$date}</p>
                " . ($filterText ? "<p>{$filterText}</p>" : "") . "
            </div>
            
            <div class='summary'>
                <div class='summary-item'>
                    <strong>Total de Contas:</strong> " . count($accounts) . "
                </div>
                <div class='summary-item'>
                    <strong>Valor Total:</strong> R$ " . number_format($totalAmount, 2, ',', '.') . "
                </div>
                <div class='summary-item'>
                    <strong>Valor Pago:</strong> R$ " . number_format($paidAmount, 2, ',', '.') . "
                </div>
                <div class='summary-item'>
                    <strong>Valor Pendente:</strong> R$ " . number_format($pendingAmount, 2, ',', '.') . "
                </div>
            </div>
            
            <table>
                <thead>
                    <tr>
                        <th>Título</th>
                        <th>Categoria</th>
                        <th>Vencimento</th>
                        <th>Valor</th>
                        <th>Status</th>
                        <th>Favorecido</th>
                    </tr>
                </thead>
                <tbody>";
        
        foreach ($accounts as $acc) {
            $statusClass = 'status-' . $acc['status'];
            $statusText = $this->translateStatus($acc['status']);
            
            $html .= "
                    <tr>
                        <td>{$acc['title']}</td>
                        <td>{$acc['category_name']}</td>
                        <td>" . date('d/m/Y', strtotime($acc['due_date'])) . "</td>
                        <td class='text-right'>R$ " . number_format($acc['amount'], 2, ',', '.') . "</td>
                        <td class='{$statusClass}'>{$statusText}</td>
                        <td>{$acc['payee']}</td>
                    </tr>";
        }
        
        $html .= "
                </tbody>
            </table>
        </body>
        </html>";
        
        return $html;
    }
    
    /**
     * Traduzir status
     */
    private function translateStatus($status) {
        $statuses = [
            'pending' => 'Pendente',
            'paid' => 'Pago',
            'overdue' => 'Atrasado',
            'cancelled' => 'Cancelado'
        ];
        
        return $statuses[$status] ?? $status;
    }
    
    /**
     * Traduzir tipo de recorrência
     */
    private function translateRecurrenceType($type) {
        $types = [
            'none' => 'Nenhuma',
            'daily' => 'Diária',
            'weekly' => 'Semanal',
            'monthly' => 'Mensal',
            'yearly' => 'Anual',
            'custom' => 'Personalizada'
        ];
        
        return $types[$type] ?? $type;
    }
    
    /**
     * Converter valor para float
     */
    private function parseAmount($amount) {
        $amount = str_replace(['R$', ' ', '.'], '', $amount);
        $amount = str_replace(',', '.', $amount);
        return (float)$amount;
    }
    
    /**
     * Converter data
     */
    private function parseDate($date) {
        if (preg_match('/(\d{2})\/(\d{2})\/(\d{4})/', $date, $matches)) {
            return $matches[3] . '-' . $matches[2] . '-' . $matches[1];
        }
        return date('Y-m-d');
    }
    
    /**
     * Converter status
     */
    private function parseStatus($status) {
        $statuses = [
            'pendente' => 'pending',
            'pago' => 'paid',
            'atrasado' => 'overdue',
            'cancelado' => 'cancelled'
        ];
        
        return $statuses[strtolower($status)] ?? 'pending';
    }
    
    /**
     * Converter tipo de recorrência
     */
    private function parseRecurrenceType($type) {
        $types = [
            'nenhuma' => 'none',
            'diária' => 'daily',
            'semanal' => 'weekly',
            'mensal' => 'monthly',
            'anual' => 'yearly',
            'personalizada' => 'custom'
        ];
        
        return $types[strtolower($type)] ?? 'none';
    }
    
    /**
     * Gerar relatório de contas
     */
    public function generateAccountReport($filters = [], $format = 'html') {
        $accounts = $this->accountModel->getAll($filters);
        $categoryModel = new Category();
        $categories = $categoryModel->getForSelect();
        
        // Calcular totais
        $totals = [
            'total_amount' => 0,
            'paid_amount' => 0,
            'pending_amount' => 0,
            'overdue_amount' => 0,
            'total_count' => count($accounts)
        ];
        
        foreach ($accounts as $account) {
            $totals['total_amount'] += $account['amount'];
            if ($account['status'] === 'paid') {
                $totals['paid_amount'] += $account['paid_amount'] ?? $account['amount'];
            } elseif ($account['status'] === 'pending') {
                $totals['pending_amount'] += $account['amount'];
            } elseif ($account['status'] === 'overdue') {
                $totals['overdue_amount'] += $account['amount'];
            }
        }
        
        if ($format === 'pdf') {
            $this->generatePDFReport($accounts, $totals, $filters);
        } else {
            // Usar output buffering para evitar erro de headers
            ob_start();
            $this->generateHTMLReport($accounts, $totals, $filters);
            $output = ob_get_clean();
            echo $output;
        }
    }
    
    /**
     * Gerar relatório em HTML
     */
    private function generateHTMLReport($accounts, $totals, $filters) {
        $title = 'Relatório de Contas';
        $period = '';
        
        if (!empty($filters['start_date']) && !empty($filters['end_date'])) {
            $period = 'Período: ' . formatDate($filters['start_date']) . ' a ' . formatDate($filters['end_date']);
        }
        

        echo "<!DOCTYPE html>
<html lang='pt-BR'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>{$title}</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .header { text-align: center; margin-bottom: 30px; }
        .summary { background: #f5f5f5; padding: 15px; margin-bottom: 20px; border-radius: 5px; }
        .summary-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; }
        .summary-item { text-align: center; }
        .summary-value { font-size: 1.5em; font-weight: bold; color: #333; }
        .summary-label { color: #666; font-size: 0.9em; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background-color: #f8f9fa; font-weight: bold; }
        .status-paid { color: #28a745; }
        .status-pending { color: #ffc107; }
        .status-overdue { color: #dc3545; }
        .amount { text-align: right; }
        @media print { body { margin: 0; } }
    </style>
</head>
<body>
    <div class='header'>
        <h1>{$title}</h1>
        <p>{$period}</p>
        <p>Gerado em: " . date('d/m/Y H:i') . "</p>
    </div>
    
    <div class='summary'>
        <h3>Resumo</h3>
        <div class='summary-grid'>
            <div class='summary-item'>
                <div class='summary-value'>{$totals['total_count']}</div>
                <div class='summary-label'>Total de Contas</div>
            </div>
            <div class='summary-item'>
                <div class='summary-value'>" . formatCurrency($totals['total_amount']) . "</div>
                <div class='summary-label'>Valor Total</div>
            </div>
            <div class='summary-item'>
                <div class='summary-value'>" . formatCurrency($totals['paid_amount']) . "</div>
                <div class='summary-label'>Valor Pago</div>
            </div>
            <div class='summary-item'>
                <div class='summary-value'>" . formatCurrency($totals['pending_amount']) . "</div>
                <div class='summary-label'>Valor Pendente</div>
            </div>
            <div class='summary-item'>
                <div class='summary-value'>" . formatCurrency($totals['overdue_amount']) . "</div>
                <div class='summary-label'>Valor Atrasado</div>
            </div>
        </div>
    </div>
    
    <table>
        <thead>
            <tr>
                <th>Vencimento</th>
                <th>Título</th>
                <th>Categoria</th>
                <th>Favorecido</th>
                <th>Valor</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>";
        
        foreach ($accounts as $account) {
            $statusClass = 'status-' . $account['status'];
            $statusText = $this->translateStatus($account['status']);
            
            echo "<tr>
                <td>" . formatDate($account['due_date']) . "</td>
                <td>" . htmlspecialchars($account['title']) . "</td>
                <td>" . htmlspecialchars($account['category_name'] ?? 'Sem categoria') . "</td>
                <td>" . htmlspecialchars($account['payee'] ?? '-') . "</td>
                <td class='amount'>" . formatCurrency($account['amount']) . "</td>
                <td class='{$statusClass}'>{$statusText}</td>
            </tr>";
        }
        
        echo "</tbody>
    </table>
</body>
</html>";
    }
    
    /**
     * Gerar relatório em PDF (placeholder)
     */
    private function generatePDFReport($accounts, $totals, $filters) {
        // Por enquanto, redireciona para HTML
        // Em uma implementação completa, usaria uma biblioteca como TCPDF ou DOMPDF
        $this->generateHTMLReport($accounts, $totals, $filters);
    }
}