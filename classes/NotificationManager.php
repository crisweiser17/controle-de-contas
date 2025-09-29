<?php
/**
 * Gerenciador de notificações
 */

class NotificationManager {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    /**
     * Criar notificação
     */
    public function create($accountId, $type, $recipient, $subject, $message) {
        $sql = "INSERT INTO notifications (account_id, type, recipient, subject, message) 
                VALUES (:account_id, :type, :recipient, :subject, :message)";
        
        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute([
            ':account_id' => $accountId,
            ':type' => $type,
            ':recipient' => $recipient,
            ':subject' => $subject,
            ':message' => $message
        ]);
        
        return $result ? $this->db->lastInsertId() : false;
    }
    
    /**
     * Enviar notificação por email
     */
    public function sendEmail($notificationId) {
        $notification = $this->getNotification($notificationId);
        if (!$notification || $notification['type'] !== 'email') {
            return false;
        }
        
        try {
            // Configurar PHPMailer ou usar mail() nativo
            $headers = [
                'From: ' . SMTP_FROM_NAME . ' <' . SMTP_FROM_EMAIL . '>',
                'Reply-To: ' . SMTP_FROM_EMAIL,
                'Content-Type: text/html; charset=UTF-8',
                'MIME-Version: 1.0'
            ];
            
            $success = mail(
                $notification['recipient'],
                $notification['subject'],
                $notification['message'],
                implode("\r\n", $headers)
            );
            
            if ($success) {
                $this->markAsSent($notificationId);
                return true;
            } else {
                $this->markAsFailed($notificationId);
                return false;
            }
            
        } catch (Exception $e) {
            $this->markAsFailed($notificationId);
            error_log("Erro ao enviar email: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Enviar notificação via WhatsApp (Evolution API)
     */
    public function sendWhatsApp($notificationId) {
        $notification = $this->getNotification($notificationId);
        if (!$notification || $notification['type'] !== 'whatsapp') {
            return false;
        }
        
        if (empty(WHATSAPP_API_URL) || empty(WHATSAPP_API_KEY)) {
            error_log("WhatsApp API não configurada");
            return false;
        }
        
        try {
            $data = [
                'number' => $notification['recipient'],
                'message' => $notification['message']
            ];
            
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, WHATSAPP_API_URL . '/send-message');
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'Authorization: Bearer ' . WHATSAPP_API_KEY
            ]);
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            if ($httpCode === 200) {
                $this->markAsSent($notificationId);
                return true;
            } else {
                $this->markAsFailed($notificationId);
                error_log("Erro WhatsApp API: HTTP {$httpCode} - {$response}");
                return false;
            }
            
        } catch (Exception $e) {
            $this->markAsFailed($notificationId);
            error_log("Erro ao enviar WhatsApp: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Processar notificações pendentes
     */
    public function processPendingNotifications() {
        $sql = "SELECT * FROM notifications WHERE status = 'pending' ORDER BY created_at ASC LIMIT 50";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        $notifications = $stmt->fetchAll();
        
        $processed = 0;
        foreach ($notifications as $notification) {
            switch ($notification['type']) {
                case 'email':
                    if ($this->sendEmail($notification['id'])) {
                        $processed++;
                    }
                    break;
                    
                case 'whatsapp':
                    if ($this->sendWhatsApp($notification['id'])) {
                        $processed++;
                    }
                    break;
            }
            
            // Pequena pausa entre envios
            usleep(500000); // 0.5 segundos
        }
        
        return $processed;
    }
    
    /**
     * Gerar notificações de vencimento
     */
    public function generateDueNotifications() {
        $daysBefore = $this->getSetting('notification_days_before', 3);
        
        $sql = "SELECT a.*, c.name as category_name 
                FROM accounts a 
                LEFT JOIN categories c ON a.category_id = c.id 
                WHERE a.status = 'pending' 
                AND a.due_date = DATE_ADD(CURDATE(), INTERVAL :days_before DAY)
                AND a.id NOT IN (
                    SELECT DISTINCT account_id 
                    FROM notifications 
                    WHERE DATE(created_at) = CURDATE()
                )";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':days_before' => $daysBefore]);
        $accounts = $stmt->fetchAll();
        
        $generated = 0;
        foreach ($accounts as $account) {
            // Gerar notificação por email (se configurado)
            if ($this->getSetting('enable_email_notifications', 1) && !empty(SMTP_FROM_EMAIL)) {
                $subject = "Lembrete: Conta vence em {$daysBefore} dias";
                $message = $this->generateEmailTemplate($account, $daysBefore);
                
                $this->create(
                    $account['id'],
                    'email',
                    SMTP_FROM_EMAIL, // Ou email do usuário
                    $subject,
                    $message
                );
                $generated++;
            }
            
            // Gerar notificação por WhatsApp (se configurado)
            if ($this->getSetting('enable_whatsapp_notifications', 0) && !empty(WHATSAPP_API_URL)) {
                $message = $this->generateWhatsAppMessage($account, $daysBefore);
                
                $this->create(
                    $account['id'],
                    'whatsapp',
                    '5511999999999', // Número do usuário (configurar)
                    null,
                    $message
                );
                $generated++;
            }
        }
        
        return $generated;
    }
    
    /**
     * Template de email para notificação
     */
    private function generateEmailTemplate($account, $daysBefore) {
        $dueDate = date('d/m/Y', strtotime($account['due_date']));
        $amount = number_format($account['amount'], 2, ',', '.');
        
        return "
        <html>
        <body style='font-family: Arial, sans-serif;'>
            <h2 style='color: #3B82F6;'>Lembrete de Vencimento</h2>
            <p>Olá!</p>
            <p>Este é um lembrete de que a seguinte conta vence em <strong>{$daysBefore} dias</strong>:</p>
            
            <div style='background: #F3F4F6; padding: 20px; border-radius: 8px; margin: 20px 0;'>
                <h3 style='margin: 0 0 10px 0; color: #1F2937;'>{$account['title']}</h3>
                <p style='margin: 5px 0;'><strong>Valor:</strong> R$ {$amount}</p>
                <p style='margin: 5px 0;'><strong>Vencimento:</strong> {$dueDate}</p>
                " . ($account['payee'] ? "<p style='margin: 5px 0;'><strong>Favorecido:</strong> {$account['payee']}</p>" : "") . "
                " . ($account['category_name'] ? "<p style='margin: 5px 0;'><strong>Categoria:</strong> {$account['category_name']}</p>" : "") . "
                " . ($account['description'] ? "<p style='margin: 5px 0;'><strong>Descrição:</strong> {$account['description']}</p>" : "") . "
            </div>
            
            <p>Não esqueça de efetuar o pagamento!</p>
            <p>--<br>" . APP_NAME . "</p>
        </body>
        </html>";
    }
    
    /**
     * Mensagem para WhatsApp
     */
    private function generateWhatsAppMessage($account, $daysBefore) {
        $dueDate = date('d/m/Y', strtotime($account['due_date']));
        $amount = number_format($account['amount'], 2, ',', '.');
        
        $message = "🔔 *Lembrete de Vencimento*\n\n";
        $message .= "A conta *{$account['title']}* vence em *{$daysBefore} dias*!\n\n";
        $message .= "💰 Valor: R$ {$amount}\n";
        $message .= "📅 Vencimento: {$dueDate}\n";
        
        if ($account['payee']) {
            $message .= "👤 Favorecido: {$account['payee']}\n";
        }
        
        if ($account['category_name']) {
            $message .= "📂 Categoria: {$account['category_name']}\n";
        }
        
        $message .= "\nNão esqueça de efetuar o pagamento! 💳";
        
        return $message;
    }
    
    /**
     * Buscar notificação por ID
     */
    private function getNotification($id) {
        $sql = "SELECT * FROM notifications WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        
        return $stmt->fetch();
    }
    
    /**
     * Marcar notificação como enviada
     */
    private function markAsSent($id) {
        $sql = "UPDATE notifications SET status = 'sent', sent_at = CURRENT_TIMESTAMP WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }
    
    /**
     * Marcar notificação como falhou
     */
    private function markAsFailed($id) {
        $sql = "UPDATE notifications SET status = 'failed' WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }
    
    /**
     * Buscar configuração
     */
    private function getSetting($key, $default = null) {
        $sql = "SELECT setting_value FROM settings WHERE setting_key = :key";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':key' => $key]);
        $result = $stmt->fetch();
        
        return $result ? $result['setting_value'] : $default;
    }
}