<?php
/**
 * Script de Debug de Conectividade - EfiPay
 * Use este arquivo para diagnosticar problemas de conexão
 */

require_once 'config.php';

echo "<h1>Diagnóstico de Conectividade - EfiPay</h1>\n";

// 1. Verificar extensões PHP necessárias
echo "<h2>1. Verificação de Extensões PHP</h2>\n";
$extensoes = ['curl', 'json', 'openssl', 'pdo_mysql'];
foreach ($extensoes as $ext) {
    $status = extension_loaded($ext) ? '✅ Instalada' : '❌ NÃO INSTALADA';
    echo "- {$ext}: {$status}<br>\n";
}

// 2. Verificar arquivo de certificado
echo "<h2>2. Verificação do Certificado</h2>\n";
$cert_exists = file_exists(EFI_CERTIFICADO);
$cert_readable = is_readable(EFI_CERTIFICADO);
echo "- Arquivo existe: " . ($cert_exists ? '✅ Sim' : '❌ Não') . "<br>\n";
if ($cert_exists) {
    echo "- Arquivo legível: " . ($cert_readable ? '✅ Sim' : '❌ Não') . "<br>\n";
    echo "- Tamanho: " . number_format(filesize(EFI_CERTIFICADO)) . " bytes<br>\n";
}

// 3. Teste de DNS
echo "<h2>3. Teste de Resolução DNS</h2>\n";
$hosts = [
    'api-pix.efipay.com.br',
    'api-pix-h.gerencianet.com.br',
    'google.com'
];

foreach ($hosts as $host) {
    $ip = gethostbyname($host);
    if ($ip !== $host) {
        echo "- {$host}: ✅ Resolvido para {$ip}<br>\n";
    } else {
        echo "- {$host}: ❌ Falha na resolução DNS<br>\n";
    }
}

// 4. Teste de conectividade básica
echo "<h2>4. Teste de Conectividade Básica</h2>\n";

function testarConectividade($url, $nome) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_NOBODY, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');
    
    // Configurações adicionais para resolver problemas
    curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
    curl_setopt($ch, CURLOPT_DNS_SERVERS, '8.8.8.8,8.8.4.4');
    
    $start_time = microtime(true);
    $result = curl_exec($ch);
    $end_time = microtime(true);
    
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    $info = curl_getinfo($ch);
    
    curl_close($ch);
    
    $tempo = round(($end_time - $start_time) * 1000, 2);
    
    echo "<strong>{$nome}:</strong><br>\n";
    if ($error) {
        echo "❌ Erro: {$error}<br>\n";
    } else {
        echo "✅ Conectado em {$tempo}ms<br>\n";
        echo "- HTTP Status: {$httpCode}<br>\n";
        echo "- IP: {$info['primary_ip']}<br>\n";
    }
    echo "<br>\n";
    
    return !$error;
}

$urls = [
    'https://api-pix.efipay.com.br' => 'EfiPay Produção',
    'https://api-pix-h.gerencianet.com.br' => 'EfiPay Sandbox',
    'https://www.google.com' => 'Google (teste de referência)'
];

foreach ($urls as $url => $nome) {
    testarConectividade($url, $nome);
}

// 5. Teste específico da API EfiPay
echo "<h2>5. Teste da API EfiPay</h2>\n";

try {
    echo "Tentando inicializar a classe EfiPayAPI...<br>\n";
    
    // Temporariamente alterar para sandbox se produção falhar
    $original_sandbox = EFI_SANDBOX;
    
    try {
        require_once 'EfiPayAPI.php';
        $efiPay = new EfiPayAPI();
        echo "✅ Classe EfiPayAPI inicializada com sucesso!<br>\n";
    } catch (Exception $e) {
        echo "❌ Erro ao inicializar EfiPayAPI: " . $e->getMessage() . "<br>\n";
        
        // Tentar com sandbox
        if (!$original_sandbox) {
            echo "<br>Tentando com ambiente sandbox...<br>\n";
            // Note: Isso requer modificação temporária do config
        }
    }
    
} catch (Exception $e) {
    echo "❌ Erro geral: " . $e->getMessage() . "<br>\n";
}

// 6. Informações do servidor
echo "<h2>6. Informações do Servidor</h2>\n";
echo "- PHP Version: " . phpversion() . "<br>\n";
echo "- cURL Version: " . curl_version()['version'] . "<br>\n";
echo "- OpenSSL Version: " . (defined('OPENSSL_VERSION_TEXT') ? OPENSSL_VERSION_TEXT : 'N/A') . "<br>\n";
echo "- User Agent: " . $_SERVER['HTTP_USER_AGENT'] ?? 'N/A' . "<br>\n";
echo "- Server IP: " . $_SERVER['SERVER_ADDR'] ?? 'N/A' . "<br>\n";

// 7. Sugestões de solução
echo "<h2>7. Possíveis Soluções</h2>\n";
echo "<div style='background: #f0f0f0; padding: 10px; margin: 10px 0;'>\n";
echo "<strong>Se você está enfrentando problemas de DNS:</strong><br>\n";
echo "1. Verifique se seu servidor tem acesso à internet<br>\n";
echo "2. Configure DNS alternativos (8.8.8.8, 1.1.1.1)<br>\n";
echo "3. Verifique firewall e proxy<br>\n";
echo "4. Entre em contato com seu provedor de hospedagem<br>\n";
echo "<br>\n";
echo "<strong>Se o certificado está causando problemas:</strong><br>\n";
echo "1. Verifique se o arquivo .pem está na raiz do projeto<br>\n";
echo "2. Verifique as permissões do arquivo (644)<br>\n";
echo "3. Baixe novamente o certificado da EfiPay<br>\n";
echo "<br>\n";
echo "<strong>Para ambiente de desenvolvimento:</strong><br>\n";
echo "1. Use EFI_SANDBOX = true no config.php<br>\n";
echo "2. Use as credenciais de sandbox da EfiPay<br>\n";
echo "</div>\n";

echo "<h2>8. Logs Recomendados</h2>\n";
echo "Verifique os logs do PHP para mais detalhes:<br>\n";
echo "- error_log do PHP<br>\n";
echo "- Logs do servidor web (Apache/Nginx)<br>\n";
echo "- Logs personalizados em webhook.php<br>\n";
?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; }
h1 { color: #333; }
h2 { color: #666; border-bottom: 1px solid #ccc; padding-bottom: 5px; }
</style>
