<?php
/**
 * Modelo para gerenciamento de categorias
 */

class Category {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    /**
     * Criar nova categoria
     */
    public function create($data) {
        $sql = "INSERT INTO categories (name, description, color, icon) 
                VALUES (:name, :description, :color, :icon)";
        
        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute([
            ':name' => $data['name'],
            ':description' => $data['description'] ?? null,
            ':color' => $data['color'] ?? '#3B82F6',
            ':icon' => $data['icon'] ?? 'folder'
        ]);
        
        return $result ? $this->db->lastInsertId() : false;
    }
    
    /**
     * Buscar categoria por ID
     */
    public function findById($id) {
        $sql = "SELECT * FROM categories WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        
        return $stmt->fetch();
    }
    
    /**
     * Listar todas as categorias
     */
    public function getAll($search = '', $orderBy = 'name', $orderDir = 'ASC') {
        // Validar parâmetros de ordenação para evitar SQL injection
        $allowedOrderBy = ['name', 'created_at', 'updated_at'];
        $allowedOrderDir = ['ASC', 'DESC'];
        
        if (!in_array($orderBy, $allowedOrderBy)) {
            $orderBy = 'name';
        }
        
        if (!in_array(strtoupper($orderDir), $allowedOrderDir)) {
            $orderDir = 'ASC';
        }
        
        $sql = "SELECT c.*, 
                COUNT(a.id) as account_count,
                COALESCE(SUM(CASE WHEN a.status = 'pending' THEN a.amount ELSE 0 END), 0) as pending_amount
                FROM categories c 
                LEFT JOIN accounts a ON c.id = a.category_id";
        
        $params = [];
        
        // Adicionar filtro de busca se fornecido
        if (!empty($search)) {
            $sql .= " WHERE c.name LIKE :search1 OR c.description LIKE :search2";
            $params['search1'] = '%' . $search . '%';
            $params['search2'] = '%' . $search . '%';
        }
        
        $sql .= " GROUP BY c.id ORDER BY c." . $orderBy . " " . $orderDir;
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        
        return $stmt->fetchAll();
    }
    
    /**
     * Atualizar categoria
     */
    public function update($id, $data) {
        $sql = "UPDATE categories SET 
                name = :name, 
                description = :description, 
                color = :color, 
                icon = :icon,
                updated_at = CURRENT_TIMESTAMP
                WHERE id = :id";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':id' => $id,
            ':name' => $data['name'],
            ':description' => $data['description'] ?? null,
            ':color' => $data['color'] ?? '#3B82F6',
            ':icon' => $data['icon'] ?? 'folder'
        ]);
    }
    
    /**
     * Excluir categoria
     */
    public function delete($id) {
        // Verificar se há contas usando esta categoria
        $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM accounts WHERE category_id = :id");
        $stmt->execute([':id' => $id]);
        $result = $stmt->fetch();
        
        if ($result['count'] > 0) {
            return ['error' => 'Não é possível excluir categoria que possui contas associadas'];
        }
        
        $sql = "DELETE FROM categories WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }
    
    /**
     * Verificar se nome da categoria já existe
     */
    public function nameExists($name, $excludeId = null) {
        $sql = "SELECT COUNT(*) as count FROM categories WHERE name = :name";
        $params = [':name' => $name];
        
        if ($excludeId) {
            $sql .= " AND id != :exclude_id";
            $params[':exclude_id'] = $excludeId;
        }
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch();
        
        return $result['count'] > 0;
    }
    
    /**
     * Verificar se nome da categoria é duplicado (alias para nameExists)
     */
    public function isDuplicateName($name, $excludeId = null) {
        return $this->nameExists($name, $excludeId);
    }
    
    /**
     * Buscar categorias para select/dropdown
     */
    public function getForSelect() {
        $sql = "SELECT id, name, color FROM categories ORDER BY name ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }
    
    /**
     * Estatísticas por categoria
     */
    public function getStats($period = 'all_pending') {
        $dateCondition = '';
        
        switch ($period) {
            case 'current_month':
                $dateCondition = "AND MONTH(a.due_date) = MONTH(CURDATE()) AND YEAR(a.due_date) = YEAR(CURDATE())";
                break;
            case 'last_month':
                $dateCondition = "AND MONTH(a.due_date) = MONTH(DATE_SUB(CURDATE(), INTERVAL 1 MONTH)) AND YEAR(a.due_date) = YEAR(DATE_SUB(CURDATE(), INTERVAL 1 MONTH))";
                break;
            case 'current_year':
                $dateCondition = "AND YEAR(a.due_date) = YEAR(CURDATE())";
                break;
            case 'all_pending':
                // Para o dashboard, mostrar todas as contas pendentes independente da data
                $dateCondition = "";
                break;
        }
        
        $sql = "SELECT 
                c.id, c.name, c.color,
                COUNT(a.id) as total_accounts,
                COALESCE(SUM(a.amount), 0) as total_amount,
                COALESCE(SUM(CASE WHEN a.status = 'paid' THEN a.paid_amount ELSE 0 END), 0) as paid_amount,
                COALESCE(SUM(CASE WHEN a.status = 'pending' THEN a.amount ELSE 0 END), 0) as pending_amount,
                COALESCE(COUNT(CASE WHEN a.status = 'pending' THEN 1 END), 0) as pending_count,
                COALESCE(SUM(CASE WHEN a.status = 'overdue' THEN a.amount ELSE 0 END), 0) as overdue_amount
                FROM categories c 
                LEFT JOIN accounts a ON c.id = a.category_id {$dateCondition}
                GROUP BY c.id 
                HAVING pending_count > 0 OR overdue_amount > 0
                ORDER BY pending_amount DESC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }
    
    /**
     * Obter estatísticas por período específico
     */
    public function getStatsByPeriod($startDate, $endDate) {
        $sql = "SELECT 
                c.id, c.name, c.color,
                COUNT(a.id) as account_count,
                COALESCE(SUM(a.amount), 0) as total_amount,
                COALESCE(SUM(CASE WHEN a.status = 'paid' THEN a.paid_amount ELSE 0 END), 0) as paid_amount,
                COALESCE(SUM(CASE WHEN a.status IN ('pending', 'overdue') THEN a.amount ELSE 0 END), 0) as pending_amount
                FROM categories c 
                LEFT JOIN accounts a ON c.id = a.category_id 
                WHERE a.due_date BETWEEN :start_date AND :end_date
                GROUP BY c.id 
                HAVING account_count > 0
                ORDER BY total_amount DESC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':start_date' => $startDate,
            ':end_date' => $endDate
        ]);
        
        return $stmt->fetchAll();
    }
}