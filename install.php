<?php
/**
 * Script de instalação do banco de dados
 * Execute este arquivo via navegador para criar as tabelas
 */

// Configurações do banco (ajuste conforme necessário)
$host = 'localhost';
$port = '3306'; // Porta do MAMP PRO conforme especificado
$username = 'root';
$password = 'root';
$database = 'controle_contas';

echo "<h1>Instalação do Banco de Dados - Controle de Contas</h1>";

try {
    // Primeiro, conectar sem especificar o banco para criá-lo
    $dsn = "mysql:host={$host};port={$port};charset=utf8mb4";
    $pdo = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    
    echo "<p>✅ Conexão com MySQL estabelecida com sucesso!</p>";
    
    // Criar o banco de dados
    $pdo->exec("CREATE DATABASE IF NOT EXISTS {$database} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "<p>✅ Banco de dados '{$database}' criado/verificado com sucesso!</p>";
    
    // Conectar ao banco específico
    $dsn = "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4";
    $pdo = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    
    // Ler e executar o arquivo SQL
    $sql = file_get_contents('database/schema.sql');
    
    // Remover a linha de CREATE DATABASE e USE do arquivo
    $sql = preg_replace('/CREATE DATABASE.*?;/i', '', $sql);
    $sql = preg_replace('/USE.*?;/i', '', $sql);
    
    // Dividir em comandos individuais
    $commands = array_filter(array_map('trim', explode(';', $sql)));
    
    $success_count = 0;
    foreach ($commands as $command) {
        if (!empty($command)) {
            try {
                $pdo->exec($command);
                $success_count++;
            } catch (PDOException $e) {
                echo "<p>⚠️ Erro ao executar comando: " . htmlspecialchars($e->getMessage()) . "</p>";
            }
        }
    }
    
    echo "<p>✅ {$success_count} comandos SQL executados com sucesso!</p>";
    
    // Verificar se as tabelas foram criadas
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<h3>Tabelas criadas:</h3>";
    echo "<ul>";
    foreach ($tables as $table) {
        echo "<li>{$table}</li>";
    }
    echo "</ul>";
    
    echo "<h3>✅ Instalação concluída com sucesso!</h3>";
    echo "<p><a href='index.php'>Acessar a aplicação</a></p>";
    
} catch (PDOException $e) {
    echo "<p>❌ Erro: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>Verifique se o MAMP PRO está rodando e as configurações de conexão estão corretas.</p>";
    echo "<p>Configurações atuais:</p>";
    echo "<ul>";
    echo "<li>Host: {$host}</li>";
    echo "<li>Porta: {$port}</li>";
    echo "<li>Usuário: {$username}</li>";
    echo "<li>Banco: {$database}</li>";
    echo "</ul>";
}
?>