<?php
/**
 * Modelo para gerenciamento de contas
 */

class Account {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    /**
     * Criar uma nova conta
     */
    public function create($data) {
        $sql = "INSERT INTO accounts (
            title, description, category_id, payee, amount, due_date, status,
            is_recurring, recurrence_type, recurrence_interval, 
            recurrence_start_date, recurrence_end_date, recurrence_repetitions, adjust_business_day, parent_id
        ) VALUES (
            :title, :description, :category_id, :payee, :amount, :due_date, :status,
            :is_recurring, :recurrence_type, :recurrence_interval,
            :recurrence_start_date, :recurrence_end_date, :recurrence_repetitions, :adjust_business_day, :parent_id
        )";
        
        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute([
            ':title' => $data['title'],
            ':description' => $data['description'] ?? null,
            ':category_id' => $data['category_id'] ?? null,
            ':payee' => $data['payee'] ?? null,
            ':amount' => $data['amount'],
            ':due_date' => $data['due_date'],
            ':status' => $data['status'] ?? 'pending',
            ':is_recurring' => isset($data['is_recurring']) ? (int)$data['is_recurring'] : 0,
            ':recurrence_type' => $data['recurrence_type'] ?? 'none',
            ':recurrence_interval' => $data['recurrence_interval'] ?? 1,
            ':recurrence_start_date' => $data['recurrence_start_date'] ?? null,
            ':recurrence_end_date' => $data['recurrence_end_date'] ?? null,
            ':recurrence_repetitions' => !empty($data['recurrence_repetitions']) ? (int)$data['recurrence_repetitions'] : null,
            ':adjust_business_day' => $data['adjust_business_day'] ?? false,
            ':parent_id' => $data['parent_id'] ?? null
        ]);
        
        if ($result) {
            $accountId = $this->db->lastInsertId();
            $this->addHistory($accountId, 'created', null, null, null, 'Conta criada');
            
            // Se for recorrente, gerar próximas ocorrências
            if ($data['is_recurring'] && $data['recurrence_type'] !== 'none') {
                $this->generateRecurringAccounts($accountId, $data);
            }
            
            return $accountId;
        }
        
