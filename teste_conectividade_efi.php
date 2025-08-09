<?php
require_once 'config.php';
require_once 'EfiPayAPI.php';

echo "<h1>Teste de Conectividade EFI Pay - Diagnóstico Completo</h1>\n";

echo "<h2>1. Verificando Configurações</h2>\n";
echo "- EFI_SANDBOX: " . (EFI_SANDBOX ? 'true (sandbox)' : 'false (produção)') . "<br>\n";
echo "- EFI_CLIENT_ID: " . substr(EFI_CLIENT_ID, 0, 10) . "...<br>\n";
echo "- EFI_CLIENT_SECRET: " . substr(EFI_CLIENT_SECRET, 0, 10) . "...<br>\n";
echo "- EFI_CHAVE_PIX: " . EFI_CHAVE_PIX . "<br>\n";
echo "- EFI_CERTIFICADO: " . EFI_CERTIFICADO . "<br>\n";

echo "<h2>2. Verificando Certificado</h2>\n";
if (file_exists(EFI_CERTIFICADO)) {
    echo "✅ Arquivo existe<br>\n";
    echo "- Tamanho: " . number_format(filesize(EFI_CERTIFICADO)) . " bytes<br>\n";
    echo "- Legível: " . (is_readable(EFI_CERTIFICADO) ? 'Sim' : 'Não') . "<br>\n";
} else {
    echo "❌ Arquivo não encontrado<br>\n";
}

echo "<h2>3. Testando Autenticação OAuth2</h2>\n";
try {
    $efiPay = new EfiPayAPI();
    echo "✅ Autenticação realizada com sucesso<br>\n";
    
    echo "<h2>4. Testando Endpoint de Saldo (diagnóstico)</h2>\n";
    try {
        $saldo = $efiPay->verificarSaldo();
        echo "✅ Endpoint de saldo funcionando<br>\n";
        echo "- Saldo: R$ " . ($saldo['saldo'] ?? 'N/A') . "<br>\n";
        if (isset($saldo['bloqueios'])) {
            echo "- Bloqueios: R$ " . $saldo['bloqueios']['total'] . "<br>\n";
        }
    } catch (Exception $e) {
        echo "⚠️ Erro no endpoint de saldo: " . $e->getMessage() . "<br>\n";
    }
    
    echo "<h2>5. Testando Criação de Cobrança PIX</h2>\n";
    try {
        $txid = 'TESTE_' . time();
        $devedor = [
            'cpf' => '11111111111',
            'nome' => 'Teste Diagnóstico'
        ];
        
        $cobranca = $efiPay->criarCobranca($txid, 0.01, $devedor);
        echo "✅ Cobrança criada com sucesso<br>\n";
        echo "- TXID: " . $txid . "<br>\n";
        echo "- Location ID: " . ($cobranca['loc']['id'] ?? 'N/A') . "<br>\n";
        
        if (isset($cobranca['loc']['id'])) {
            echo "<h2>6. Testando Geração de QR Code</h2>\n";
            try {
                $qrCode = $efiPay->gerarQRCode($cobranca['loc']['id']);
                echo "✅ QR Code gerado com sucesso<br>\n";
                echo "- Código PIX: " . substr($qrCode['qrcode'], 0, 50) . "...<br>\n";
                echo "- Imagem QR Code: " . strlen($qrCode['imagemQrcode']) . " bytes<br>\n";
            } catch (Exception $e) {
                echo "❌ Erro ao gerar QR Code: " . $e->getMessage() . "<br>\n";
            }
        }
        
    } catch (Exception $e) {
        echo "❌ Erro ao criar cobrança: " . $e->getMessage() . "<br>\n";
    }
    
} catch (Exception $e) {
    echo "❌ Erro na autenticação: " . $e->getMessage() . "<br>\n";
    
    echo "<h2>Diagnóstico de Erro</h2>\n";
    $erro = $e->getMessage();
    
    if (strpos($erro, 'SSL') !== false) {
        echo "⚠️ <strong>Problema de SSL/Certificado:</strong><br>\n";
        echo "1. Verifique se o arquivo PEM está correto<br>\n";
        echo "2. Verifique as permissões do arquivo<br>\n";
        echo "3. Tente baixar o certificado novamente da EFI Pay<br>\n";
    } elseif (strpos($erro, '401') !== false || strpos($erro, 'invalid_client') !== false) {
        echo "⚠️ <strong>Problema de Credenciais:</strong><br>\n";
        echo "1. Verifique Client_Id e Client_Secret<br>\n";
        echo "2. Verifique se a aplicação tem os escopos corretos<br>\n";
        echo "3. Verifique se está usando o ambiente correto (sandbox/produção)<br>\n";
    } elseif (strpos($erro, 'Empty reply') !== false) {
        echo "⚠️ <strong>Problema de Conectividade:</strong><br>\n";
        echo "1. Verifique sua conexão com a internet<br>\n";
        echo "2. Verifique firewall/proxy<br>\n";
        echo "3. Tente usar DNS públicos (8.8.8.8)<br>\n";
    }
}

echo "<h2>7. Próximos Passos</h2>\n";
echo "<div style='background: #f0f0f0; padding: 10px; margin: 10px 0;'>\n";
echo "Se todos os testes passaram, o sistema está pronto para usar a <strong>API REAL da EFI Pay</strong>!<br>\n";
echo "Se há erros, corrija-os antes de prosseguir.<br>\n";
echo "</div>\n";
?>
<style>
body { font-family: Arial, sans-serif; margin: 20px; }
h1 { color: #333; }
h2 { color: #666; border-bottom: 1px solid #ccc; padding-bottom: 5px; }
</style>
