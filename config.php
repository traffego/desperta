<?php
// Configurações do banco de dados
define('DB_HOST', 'localhost');
define('DB_NAME', 'platafo5_desperta');
define('DB_USER', 'platafo5_desperta');
define('DB_PASS', 'Traffego444#');

// Configurações da EfiPay
define('EFI_CLIENT_ID', 'Client_Id_69b6f548a62cf4ac775464356f7404594c475ed6');
define('EFI_CLIENT_SECRET', 'Client_Secret_895e44b677cf998ff1bdf0296b4ae21094969ad6');
define('EFI_CHAVE_PIX', '10ba6099-17e3-4b0a-a53a-363e17bfe295');
define('EFI_CERTIFICADO', __DIR__ . '/certificado_prod.pem');
define('EFI_SANDBOX', true); // true para testes - altere para false em produção

// Configurações de debug e conectividade
define('DEBUG_MODE', false); // Ativar logs detalhados
define('CURL_TIMEOUT', 30); // Timeout do cURL em segundos
define('CURL_CONNECT_TIMEOUT', 10); // Timeout de conexão
define('MODO_FALLBACK', false); // Ativar modo fallback se API estiver indisponível
define('MODO_TESTE', true); // Desabilitar validações rigorosas para testes
define('MODO_OFFLINE', true); // Simular PIX sem conectar com API (apenas para testes)

// Configurações do evento
define('EVENTO_NOME', 'XV Desperta tu que dormes');
define('EVENTO_VALOR', 5.00);
define('WEBHOOK_URL', 'https://desperta.traffego.agency/webhook.php');

// Configurações gerais
define('SITE_URL', 'http://desperta.traffego.agency');

// Conexão com o banco de dados
function getConnection() {
    try {
        $pdo = new PDO(
            "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]
        );
        return $pdo;
    } catch (PDOException $e) {
        die("Erro na conexão: " . $e->getMessage());
    }
}

// Função para gerar TXID único
function generateTxid() {
    return strtoupper(uniqid('DESPERTA_', true));
}

// Função para formatar CPF
function formatCPF($cpf) {
    return preg_replace('/\D/', '', $cpf);
}

// Função para validar CPF
function validaCPF($cpf) {
    $cpf = preg_replace('/\D/', '', $cpf);
    
    if (strlen($cpf) != 11 || preg_match('/(\d)\1{10}/', $cpf)) {
        return false;
    }
    
    for ($t = 9; $t < 11; $t++) {
        for ($d = 0, $c = 0; $c < $t; $c++) {
            $d += $cpf[$c] * (($t + 1) - $c);
        }
        $d = ((10 * $d) % 11) % 10;
        if ($cpf[$c] != $d) {
            return false;
        }
    }
    return true;
}

// Função para formatar telefone
function formatTelefone($telefone) {
    return preg_replace('/\D/', '', $telefone);
}

// Função para log de debug
function debugLog($message, $data = null) {
    if (!DEBUG_MODE) return;
    
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[{$timestamp}] {$message}";
    
    if ($data !== null) {
        $logMessage .= " | Data: " . json_encode($data, JSON_UNESCAPED_UNICODE);
    }
    
    error_log($logMessage);
}

// Função para verificar conectividade simples
function verificarConectividadeBasica() {
    $hosts = ['8.8.8.8', 'google.com'];
    
    foreach ($hosts as $host) {
        $fp = @fsockopen($host, 80, $errno, $errstr, 5);
        if ($fp) {
            fclose($fp);
            return true;
        }
    }
    
    return false;
}
?>
