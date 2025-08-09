<?php
/**
 * Script para criar o banco de dados automaticamente
 * Execute este arquivo apenas UMA vez para configurar o banco
 */

// Configurações do banco de dados
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'desperta';

echo "<h1>Criação do Banco de Dados - XV Desperta tu que dormes</h1>\n";

try {
    // Conectar ao MySQL sem especificar banco (para criar o banco)
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
    
    echo "<p>✅ Conectado ao MySQL com sucesso!</p>\n";
    
    // Criar o banco de dados
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "<p>✅ Banco de dados '$dbname' criado/verificado!</p>\n";
    
    // Selecionar o banco
    $pdo->exec("USE `$dbname`");
    echo "<p>✅ Banco '$dbname' selecionado!</p>\n";
    
    // Ler e executar o script SQL
    $sql = file_get_contents('database.sql');
    
    if (!$sql) {
        throw new Exception('Não foi possível ler o arquivo database.sql');
    }
    
    // Remover comentários e linhas vazias
    $sql = preg_replace('/--.*$/m', '', $sql);
    $sql = preg_replace('/^\s*$/m', '', $sql);
    
    // Dividir por ponto e vírgula e executar cada comando
    $commands = array_filter(array_map('trim', explode(';', $sql)));
    
    foreach ($commands as $command) {
        if (!empty($command) && !preg_match('/^(CREATE DATABASE|USE)/i', $command)) {
            try {
                $pdo->exec($command);
                echo "<p>✅ Comando executado: " . substr($command, 0, 50) . "...</p>\n";
            } catch (PDOException $e) {
                // Ignorar erros de "já existe"
                if (strpos($e->getMessage(), 'already exists') === false) {
                    echo "<p>⚠️ Aviso: " . $e->getMessage() . "</p>\n";
                }
            }
        }
    }
    
    // Verificar se as tabelas foram criadas
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<h2>Tabelas Criadas:</h2>\n";
    echo "<ul>\n";
    foreach ($tables as $table) {
        echo "<li>✅ $table</li>\n";
        
        // Contar registros
        $count_stmt = $pdo->query("SELECT COUNT(*) FROM `$table`");
        $count = $count_stmt->fetchColumn();
        echo "<li style='margin-left: 20px;'>📊 $count registros</li>\n";
    }
    echo "</ul>\n";
    
    // Testar a conexão com as configurações do config.php
    require_once 'config.php';
    $test_pdo = getConnection();
    echo "<p>✅ Teste de conexão via config.php: SUCESSO!</p>\n";
    
    echo "<div style='background: #d4edda; border: 1px solid #c3e6cb; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
    echo "<h3>🎉 Banco de Dados Configurado com Sucesso!</h3>";
    echo "<p>Agora você pode:</p>";
    echo "<ul>";
    echo "<li><a href='index.php'>Acessar o formulário de inscrição</a></li>";
    echo "<li><a href='admin/login.php'>Acessar a área administrativa</a> (admin/desperta2024)</li>";
    echo "<li><a href='debug_conectividade.php'>Testar conectividade com EfiPay</a></li>";
    echo "<li><a href='teste_multiplas_inscricoes.php'>Gerar inscrições de teste</a></li>";
    echo "</ul>";
    echo "</div>";
    
    echo "<div style='background: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
    echo "<h4>⚠️ Importante:</h4>";
    echo "<ul>";
    echo "<li>Delete este arquivo (criar_banco.php) depois de usar</li>";
    echo "<li>Configure o certificado EfiPay (certificado_prod.pem)</li>";
    echo "<li>Altere MODO_TESTE para false em produção</li>";
    echo "</ul>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; border: 1px solid #f5c6cb; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
    echo "<h3>❌ Erro na Criação do Banco:</h3>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<h4>Possíveis Soluções:</h4>";
    echo "<ul>";
    echo "<li>Verifique se o MySQL/MariaDB está rodando</li>";
    echo "<li>Verifique as credenciais no config.php</li>";
    echo "<li>Verifique se o usuário tem permissão para criar bancos</li>";
    echo "<li>Execute manualmente o arquivo database.sql via phpMyAdmin</li>";
    echo "</ul>";
    echo "</div>";
}
?>

<style>
body {
    font-family: Arial, sans-serif;
    max-width: 800px;
    margin: 0 auto;
    padding: 20px;
    background: #f8f9fa;
}
h1, h2, h3 {
    color: #333;
}
p, li {
    line-height: 1.6;
}
a {
    color: #007bff;
    text-decoration: none;
}
a:hover {
    text-decoration: underline;
}
</style>
