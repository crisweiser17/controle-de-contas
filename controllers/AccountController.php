<?php

require_once __DIR__ . '/../models/Account.php';

class AccountController {
    private $accountModel;
    
    public function __construct() {
        $this->accountModel = new Account();
    }
    
    /**
     * Marcar conta como paga via AJAX
     */
    public function markAsPaid() {
        header('Content-Type: application/json');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Método não permitido']);
            return;
        }
        
        $input = json_decode(file_get_contents('php://input'), true);
        $accountId = $input['id'] ?? null;
        
        if (!$accountId) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'ID da conta é obrigatório']);
            return;
        }
        
        try {
            $account = $this->accountModel->getById($accountId);
            if (!$account) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Conta não encontrada']);
                return;
            }
            
            $result = $this->accountModel->markAsPaid($accountId);
            
            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Conta marcada como paga']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Erro ao marcar conta como paga']);
            }
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Erro interno: ' . $e->getMessage()]);
        }
    }
    
    /**
     * Excluir conta via AJAX
     */
    public function delete() {
        header('Content-Type: application/json');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Método não permitido']);
            return;
        }
        
        $input = json_decode(file_get_contents('php://input'), true);
        $accountId = $input['id'] ?? null;
        
        if (!$accountId) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'ID da conta é obrigatório']);
            return;
        }
        
        try {
            $account = $this->accountModel->getById($accountId);
            if (!$account) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Conta não encontrada']);
                return;
            }
            
            $result = $this->accountModel->delete($accountId);
            
            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Conta excluída com sucesso']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Erro ao excluir conta']);
            }
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Erro interno: ' . $e->getMessage()]);
        }
    }

    /**
     * Excluir conta recorrente e todas as suas instâncias via GET
     */
    public function deleteRecurring() {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            $_SESSION['error_message'] = 'Método inválido para exclusão.';
            header('Location: ?page=accounts');
            exit;
        }
        
        $accountId = $_GET['id'] ?? null;
        
        if (!$accountId) {
            $_SESSION['error_message'] = 'ID da conta é obrigatório.';
            header('Location: ?page=accounts');
            exit;
        }
        
        try {
            $account = $this->accountModel->getById($accountId);
            if (!$account) {
                $_SESSION['error_message'] = 'Conta não encontrada.';
                header('Location: ?page=accounts');
                exit;
            }
            
            $result = $this->accountModel->deleteRecurringAccount($accountId);
            
            if ($result) {
                $_SESSION['success_message'] = 'Conta e todas as suas instâncias foram excluídas com sucesso!';
            } else {
                $_SESSION['error_message'] = 'Erro ao excluir conta.';
            }
        } catch (Exception $e) {
            $_SESSION['error_message'] = 'Erro interno: ' . $e->getMessage();
        }
        
        header('Location: ?page=accounts');
        exit;
    }
    
    /**
     * Exportar contas para CSV
     */
    public function export() {
        try {
            require_once __DIR__ . '/../classes/DataExporter.php';
            $exporter = new DataExporter();
            
            // Aplicar filtros se fornecidos
            $filters = [
                'category_id' => $_GET['category'] ?? null,
                'status' => $_GET['status'] ?? null,
                'start_date' => $_GET['start_date'] ?? null,
                'end_date' => $_GET['end_date'] ?? null,
                'search' => $_GET['search'] ?? null
            ];
            
            $accounts = $this->accountModel->getAll($filters);
            $csvContent = $exporter->exportAccountsToCSV($accounts);
            
            $filename = 'contas_' . date('Y-m-d_H-i-s') . '.csv';
            
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Content-Length: ' . strlen($csvContent));
            
            echo $csvContent;
            exit;
        } catch (Exception $e) {
            $_SESSION['error_message'] = 'Erro ao exportar contas: ' . $e->getMessage();
            header('Location: ?page=accounts');
            exit;
        }
    }
    
    /**
     * Importar contas de CSV
     */
    public function import() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {
            try {
                require_once __DIR__ . '/../classes/DataExporter.php';
                $exporter = new DataExporter();
                
                $uploadedFile = $_FILES['csv_file'];
                
                if ($uploadedFile['error'] !== UPLOAD_ERR_OK) {
                    throw new Exception('Erro no upload do arquivo');
                }
                
                if ($uploadedFile['type'] !== 'text/csv' && 
                    !in_array(pathinfo($uploadedFile['name'], PATHINFO_EXTENSION), ['csv', 'txt'])) {
                    throw new Exception('Arquivo deve ser do tipo CSV');
                }
                
                $csvContent = file_get_contents($uploadedFile['tmp_name']);
                $result = $exporter->importAccountsFromCSV($csvContent);
                
                if (!is_array($result)) {
                    throw new Exception('Erro no processamento da importação');
                }
                
                $_SESSION['success_message'] = "Importação concluída! {$result['imported']} conta(s) importada(s), {$result['errors']} erro(s).";
                
            } catch (Exception $e) {
                $_SESSION['error_message'] = 'Erro na importação: ' . $e->getMessage();
            }
            
            header('Location: ?page=accounts');
            exit;
        }
        
        // Mostrar formulário de importação
        $pageTitle = 'Importar Contas - ' . APP_NAME;
        include __DIR__ . '/../views/accounts/import.php';
    }
    
    /**
     * Salvar (criar/atualizar) conta a partir do formulário
     */
    public function save() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $_SESSION['error_message'] = 'Método inválido para salvar conta.';
            header('Location: ?page=accounts');
            exit;
        }
        
        try {
            // Coletar dados do POST
            // Processar o valor com sinal
            $amount = 0;
            if (isset($_POST['final_amount'])) {
                // Se final_amount existe (enviado pelo JavaScript), usar diretamente
                $amount = floatval($_POST['final_amount']);
            } elseif (isset($_POST['amount']) && isset($_POST['amount_sign'])) {
                // Se não, calcular baseado no amount e amount_sign
                $baseAmount = floatval($_POST['amount']);
                $sign = $_POST['amount_sign'];
                
                if ($sign === 'expense' || $sign === '-1') {
                    $amount = -abs($baseAmount); // Garantir que seja negativo
                } else {
                    $amount = abs($baseAmount); // Garantir que seja positivo
                }
            } elseif (isset($_POST['amount'])) {
                // Fallback: usar apenas o amount
                $amount = floatval($_POST['amount']);
            }

            $data = [
                'title' => trim($_POST['title'] ?? ''),
                'description' => trim($_POST['description'] ?? ''),
                'category_id' => isset($_POST['category_id']) ? intval($_POST['category_id']) : null,
                'payee' => trim($_POST['payee'] ?? ''),
                'amount' => $amount,
                'due_date' => $_POST['due_date'] ?? '',
                'status' => $_POST['status'] ?? 'pending',
                'recurrence_type' => $_POST['recurrence_type'] ?? 'none',
                'recurrence_interval' => isset($_POST['recurrence_interval']) ? intval($_POST['recurrence_interval']) : 1,
                'recurrence_start_date' => !empty($_POST['recurrence_start_date']) ? $_POST['recurrence_start_date'] : null,
                'recurrence_end_date' => !empty($_POST['recurrence_end_date']) ? $_POST['recurrence_end_date'] : null,
                'recurrence_repetitions' => !empty($_POST['recurrence_repetitions']) ? intval($_POST['recurrence_repetitions']) : null,
                'adjust_business_day' => isset($_POST['adjust_business_day']) ? 1 : 0,
            ];
            
            // Definir is_recurring baseado no tipo
            $data['is_recurring'] = ($data['recurrence_type'] !== 'none') ? 1 : 0;
            
            // Validação
            $errors = [];
            if (empty($data['title'])) {
                $errors[] = 'Título é obrigatório.';
            }
            if ($data['amount'] == 0) {
                $errors[] = 'Valor não pode ser zero.';
            }
            if (empty($data['due_date'])) {
                $errors[] = 'Data de vencimento é obrigatória.';
            }
            
            $accountId = isset($_POST['id']) ? intval($_POST['id']) : null;
            $isEdit = (bool)$accountId;
            
            if (!empty($errors)) {
                // Guardar erros e dados para repovoar o formulário
                $_SESSION['form_errors'] = $errors;
                $_SESSION['form_data'] = $data;
                $redirect = $isEdit ? ('?page=accounts&action=edit&id=' . $accountId) : '?page=accounts&action=create';
                header('Location: ' . $redirect);
                exit;
            }
            
            if ($isEdit) {
                // Garantir que a conta existe antes de atualizar
                $account = $this->accountModel->getById($accountId);
                if (!$account) {
                    $_SESSION['error_message'] = 'Conta não encontrada para atualização.';
                    header('Location: ?page=accounts');
                    exit;
                }
                
                // Verificar se o valor mudou e se é uma conta recorrente
                $oldAmount = floatval($account['amount']);
                $newAmount = floatval($data['amount']);
                
                $this->accountModel->update($accountId, $data);
                
                // Se o valor mudou e é uma conta recorrente, atualizar as instâncias filhas
                if ($oldAmount != $newAmount && $account['is_recurring']) {
                    $this->accountModel->updateChildrenAmount($accountId, $newAmount);
                }
                
                $_SESSION['success_message'] = 'Conta atualizada com sucesso!';
            } else {
                $this->accountModel->create($data);
                $_SESSION['success_message'] = 'Conta criada com sucesso!';
            }
            
            header('Location: ?page=accounts');
            exit;
            
        } catch (Exception $e) {
            $_SESSION['error_message'] = 'Erro ao salvar conta: ' . $e->getMessage();
            header('Location: ?page=accounts');
            exit;
        }
    }
}

// Processar ações AJAX
if (isset($_GET['action']) && isset($_SERVER['HTTP_X_REQUESTED_WITH']) && 
    strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
    
    $controller = new AccountController();
    $action = $_GET['action'];
    
    switch ($action) {
        case 'mark_paid':
            $controller->markAsPaid();
            break;
        case 'delete':
            $controller->delete();
            break;
        default:
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Ação não encontrada']);
    }
    exit;
}
?>