        return false;
    }
    
    /**
     * Buscar conta por ID
     */
    public function findById($id) {
        $sql = "SELECT a.*, c.name as category_name, c.color as category_color 
                FROM accounts a 
                LEFT JOIN categories c ON a.category_id = c.id 
                WHERE a.id = :id";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        
        return $stmt->fetch();
    }
    
    /**
     * Alias para findById para compatibilidade
     */
    public function getById($id) {
        return $this->findById($id);
    }
    
    /**
     * Listar contas com filtros
     */
    public function getAll($filters = []) {
        $sql = "SELECT a.*, c.name as category_name, c.color as category_color 
                FROM accounts a 
                LEFT JOIN categories c ON a.category_id = c.id 
                WHERE 1=1";
        
        $params = [];
        
        // Filtros
        if (!empty($filters['status'])) {
            $sql .= " AND a.status = :status";
            $params[':status'] = $filters['status'];
        }
        
        if (!empty($filters['category_id'])) {
            $sql .= " AND a.category_id = :category_id";
            $params[':category_id'] = $filters['category_id'];
        }
        
        if (!empty($filters['start_date'])) {
            $sql .= " AND a.due_date >= :start_date";
            $params[':start_date'] = $filters['start_date'];
        }
        
        if (!empty($filters['end_date'])) {
            $sql .= " AND a.due_date <= :end_date";
            $params[':end_date'] = $filters['end_date'];
        }
        
        if (!empty($filters['search'])) {
            $sql .= " AND (a.title LIKE :search OR a.description LIKE :search OR a.payee LIKE :search)";
            $params[':search'] = '%' . $filters['search'] . '%';
        }
        
        // Filtro por tipo de conta (a pagar/a receber)
        if (!empty($filters['account_type'])) {
            if ($filters['account_type'] === 'a_pagar') {
                $sql .= " AND a.amount < 0";
            } elseif ($filters['account_type'] === 'a_receber') {
                $sql .= " AND a.amount > 0";
            }
        }
        
        // Ordenação
        $orderBy = $filters['order_by'] ?? 'due_date';
        $orderDir = $filters['order_dir'] ?? 'ASC';
        $sql .= " ORDER BY a.{$orderBy} {$orderDir}";
        
        // Paginação
        if (isset($filters['limit'])) {
            $sql .= " LIMIT :limit";
            $params[':limit'] = (int)$filters['limit'];
            
            if (isset($filters['offset'])) {
                $sql .= " OFFSET :offset";
                $params[':offset'] = (int)$filters['offset'];
            }
        }
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        
        $accounts = $stmt->fetchAll();
        
        // Retornar todas as contas sem duplicação
        // As instâncias recorrentes já estão incluídas na consulta principal
        return $accounts;
    }
    
    /**
     * Atualizar conta
     */
    public function update($id, $data) {
        // Buscar dados atuais para histórico
        $current = $this->findById($id);
        if (!$current) return false;
        
        $sql = "UPDATE accounts SET 
                title = :title, description = :description, category_id = :category_id,
                payee = :payee, amount = :amount, due_date = :due_date, status = :status,
                is_recurring = :is_recurring, recurrence_type = :recurrence_type,
                recurrence_interval = :recurrence_interval, recurrence_start_date = :recurrence_start_date,
                recurrence_end_date = :recurrence_end_date, recurrence_repetitions = :recurrence_repetitions, 
                adjust_business_day = :adjust_business_day, updated_at = CURRENT_TIMESTAMP
                WHERE id = :id";
        
        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute([
            ':id' => $id,
            ':title' => $data['title'],
            ':description' => $data['description'] ?? null,
            ':category_id' => $data['category_id'] ?? null,
            ':payee' => $data['payee'] ?? null,
            ':amount' => $data['amount'],
            ':due_date' => $data['due_date'],
            ':status' => $data['status'] ?? 'pending',
            ':is_recurring' => isset($data['is_recurring']) ? (int)$data['is_recurring'] : 0,
            ':recurrence_type' => $data['recurrence_type'] ?? 'none',
            ':recurrence_interval' => $data['recurrence_interval'] ?? 1,
            ':recurrence_start_date' => $data['recurrence_start_date'] ?? null,
            ':recurrence_end_date' => $data['recurrence_end_date'] ?? null,
            ':recurrence_repetitions' => !empty($data['recurrence_repetitions']) ? (int)$data['recurrence_repetitions'] : null,
            ':adjust_business_day' => $data['adjust_business_day'] ?? false
        ]);
        
        if ($result) {
            // Registrar mudanças no histórico
            foreach ($data as $field => $newValue) {
                if (isset($current[$field]) && $current[$field] != $newValue) {
                    $this->addHistory($id, 'updated', $field, $current[$field], $newValue);
                }
            }
            
            // Se esta é uma conta pai recorrente, propagar mudanças para as contas filhas
            if ($current['is_recurring'] && !$current['parent_id']) {
                $this->propagateChangesToChildren($id, $data, $current);
            }
        }

        return $result;
    }
    
    /**
     * Marcar conta como paga
     */
    public function markAsPaid($id, $paidAmount = null, $paymentMethod = null, $paidDate = null) {
        $account = $this->findById($id);
        if (!$account) return false;
        
        $paidAmount = $paidAmount ?? $account['amount'];
        $paidDate = $paidDate ?? date('Y-m-d');
        
        $sql = "UPDATE accounts SET 
                status = 'paid', 
                paid_amount = :paid_amount, 
                paid_date = :paid_date,
                payment_method = :payment_method,
                updated_at = CURRENT_TIMESTAMP
                WHERE id = :id";
        
        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute([
            ':id' => $id,
            ':paid_amount' => $paidAmount,
            ':paid_date' => $paidDate,
            ':payment_method' => $paymentMethod
        ]);
        
        if ($result) {
            $this->addHistory($id, 'paid', 'status', 'pending', 'paid', 
                "Conta paga. Valor: R$ {$paidAmount}" . 
                ($paymentMethod ? " - Método: {$paymentMethod}" : "") .
                " - Data: {$paidDate}");
        }
        
        return $result;
    }
    
    /**
     * Excluir conta
     */
    public function delete($id) {
        $sql = "DELETE FROM accounts WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Excluir conta recorrente e todas as suas instâncias
     */
    public function deleteRecurringAccount($id) {
        // Primeiro, verificar se a conta é uma instância recorrente
        $account = $this->getById($id);
        
        if (!$account) {
            return false;
        }
        
        // Se for uma instância recorrente, buscar o parent_id
        $parentId = $account['parent_id'];
        
        if ($parentId) {
            // Se tem parent_id, é uma instância - excluir todas as instâncias do mesmo parent
            $sql = "DELETE FROM accounts WHERE parent_id = :parent_id";
            $stmt = $this->db->prepare($sql);
            $result = $stmt->execute([':parent_id' => $parentId]);
            
            // Também excluir a conta pai se ainda existir
            $sql2 = "DELETE FROM accounts WHERE id = :parent_id";
            $stmt2 = $this->db->prepare($sql2);
            $stmt2->execute([':parent_id' => $parentId]);
            
            return $result;
        } else {
            // Se não tem parent_id, pode ser a conta pai - verificar se tem instâncias
            $instances = $this->getRecurringInstances($id);
            
            if (!empty($instances)) {
                // Excluir todas as instâncias
                $sql = "DELETE FROM accounts WHERE parent_id = :parent_id";
                $stmt = $this->db->prepare($sql);
                $stmt->execute([':parent_id' => $id]);
            }
            
            // Excluir a conta pai
            $sql2 = "DELETE FROM accounts WHERE id = :id";
            $stmt2 = $this->db->prepare($sql2);
            return $stmt2->execute([':id' => $id]);
        }
    }
    
    /**
     * Buscar contas próximas ao vencimento
     */
    public function getUpcoming($days = 7) {
        $sql = "SELECT a.*, c.name as category_name, c.color as category_color 
                FROM accounts a 
                LEFT JOIN categories c ON a.category_id = c.id 
                WHERE a.status = 'pending' 
                AND a.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL :days DAY)
                ORDER BY a.due_date ASC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':days' => $days]);
        
        return $stmt->fetchAll();
    }
    
    /**
     * Buscar instâncias recorrentes de uma conta
     */
    public function getRecurringInstances($parentId) {
        $sql = "SELECT a.*, c.name as category_name, c.color as category_color 
                FROM accounts a 
                LEFT JOIN categories c ON a.category_id = c.id 
                WHERE a.parent_id = :parent_id 
                ORDER BY a.due_date ASC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':parent_id' => $parentId]);
        
        return $stmt->fetchAll();
    }
    
    /**
     * Buscar contas atrasadas
     */
    public function getOverdue() {
        // Primeiro, atualizar status das contas atrasadas
        $this->updateOverdueStatus();
        
        $sql = "SELECT a.*, c.name as category_name, c.color as category_color 
                FROM accounts a 
                LEFT JOIN categories c ON a.category_id = c.id 
                WHERE a.status = 'overdue'
                ORDER BY a.due_date ASC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }
    
    /**
     * Atualizar status de contas atrasadas
     */
    public function updateOverdueStatus() {
        $sql = "UPDATE accounts SET status = 'overdue' 
                WHERE status = 'pending' AND due_date < CURDATE()";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute();
    }
    
    /**
     * Gerar contas recorrentes
     */
    private function generateRecurringAccounts($parentId, $data) {
        $startDate = new DateTime($data['recurrence_start_date'] ?? $data['due_date']);
        $endDate = $data['recurrence_end_date'] ? new DateTime($data['recurrence_end_date']) : null;
        $currentDate = clone $startDate;
        
        // Determinar número máximo de ocorrências
        if (!empty($data['recurrence_repetitions'])) {
            // Se especificado número de repetições, usar esse valor
            $maxOccurrences = (int)$data['recurrence_repetitions'];
        } elseif ($endDate) {
            // Para recorrência com data fim, gerar até a data fim ou 10 ocorrências
            $maxOccurrences = 10;
        } else {
            // Para recorrência eterna (sem data fim), gerar apenas 12 meses iniciais
            $maxOccurrences = 12;
        }
        $count = 0;
        
        while ($count < $maxOccurrences) {
            // Calcular próxima data
            switch ($data['recurrence_type']) {
                case 'daily':
                    $currentDate->add(new DateInterval('P' . $data['recurrence_interval'] . 'D'));
                    break;
                case 'weekly':
                    $currentDate->add(new DateInterval('P' . ($data['recurrence_interval'] * 7) . 'D'));
                    break;
                case 'monthly':
                    $currentDate->add(new DateInterval('P' . $data['recurrence_interval'] . 'M'));
                    break;
                case 'yearly':
                    $currentDate->add(new DateInterval('P' . $data['recurrence_interval'] . 'Y'));
                    break;
            }
            
            // Verificar se passou da data fim
            if ($endDate && $currentDate > $endDate) {
                break;
            }
            
            // Ajustar para dia útil se necessário
            if ($data['adjust_business_day']) {
                $currentDate = $this->adjustToBusinessDay($currentDate);
            }
            
            // Criar nova conta
            $newAccountData = $data;
            $newAccountData['due_date'] = $currentDate->format('Y-m-d');
            $newAccountData['parent_id'] = $parentId;
            $newAccountData['is_recurring'] = false; // Evitar recursão infinita
            $newAccountData['status'] = 'pending'; // Contas filhas sempre começam como pendentes
            
            $this->create($newAccountData);
            $count++;
        }
    }

    /**
     * Gerar instâncias futuras para contas recorrentes eternas baseado em período
     */
    public function generateFutureInstances($parentId, $monthsAhead = 12) {
        // Buscar conta pai
        $parentAccount = $this->findById($parentId);
        if (!$parentAccount || !$parentAccount['is_recurring'] || $parentAccount['recurrence_end_date']) {
            return false; // Só gera para contas recorrentes eternas
        }
        
        // Buscar última instância existente
        $stmt = $this->db->prepare("
            SELECT MAX(due_date) as last_due_date 
            FROM accounts 
            WHERE parent_id = ? OR id = ?
        ");
        $stmt->execute([$parentId, $parentId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $lastDate = new DateTime($result['last_due_date'] ?? $parentAccount['due_date']);
        $targetDate = new DateTime();
        $targetDate->add(new DateInterval('P' . $monthsAhead . 'M'));
        
        $currentDate = clone $lastDate;
        $count = 0;
        $maxInstances = 100; // Limite de segurança
        
        while ($currentDate < $targetDate && $count < $maxInstances) {
            // Calcular próxima data
            switch ($parentAccount['recurrence_type']) {
                case 'daily':
                    $currentDate->add(new DateInterval('P' . $parentAccount['recurrence_interval'] . 'D'));
                    break;
                case 'weekly':
                    $currentDate->add(new DateInterval('P' . ($parentAccount['recurrence_interval'] * 7) . 'D'));
                    break;
                case 'monthly':
                    $currentDate->add(new DateInterval('P' . $parentAccount['recurrence_interval'] . 'M'));
                    break;
                case 'yearly':
                    $currentDate->add(new DateInterval('P' . $parentAccount['recurrence_interval'] . 'Y'));
                    break;
            }
            
            // Verificar se já existe uma instância nesta data
            $stmt = $this->db->prepare("
                SELECT id FROM accounts 
                WHERE parent_id = ? AND due_date = ?
            ");
            $stmt->execute([$parentId, $currentDate->format('Y-m-d')]);
            
            if (!$stmt->fetch()) {
                // Ajustar para dia útil se necessário
                $adjustedDate = $currentDate;
                if ($parentAccount['adjust_business_day']) {
                    $adjustedDate = $this->adjustToBusinessDay(clone $currentDate);
                }
                
                // Criar nova instância
                $newAccountData = [
                    'title' => $parentAccount['title'],
                    'description' => $parentAccount['description'],
                    'amount' => $parentAccount['amount'],
                    'type' => $parentAccount['type'],
                    'category_id' => $parentAccount['category_id'],
                    'due_date' => $adjustedDate->format('Y-m-d'),
                    'parent_id' => $parentId,
                    'is_recurring' => false,
                    'status' => 'pending'
                ];
                
                $this->create($newAccountData);
            }
            
            $count++;
        }
        
        return $count;
    }
    
    /**
     * Ajustar data para próximo dia útil
     */
    private function adjustToBusinessDay($date) {
        $dayOfWeek = $date->format('w');
        
        // Se for sábado (6) ou domingo (0)
        if ($dayOfWeek == 6) {
            $date->add(new DateInterval('P2D')); // Adicionar 2 dias (segunda)
        } elseif ($dayOfWeek == 0) {
            $date->add(new DateInterval('P1D')); // Adicionar 1 dia (segunda)
        }
        
        return $date;
    }
    
    /**
     * Adicionar entrada no histórico
     */
    private function addHistory($accountId, $action, $fieldName = null, $oldValue = null, $newValue = null, $notes = null) {
        $sql = "INSERT INTO account_history (account_id, action, field_name, old_value, new_value, notes) 
                VALUES (:account_id, :action, :field_name, :old_value, :new_value, :notes)";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':account_id' => $accountId,
            ':action' => $action,
            ':field_name' => $fieldName,
            ':old_value' => $oldValue,
            ':new_value' => $newValue,
            ':notes' => $notes
        ]);
    }
    
    /**
     * Buscar histórico de uma conta
     */
    public function getHistory($accountId) {
        $sql = "SELECT * FROM account_history 
                WHERE account_id = :account_id 
                ORDER BY created_at DESC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':account_id' => $accountId]);
        
        return $stmt->fetchAll();
    }
    
    /**
     * Estatísticas do dashboard
     */
    public function getDashboardStats() {
        $stats = [];
        
        // Próximos 7 dias
        $stmt = $this->db->prepare("
            SELECT COUNT(*) as count, COALESCE(SUM(amount), 0) as total 
            FROM accounts 
            WHERE status = 'pending' 
            AND due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
        ");
        $stmt->execute();
        $upcoming = $stmt->fetch();
        $stats['upcoming'] = $upcoming;
        
        // Atrasadas
        $stmt = $this->db->prepare("
            SELECT COUNT(*) as count, COALESCE(SUM(amount), 0) as total 
            FROM accounts 
            WHERE status IN ('pending', 'overdue') AND due_date < CURDATE()
        ");
        $stmt->execute();
        $overdue = $stmt->fetch();
        $stats['overdue'] = $overdue;
        
        // Pagas este mês
        $stmt = $this->db->prepare("
            SELECT COUNT(*) as count, COALESCE(SUM(paid_amount), 0) as total 
            FROM accounts 
            WHERE status = 'paid' 
            AND MONTH(paid_date) = MONTH(CURDATE()) 
            AND YEAR(paid_date) = YEAR(CURDATE())
        ");
        $stmt->execute();
        $paid = $stmt->fetch();
        $stats['paid_this_month'] = $paid;
        
        // Total pendente
        $stmt = $this->db->prepare("
            SELECT COUNT(*) as count, COALESCE(SUM(amount), 0) as total 
            FROM accounts 
            WHERE status = 'pending'
        ");
        $stmt->execute();
        $pending = $stmt->fetch();
        $stats['pending'] = $pending;
        
        return $stats;
    }

    /**
     * Atualizar status automático das contas (pendente -> atrasado)
     */
    public function updateOverdueAccounts() {
        $today = date('Y-m-d');
        
        $stmt = $this->db->prepare("
            UPDATE accounts 
            SET status = 'overdue', updated_at = CURRENT_TIMESTAMP
            WHERE status = 'pending' 
            AND due_date < ?
        ");
        
        return $stmt->execute([$today]);
    }

    /**
     * Obter contas por status
     */
    public function getAccountsByStatus($status, $limit = null) {
        $sql = "
            SELECT a.*, c.name as category_name, c.color as category_color
            FROM accounts a
            LEFT JOIN categories c ON a.category_id = c.id
            WHERE a.status = ?
            ORDER BY a.due_date ASC
        ";
        
        if ($limit) {
            $sql .= " LIMIT " . intval($limit);
        }
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$status]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Obter fluxo de caixa para período específico
     */
    public function getCashFlow($startDate, $endDate, $includeRecurring = true) {
        // Gerar instâncias futuras se necessário
        if ($includeRecurring) {
            $this->generateFutureInstancesForPeriod($startDate, $endDate);
        }

        $stmt = $this->db->prepare("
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
            AND (a.is_recurring = 0 OR (a.is_recurring = 1 AND a.parent_id IS NULL))
            ORDER BY a.due_date ASC, a.amount DESC
        ");
        
        $stmt->execute([$startDate, $endDate]);
        $accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Calcular totais
        $totals = [
            'total_income' => 0,
            'total_expense' => 0,
            'total_pending' => 0,
            'total_paid' => 0,
            'total_overdue' => 0,
            'count_pending' => 0,
            'count_paid' => 0,
            'count_overdue' => 0
        ];
        
        foreach ($accounts as $account) {
            if ($account['type'] === 'income') {
                $totals['total_income'] += $account['amount'];
            } else {
                $totals['total_expense'] += abs($account['amount']);
            }
            
            switch ($account['status']) {
                case 'pending':
                    $totals['total_pending'] += $account['amount'];
                    $totals['count_pending']++;
                    break;
                case 'paid':
                    $totals['total_paid'] += $account['paid_amount'] ?? $account['amount'];
                    $totals['count_paid']++;
                    break;
                case 'overdue':
                    $totals['total_overdue'] += $account['amount'];
                    $totals['count_overdue']++;
                    break;
            }
        }
        
        $totals['net_flow'] = $totals['total_income'] - $totals['total_expense'];
        
        return [
            'accounts' => $accounts,
            'totals' => $totals,
            'period' => [
                'start' => $startDate,
                'end' => $endDate
            ]
        ];
    }

    /**
     * Gerar instâncias futuras para período específico
     */
    private function generateFutureInstancesForPeriod($startDate, $endDate) {
        // Buscar contas recorrentes eternas (sem data fim)
        $stmt = $this->db->prepare("
            SELECT id FROM accounts 
            WHERE is_recurring = 1 
            AND parent_id IS NULL 
            AND recurrence_end_date IS NULL
        ");
        $stmt->execute();
        $recurringAccounts = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        foreach ($recurringAccounts as $parentId) {
            $this->generateFutureInstancesUntilDate($parentId, $endDate);
        }
    }

    /**
     * Gerar instâncias até uma data específica
     */
    private function generateFutureInstancesUntilDate($parentId, $targetDate) {
        $parentAccount = $this->findById($parentId);
        if (!$parentAccount || !$parentAccount['is_recurring'] || $parentAccount['recurrence_end_date']) {
            return false;
        }
        
        // Buscar última instância existente
        $stmt = $this->db->prepare("
            SELECT MAX(due_date) as last_due_date 
            FROM accounts 
            WHERE parent_id = ? OR id = ?
        ");
        $stmt->execute([$parentId, $parentId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $lastDate = new DateTime($result['last_due_date'] ?? $parentAccount['due_date']);
        $targetDateTime = new DateTime($targetDate);
        
        $currentDate = clone $lastDate;
        $count = 0;
        $maxInstances = 200; // Limite de segurança aumentado
        
        while ($currentDate < $targetDateTime && $count < $maxInstances) {
            // Calcular próxima data
            switch ($parentAccount['recurrence_type']) {
                case 'daily':
                    $currentDate->add(new DateInterval('P' . $parentAccount['recurrence_interval'] . 'D'));
                    break;
                case 'weekly':
                    $currentDate->add(new DateInterval('P' . ($parentAccount['recurrence_interval'] * 7) . 'D'));
                    break;
                case 'monthly':
                    $currentDate->add(new DateInterval('P' . $parentAccount['recurrence_interval'] . 'M'));
                    break;
                case 'yearly':
                    $currentDate->add(new DateInterval('P' . $parentAccount['recurrence_interval'] . 'Y'));
                    break;
            }
            
            // Verificar se já existe uma instância nesta data
            $stmt = $this->db->prepare("
                SELECT id FROM accounts 
                WHERE parent_id = ? AND due_date = ?
            ");
            $stmt->execute([$parentId, $currentDate->format('Y-m-d')]);
            
            if (!$stmt->fetch()) {
                // Ajustar para dia útil se necessário
                $adjustedDate = $currentDate;
                if ($parentAccount['adjust_business_day']) {
                    $adjustedDate = $this->adjustToBusinessDay(clone $currentDate);
                }
                
                // Criar nova instância
                $newAccountData = [
                    'title' => $parentAccount['title'],
                    'description' => $parentAccount['description'],
                    'amount' => $parentAccount['amount'],
                    'type' => $parentAccount['type'],
                    'category_id' => $parentAccount['category_id'],
                    'due_date' => $adjustedDate->format('Y-m-d'),
                    'parent_id' => $parentId,
                    'is_recurring' => false,
                    'status' => 'pending'
                ];
                
                $this->create($newAccountData);
            }
            
            $count++;
        }
        
        return $count;
    }

    /**
     * Registrar histórico de mudanças
     */
    private function logAccountHistory($accountId, $action, $fieldName = null, $oldValue = null, $newValue = null, $notes = null) {
        return $this->addHistory($accountId, $action, $fieldName, $oldValue, $newValue, $notes);
    }
    
    /**
     * Estatísticas simplificadas
     */
    public function getStats() {
        $currentMonth = date('Y-m-01');
        $nextMonth = date('Y-m-01', strtotime('+1 month'));
        $today = date('Y-m-d');
        $nextWeek = date('Y-m-d', strtotime('+7 days'));
        
        // Estatísticas gerais
        $sql = "SELECT 
                    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count,
                    SUM(CASE WHEN status = 'pending' THEN amount ELSE 0 END) as pending_amount,
                    SUM(CASE WHEN status = 'overdue' THEN 1 ELSE 0 END) as overdue_count,
                    SUM(CASE WHEN status = 'overdue' THEN amount ELSE 0 END) as overdue_amount,
                    SUM(CASE WHEN status = 'paid' AND paid_date >= ? THEN 1 ELSE 0 END) as paid_this_month_count,
                    SUM(CASE WHEN status = 'paid' AND paid_date >= ? THEN amount ELSE 0 END) as paid_this_month_amount,
                    SUM(CASE WHEN status = 'pending' AND due_date BETWEEN ? AND ? THEN amount ELSE 0 END) as upcoming_amount
                FROM accounts";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$currentMonth, $currentMonth, $today, $nextWeek]);
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Contar contas com filtros
     */
    public function count($filters = []) {
        $sql = "SELECT COUNT(*) as total FROM accounts a 
                LEFT JOIN categories c ON a.category_id = c.id 
                WHERE 1=1";
        $params = [];
        
        // Aplicar filtros
        if (!empty($filters['category_id'])) {
            $sql .= " AND a.category_id = ?";
            $params[] = $filters['category_id'];
        }
        
        if (!empty($filters['status'])) {
            $sql .= " AND a.status = ?";
            $params[] = $filters['status'];
        }
        
        if (!empty($filters['start_date'])) {
            $sql .= " AND a.due_date >= ?";
            $params[] = $filters['start_date'];
        }
        
        if (!empty($filters['end_date'])) {
            $sql .= " AND a.due_date <= ?";
            $params[] = $filters['end_date'];
        }
        
        if (!empty($filters['search'])) {
            $sql .= " AND (a.title LIKE ? OR a.description LIKE ? OR a.payee LIKE ?)";
            $searchTerm = '%' . $filters['search'] . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }
        
        // Filtro por tipo de conta
        if (!empty($filters['account_type'])) {
            if ($filters['account_type'] === 'a_pagar') {
                $sql .= " AND a.amount < 0";
            } elseif ($filters['account_type'] === 'a_receber') {
                $sql .= " AND a.amount > 0";
            }
        }
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $result['total'];
    }
    
    /**
     * Obter estatísticas por período específico
     */
    public function getStatsByPeriod($startDate, $endDate) {
        $sql = "SELECT 
                COUNT(*) as total_count,
                COALESCE(SUM(CASE WHEN status = 'paid' THEN paid_amount ELSE 0 END), 0) as paid_amount,
                COALESCE(SUM(CASE WHEN status = 'pending' THEN amount ELSE 0 END), 0) as pending_amount,
                COALESCE(SUM(CASE WHEN status = 'overdue' THEN amount ELSE 0 END), 0) as overdue_amount,
                COALESCE(SUM(amount), 0) as total_amount
                FROM accounts 
                WHERE due_date BETWEEN :start_date AND :end_date";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':start_date' => $startDate,
            ':end_date' => $endDate
        ]);
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Obter resumo mensal das contas
     */
    public function getMonthlySummary() {
        $currentMonth = date('Y-m');
        
        // Receitas do mês
        $stmt = $this->db->prepare("
            SELECT COALESCE(SUM(amount), 0) as total
            FROM accounts 
            WHERE amount >= 0 
            AND DATE_FORMAT(due_date, '%Y-%m') = :month
            AND status = 'paid'
        ");
        $stmt->execute([':month' => $currentMonth]);
        $totalIncome = $stmt->fetchColumn();
        
        // Despesas do mês
        $stmt = $this->db->prepare("
            SELECT COALESCE(SUM(ABS(amount)), 0) as total
            FROM accounts 
            WHERE amount < 0 
            AND DATE_FORMAT(due_date, '%Y-%m') = :month
            AND status = 'paid'
        ");
        $stmt->execute([':month' => $currentMonth]);
        $totalExpenses = $stmt->fetchColumn();
        
        // Contas pagas no mês
        $stmt = $this->db->prepare("
            SELECT COUNT(*) as count
            FROM accounts 
            WHERE status = 'paid'
            AND DATE_FORMAT(paid_date, '%Y-%m') = :month
        ");
        $stmt->execute([':month' => $currentMonth]);
        $paidCount = $stmt->fetchColumn();
        
        return [
            'total_income' => $totalIncome,
            'total_expenses' => $totalExpenses,
            'net_balance' => $totalIncome - $totalExpenses,
            'paid_count' => $paidCount
        ];
    }

    /**
     * Calcular número da instância de uma conta recorrente
     */
    public function getInstanceNumber($accountId) {
        $account = $this->getById($accountId);
        if (!$account) {
            return null;
        }

        // Se a conta tem parent_id, é uma instância filha
        if ($account['parent_id']) {
            $parentId = $account['parent_id'];
            
            // Buscar todas as instâncias (incluindo a conta pai)
            $stmt = $this->db->prepare("
                (SELECT id, due_date, 'parent' as type FROM accounts WHERE id = :parent_id1)
                UNION ALL
                (SELECT id, due_date, 'child' as type FROM accounts WHERE parent_id = :parent_id2)
                ORDER BY due_date ASC
            ");
            $stmt->execute([':parent_id1' => $parentId, ':parent_id2' => $parentId]);
            $instances = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Encontrar a posição da conta atual
            $position = 1;
            foreach ($instances as $instance) {
                if ($instance['id'] == $accountId) {
                    return [
                        'current' => $position,
                        'total' => count($instances),
                        'is_parent' => false
                    ];
                }
                $position++;
            }
        } 
        // Se a conta é recorrente e não tem parent_id, é a conta pai
        elseif ($account['is_recurring']) {
            // Buscar todas as instâncias filhas
            $stmt = $this->db->prepare("
                SELECT COUNT(*) as total FROM accounts WHERE parent_id = :account_id
            ");
            $stmt->execute([':account_id' => $accountId]);
            $childCount = $stmt->fetchColumn();
            
            return [
                'current' => 1,
                'total' => $childCount + 1, // +1 para incluir a conta pai
                'is_parent' => true
            ];
        }
        
        // Se não é recorrente, retorna null
        return null;
    }
    
    /**
     * Propagar alterações da conta pai para todas as contas filhas
     */
    public function propagateChangesToChildren($parentId, $newData, $currentData) {
        // Verificar se a conta pai existe e é recorrente
        $parent = $this->findById($parentId);
        if (!$parent || !$parent['is_recurring']) {
            return false;
        }
        
        // Campos que devem ser propagados para as instâncias
        $propagatedFields = ['title', 'description', 'category_id', 'payee', 'amount'];
        $updateFields = [];
        $updateParams = [':parent_id' => $parentId];
        
        foreach ($propagatedFields as $field) {
            if (isset($newData[$field]) && $currentData[$field] != $newData[$field]) {
                $updateFields[] = "$field = :$field";
                $updateParams[":$field"] = $newData[$field];
            }
        }
        
        // Se não há campos para atualizar, retornar
        if (empty($updateFields)) {
            return true;
        }
        
        // Atualizar todas as contas filhas
        $sql = "UPDATE accounts SET 
                " . implode(', ', $updateFields) . ",
                updated_at = CURRENT_TIMESTAMP
                WHERE parent_id = :parent_id";
        
        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute($updateParams);
        
        if ($result) {
            // Registrar no histórico das contas filhas
            $children = $this->getRecurringInstances($parentId);
            foreach ($children as $child) {
                foreach ($propagatedFields as $field) {
                    if (isset($newData[$field]) && $child[$field] != $newData[$field]) {
                        $this->addHistory(
                            $child['id'], 
                            'updated', 
                            $field, 
                            $child[$field], 
                            $newData[$field], 
                            'Atualizado automaticamente pela conta pai'
                        );
                    }
                }
            }
        }
        
        return $result;
    }

    /**
     * Atualizar o valor (amount) de todas as contas filhas quando a conta pai for modificada
     * Isso garante que mudanças de tipo (a receber/a pagar) sejam propagadas
     * @deprecated Use propagateChangesToChildren instead
     */
    public function updateChildrenAmount($parentId, $newAmount) {
        // Verificar se a conta pai existe e é recorrente
        $parent = $this->findById($parentId);
        if (!$parent || !$parent['is_recurring']) {
            return false;
        }
        
        // Atualizar todas as contas filhas com o novo valor
        $sql = "UPDATE accounts SET 
                amount = :amount,
                updated_at = CURRENT_TIMESTAMP
                WHERE parent_id = :parent_id";
        
        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute([
            ':amount' => $newAmount,
            ':parent_id' => $parentId
        ]);
        
        if ($result) {
            // Registrar no histórico das contas filhas
            $children = $this->getRecurringInstances($parentId);
            foreach ($children as $child) {
                if ($child['amount'] != $newAmount) {
                    $this->addHistory(
                        $child['id'], 
                        'updated', 
                        'amount', 
                        $child['amount'], 
                        $newAmount, 
                        'Valor atualizado automaticamente pela conta pai'
                    );
                }
            }
        }
        
        return $result;
    }
}