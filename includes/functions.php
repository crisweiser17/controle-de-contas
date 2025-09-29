<?php

/**
 * Formatar valor monetário
 */
function formatCurrency($value) {
    return 'R$ ' . number_format($value, 2, ',', '.');
}

/**
 * Formatar data
 */
function formatDate($date, $format = 'd/m/Y') {
    if (!$date) return '-';
    
    $dateObj = new DateTime($date);
    return $dateObj->format($format);
}

/**
 * Formatar data e hora
 */
function formatDateTime($datetime, $format = 'd/m/Y H:i') {
    if (!$datetime) return '-';
    
    $dateObj = new DateTime($datetime);
    return $dateObj->format($format);
}

/**
 * Gerar badge de status
 */
function getStatusBadge($status) {
    $badges = [
        'pending' => '<span class="inline-flex items-center gap-x-1.5 py-1.5 px-3 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800 dark:bg-yellow-800/30 dark:text-yellow-500">
                        <span class="size-1.5 inline-block rounded-full bg-yellow-800 dark:bg-yellow-500"></span>
                        Pendente
                      </span>',
        'paid' => '<span class="inline-flex items-center gap-x-1.5 py-1.5 px-3 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-800/30 dark:text-green-500">
                     <span class="size-1.5 inline-block rounded-full bg-green-800 dark:bg-green-500"></span>
                     Pago
                   </span>',
        'overdue' => '<span class="inline-flex items-center gap-x-1.5 py-1.5 px-3 rounded-full text-xs font-medium bg-red-100 text-red-800 dark:bg-red-800/30 dark:text-red-500">
                        <span class="size-1.5 inline-block rounded-full bg-red-800 dark:bg-red-500"></span>
                        Atrasado
                      </span>',
        'cancelled' => '<span class="inline-flex items-center gap-x-1.5 py-1.5 px-3 rounded-full text-xs font-medium bg-gray-100 text-gray-800 dark:bg-gray-800/30 dark:text-gray-500">
                          <span class="size-1.5 inline-block rounded-full bg-gray-800 dark:bg-gray-500"></span>
                          Cancelado
                        </span>'
    ];
    
    return $badges[$status] ?? $badges['pending'];
}

/**
 * Verificar se uma data está próxima (próximos 7 dias)
 */
function isUpcoming($date, $days = 7) {
    $dueDate = new DateTime($date);
    $today = new DateTime();
    $limitDate = new DateTime("+{$days} days");
    
    return $dueDate >= $today && $dueDate <= $limitDate;
}

/**
 * Verificar se uma data está atrasada
 */
function isOverdue($date) {
    $dueDate = new DateTime($date);
    $today = new DateTime();
    
    return $dueDate < $today;
}

/**
 * Calcular diferença em dias
 */
function daysDifference($date1, $date2 = null) {
    if (!$date2) $date2 = date('Y-m-d');
    
    $d1 = new DateTime($date1);
    $d2 = new DateTime($date2);
    
    return $d1->diff($d2)->days;
}

/**
 * Sanitizar entrada de dados
 */
function sanitizeInput($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Validar email
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Gerar token CSRF
 */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verificar token CSRF
 */
function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Redirecionar com mensagem
 */
function redirectWithMessage($url, $message, $type = 'success') {
    $_SESSION[$type . '_message'] = $message;
    header("Location: $url");
    exit;
}

/**
 * Obter mensagem da sessão
 */
function getSessionMessage($type) {
    if (isset($_SESSION[$type . '_message'])) {
        $message = $_SESSION[$type . '_message'];
        unset($_SESSION[$type . '_message']);
        return $message;
    }
    return null;
}

/**
 * Truncar texto
 */
function truncateText($text, $length = 100, $suffix = '...') {
    if (strlen($text) <= $length) {
        return $text;
    }
    
    return substr($text, 0, $length) . $suffix;
}

/**
 * Converter bytes para formato legível
 */
function formatBytes($bytes, $precision = 2) {
    $units = array('B', 'KB', 'MB', 'GB', 'TB');
    
    for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
        $bytes /= 1024;
    }
    
    return round($bytes, $precision) . ' ' . $units[$i];
}

/**
 * Gerar slug a partir de texto
 */
function generateSlug($text) {
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9\s-]/', '', $text);
    $text = preg_replace('/[\s-]+/', '-', $text);
    return trim($text, '-');
}

/**
 * Verificar se é um dia útil
 */
function isWeekday($date) {
    $dayOfWeek = date('N', strtotime($date));
    return $dayOfWeek >= 1 && $dayOfWeek <= 5;
}

/**
 * Obter próximo dia útil
 */
function getNextWeekday($date) {
    $dateObj = new DateTime($date);
    
    while (!isWeekday($dateObj->format('Y-m-d'))) {
        $dateObj->add(new DateInterval('P1D'));
    }
    
    return $dateObj->format('Y-m-d');
}

/**
 * Calcular dias em atraso
 */
function getDaysOverdue($dueDate) {
    $due = new DateTime($dueDate);
    $today = new DateTime();
    $diff = $today->diff($due);
    return $diff->days;
}

/**
 * Gerar HTML do badge de status
 */
function getStatusBadgeHtml($status) {
    $badges = [
        'pending' => '<span class="status-badge status-pending"><i class="fas fa-clock mr-1"></i>Pendente</span>',
        'paid' => '<span class="status-badge status-paid"><i class="fas fa-check mr-1"></i>Pago</span>',
        'overdue' => '<span class="status-badge status-overdue"><i class="fas fa-exclamation-triangle mr-1"></i>Atrasado</span>',
        'cancelled' => '<span class="status-badge status-cancelled"><i class="fas fa-times mr-1"></i>Cancelado</span>'
    ];
    return $badges[$status] ?? $status;
}

/**
 * Traduzir status para texto legível
 */
function getStatusText($status) {
    $statuses = [
        'pending' => 'Pendente',
        'paid' => 'Pago',
        'overdue' => 'Atrasado',
        'cancelled' => 'Cancelado'
    ];
    return $statuses[$status] ?? $status;
}

/**
 * Formatar mês e ano em português
 */
function formatMonthYear($date) {
    if (!$date) return '-';
    
    $months = [
        1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril',
        5 => 'Maio', 6 => 'Junho', 7 => 'Julho', 8 => 'Agosto',
        9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro'
    ];
    
    $dateObj = new DateTime($date);
    $month = (int)$dateObj->format('n');
    $year = $dateObj->format('Y');
    
    return $months[$month] . ' ' . $year;
}
?>