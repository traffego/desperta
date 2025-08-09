<?php
echo "<h1>Teste de Conectividade Direta por IP</h1>\n";

// IPs conhecidos da EFI Pay (você pode usar nslookup em outro ambiente para descobrir)
$hosts = [
    'pix-h.api.efipay.com.br',
    'pix.api.efipay.com.br',
    'google.com'
];

foreach ($hosts as $host) {
    echo "<h2>Testando: $host</h2>\n";
    
    // Testar resolução DNS
    $ip = gethostbyname($host);
    if ($ip !== $host) {
        echo "✅ DNS resolvido: $ip<br>\n";
        
        // Testar conectividade HTTPS
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://$host");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_NOBODY, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 Test');
        
        $result = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            echo "❌ Erro HTTPS: $error<br>\n";
        } else {
            echo "✅ HTTPS OK - Status: $httpCode<br>\n";
        }
    } else {
        echo "❌ DNS não resolvido<br>\n";
    }
    echo "<br>\n";
}

echo "<h2>Informações do Sistema</h2>\n";
echo "- cURL versão: " . curl_version()['version'] . "<br>\n";
echo "- OpenSSL: " . curl_version()['ssl_version'] . "<br>\n";
echo "- User-Agent: " . ($_SERVER['HTTP_USER_AGENT'] ?? 'CLI') . "<br>\n";

echo "<h2>Teste de DNS alternativo</h2>\n";
echo "Execute no seu terminal:<br>\n";
echo "<code>nslookup pix-h.api.efipay.com.br 8.8.8.8</code><br>\n";
echo "<code>ping pix-h.api.efipay.com.br</code><br>\n";
?>
<style>
body { font-family: Arial, sans-serif; margin: 20px; }
h1, h2 { color: #333; }
code { background: #f4f4f4; padding: 2px 5px; }
</style>
