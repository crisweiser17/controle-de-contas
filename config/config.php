<?php
/**
 * Configurações Gerais da Aplicação
 */

// Configurações básicas
define('APP_NAME', 'Controle de Contas');
define('APP_VERSION', '1.0.0');
define('BASE_URL', 'http://localhost');
define('APP_PATH', '/Users/cristianweiser/Sites/controle_contas');

// Timezone
date_default_timezone_set('America/Sao_Paulo');

// Configurações de sessão
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0); // Mudar para 1 em HTTPS

// Configurações de email (SMTP)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', ''); // Configurar
define('SMTP_PASSWORD', ''); // Configurar
define('SMTP_FROM_EMAIL', ''); // Configurar
define('SMTP_FROM_NAME', APP_NAME);

// Configurações WhatsApp (Evolution API)
define('WHATSAPP_API_URL', ''); // Configurar URL da Evolution API
define('WHATSAPP_API_KEY', ''); // Configurar chave da API

// Configurações de upload
define('UPLOAD_PATH', APP_PATH . '/uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_EXTENSIONS', ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx']);

// Configurações de paginação
define('ITEMS_PER_PAGE', 20);

// Configurações de debug
define('DEBUG_MODE', true);

if (DEBUG_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Autoload das classes
spl_autoload_register(function ($class) {
    $paths = [
        APP_PATH . '/classes/',
        APP_PATH . '/models/',
        APP_PATH . '/controllers/'
    ];
    
    foreach ($paths as $path) {
        $file = $path . $class . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

// Incluir funções auxiliares
require_once APP_PATH . '/includes/functions.php';

// Incluir configuração do banco
require_once APP_PATH . '/config/database.php';