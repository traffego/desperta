<?php
require_once 'config.php';
require_once 'EfiPayAPI.php';

// Log do webhook para debug
error_log("Webhook chamado: " . date('Y-m-d H:i:s'));

// Capturar dados do webhook
$input = file_get_contents('php://input');
$data = json_decode($input, true);

// Log dos dados recebidos
error_log("Dados do webhook: " . $input);

if (!$data) {
    http_response_code(400);
    exit('Dados inválidos');
}

try {
    // Verificar se é uma notificação PIX
    if (!isset($data['pix']) || !is_array($data['pix'])) {
        http_response_code(200);
        exit('Não é notificação PIX');
    }
    
    $pdo = getConnection();
    
    foreach ($data['pix'] as $pixNotification) {
        $endToEndId = $pixNotification['endToEndId'] ?? '';
        
        if (empty($endToEndId)) {
            continue;
        }
        
        // Buscar informações detalhadas do PIX
        $efiPay = new EfiPayAPI();
        
        // Consultar PIX recebido pelo endToEndId
        $pixDetalhes = consultarPixRecebido($efiPay, $endToEndId);
        
        if (!$pixDetalhes) {
            continue;
        }
        
        $txid = $pixDetalhes['txid'] ?? '';
        $valor = $pixDetalhes['valor'] ?? 0;
        
        if (empty($txid)) {
            continue;
        }
        
        // Verificar se o pagamento existe no banco
        $stmt = $pdo->prepare("SELECT id, status FROM pagamentos WHERE txid = ?");
        $stmt->execute([$txid]);
        $pagamento = $stmt->fetch();
        
        if (!$pagamento) {
            error_log("Pagamento não encontrado para TXID: " . $txid);
            continue;
        }
        
        if ($pagamento['status'] === 'pago') {
            error_log("Pagamento já processado para TXID: " . $txid);
            continue;
        }
        
        // Atualizar status do pagamento
        $stmt = $pdo->prepare("
            UPDATE pagamentos 
            SET status = 'pago', 
                end_to_end_id = ?, 
                data_pagamento = NOW() 
            WHERE txid = ?
        ");
        
        $resultado = $stmt->execute([$endToEndId, $txid]);
        
        if ($resultado) {
            error_log("Pagamento confirmado para TXID: " . $txid);
            
            // Opcional: Enviar e-mail de confirmação
            enviarEmailConfirmacao($txid);
        } else {
            error_log("Erro ao atualizar pagamento para TXID: " . $txid);
        }
    }
    
    http_response_code(200);
    echo 'OK';
    
} catch (Exception $e) {
    error_log("Erro no webhook: " . $e->getMessage());
    http_response_code(500);
    echo 'Erro interno';
}

function consultarPixRecebido($efiPay, $endToEndId) {
    try {
        // Esta função precisaria ser implementada na classe EfiPayAPI
        // Por enquanto, vamos simular uma consulta básica
        
        // Na implementação real, você consultaria a API da EfiPay
        // para obter detalhes do PIX recebido
        
        return null; // Retornaria os dados do PIX
        
    } catch (Exception $e) {
        error_log("Erro ao consultar PIX: " . $e->getMessage());
        return null;
    }
}

function enviarEmailConfirmacao($txid) {
    try {
        $pdo = getConnection();
        
        // Buscar dados do participante
        $stmt = $pdo->prepare("
            SELECT p.nome, p.email 
            FROM participantes p 
            JOIN pagamentos pg ON p.id = pg.participante_id 
            WHERE pg.txid = ?
        ");
        $stmt->execute([$txid]);
        $participante = $stmt->fetch();
        
        if ($participante) {
            $para = $participante['email'];
            $nome = $participante['nome'];
            
            $assunto = "Confirmação de Inscrição - XV Desperta tu que dormes";
            
            $mensagem = "
            <html>
            <head>
                <title>Confirmação de Inscrição</title>
            </head>
            <body>
                <h2>Inscrição Confirmada!</h2>
                <p>Olá, {$nome}!</p>
                <p>Sua inscrição no evento <strong>XV Desperta tu que dormes</strong> foi confirmada com sucesso!</p>
                <p>Seu pagamento foi processado e sua vaga está garantida.</p>
                <p>Em breve você receberá mais informações sobre o evento.</p>
                <p>Que Deus te abençoe!</p>
                <hr>
                <p><small>Este é um e-mail automático, não responda.</small></p>
            </body>
            </html>
            ";
            
            $cabecalhos = [
                'MIME-Version: 1.0',
                'Content-type: text/html; charset=UTF-8',
                'From: noreply@desperta.com.br'
            ];
            
            mail($para, $assunto, $mensagem, implode("\r\n", $cabecalhos));
            
            error_log("E-mail de confirmação enviado para: " . $para);
        }
        
    } catch (Exception $e) {
        error_log("Erro ao enviar e-mail: " . $e->getMessage());
    }
}
?>
