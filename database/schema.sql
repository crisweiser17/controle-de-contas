-- Schema do banco de dados para Controle de Contas
-- Criado para MySQL 8.0+ (MAMP PRO)

CREATE DATABASE IF NOT EXISTS controle_contas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE controle_contas;

-- Tabela de Categorias
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    color VARCHAR(7) DEFAULT '#3B82F6', -- Cor em hexadecimal
    icon VARCHAR(50) DEFAULT 'folder',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_name (name)
) ENGINE=InnoDB;

-- Tabela de Contas
CREATE TABLE IF NOT EXISTS accounts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    category_id INT,
    payee VARCHAR(200), -- Favorecido/Fornecedor
    amount DECIMAL(10,2) NOT NULL,
    due_date DATE NOT NULL,
    status ENUM('pending', 'paid', 'overdue', 'cancelled') DEFAULT 'pending',
    
    -- Campos de recorrência
    is_recurring BOOLEAN DEFAULT FALSE,
    recurrence_type ENUM('none', 'daily', 'weekly', 'monthly', 'yearly', 'custom') DEFAULT 'none',
    recurrence_interval INT DEFAULT 1, -- A cada N dias/semanas/meses
    recurrence_start_date DATE,
    recurrence_end_date DATE NULL,
    adjust_business_day BOOLEAN DEFAULT FALSE,
    
    -- Campos de pagamento
    paid_amount DECIMAL(10,2) DEFAULT 0.00,
    paid_date DATE NULL,
    payment_method VARCHAR(100),
    
    -- Campos de controle
    parent_id INT NULL, -- Para contas geradas por recorrência
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
    FOREIGN KEY (parent_id) REFERENCES accounts(id) ON DELETE CASCADE,
    INDEX idx_due_date (due_date),
    INDEX idx_status (status),
    INDEX idx_category (category_id),
    INDEX idx_recurring (is_recurring)
) ENGINE=InnoDB;

-- Tabela de Anexos
CREATE TABLE IF NOT EXISTS attachments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    account_id INT NOT NULL,
    filename VARCHAR(255) NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_size INT NOT NULL,
    mime_type VARCHAR(100) NOT NULL,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (account_id) REFERENCES accounts(id) ON DELETE CASCADE,
    INDEX idx_account (account_id)
) ENGINE=InnoDB;

-- Tabela de Histórico de Mudanças
CREATE TABLE IF NOT EXISTS account_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    account_id INT NOT NULL,
    action VARCHAR(50) NOT NULL, -- 'created', 'updated', 'paid', 'cancelled'
    field_name VARCHAR(100),
    old_value TEXT,
    new_value TEXT,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (account_id) REFERENCES accounts(id) ON DELETE CASCADE,
    INDEX idx_account (account_id),
    INDEX idx_action (action)
) ENGINE=InnoDB;

-- Tabela de Notificações
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    account_id INT NOT NULL,
    type ENUM('email', 'whatsapp', 'system') NOT NULL,
    recipient VARCHAR(255) NOT NULL,
    subject VARCHAR(255),
    message TEXT NOT NULL,
    status ENUM('pending', 'sent', 'failed') DEFAULT 'pending',
    sent_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (account_id) REFERENCES accounts(id) ON DELETE CASCADE,
    INDEX idx_account (account_id),
    INDEX idx_status (status),
    INDEX idx_type (type)
) ENGINE=InnoDB;

-- Tabela de Configurações do Sistema
CREATE TABLE IF NOT EXISTS settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT,
    description TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Inserir categorias padrão
INSERT INTO categories (name, description, color, icon) VALUES
('Moradia', 'Aluguel, financiamento, condomínio, IPTU', '#EF4444', 'home'),
('Alimentação', 'Supermercado, restaurantes, delivery', '#10B981', 'utensils'),
('Transporte', 'Combustível, transporte público, manutenção', '#F59E0B', 'car'),
('Saúde', 'Plano de saúde, medicamentos, consultas', '#3B82F6', 'heart'),
('Educação', 'Cursos, livros, material escolar', '#8B5CF6', 'graduation-cap'),
('Lazer', 'Cinema, viagens, hobbies', '#EC4899', 'gamepad'),
('Serviços', 'Internet, telefone, streaming', '#6B7280', 'wifi'),
('Cartão de Crédito', 'Faturas de cartão de crédito', '#DC2626', 'credit-card'),
('Investimentos', 'Aplicações, previdência', '#059669', 'trending-up'),
('Outros', 'Despesas diversas', '#6B7280', 'more-horizontal');

-- Inserir configurações padrão
INSERT INTO settings (setting_key, setting_value, description) VALUES
('notification_days_before', '3', 'Dias antes do vencimento para enviar notificação'),
('default_currency', 'BRL', 'Moeda padrão do sistema'),
('items_per_page', '20', 'Itens por página nas listagens'),
('enable_email_notifications', '1', 'Habilitar notificações por email'),
('enable_whatsapp_notifications', '0', 'Habilitar notificações por WhatsApp'),
('business_days_only', '1', 'Considerar apenas dias úteis para ajustes'),
('app_timezone', 'America/Sao_Paulo', 'Fuso horário da aplicação');