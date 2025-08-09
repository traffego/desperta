<?php
require_once 'config.php';

$txid = $_GET['txid'] ?? '';

if (empty($txid)) {
    header('Location: index.php');
    exit;
}

try {
    $pdo = getConnection();
    
    // Buscar dados do pagamento
    $stmt = $pdo->prepare("
        SELECT p.*, pg.* 
        FROM participantes p 
        JOIN pagamentos pg ON p.id = pg.participante_id 
        WHERE pg.txid = ?
    ");
    $stmt->execute([$txid]);
    $dados = $stmt->fetch();
    
    if (!$dados) {
        throw new Exception('Pagamento não encontrado.');
    }
    
    if ($dados['status'] === 'pago') {
        header('Location: confirmacao.php?txid=' . urlencode($txid));
        exit;
    }
    
    // Verificar se não expirou
    $agora = new DateTime();
    $vencimento = new DateTime($dados['data_vencimento']);
    
    if ($agora > $vencimento) {
        header('Location: expirado.php?txid=' . urlencode($txid));
        exit;
    }
    
    $tempo_restante = $vencimento->getTimestamp() - $agora->getTimestamp();
    
} catch (Exception $e) {
    die('Erro: ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pagamento PIX - XV Desperta tu que dormes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .card {
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            border: none;
            border-radius: 15px;
        }
        .qr-container {
            background: white;
            padding: 20px;
            border-radius: 15px;
            text-align: center;
            margin: 20px 0;
        }
        .timer {
            background: linear-gradient(45deg, #f093fb 0%, #f5576c 100%);
            color: white;
            padding: 15px;
            border-radius: 10px;
            font-size: 1.2em;
            font-weight: bold;
            margin-bottom: 20px;
        }
        .pix-code {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 10px;
            padding: 15px;
            font-family: monospace;
            word-break: break-all;
            font-size: 0.9em;
        }
        .status-checking {
            background: linear-gradient(45deg, #667eea, #764ba2);
            color: white;
            padding: 10px;
            border-radius: 10px;
            margin-top: 20px;
        }
        .btn-copy {
            background: #28a745;
            color: white;
            border: none;
            border-radius: 10px;
            padding: 10px 20px;
            transition: all 0.3s ease;
        }
        .btn-copy:hover {
            background: #218838;
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header bg-primary text-white text-center">
                        <h3 class="mb-0">
                            <i class="fas fa-qrcode me-2"></i>
                            Pagamento PIX
                        </h3>
                    </div>
                    <div class="card-body p-4">
                        <!-- Aviso Modo Offline -->
                        <?php if (MODO_OFFLINE): ?>
                            <div class="alert alert-warning text-center">
                                <i class="fas fa-flask me-2"></i>
                                <strong>MODO TESTE OFFLINE:</strong> PIX simulado para desenvolvimento
                            </div>
                        <?php endif; ?>
                        
                        <!-- Timer de Expiração -->
                        <div class="timer text-center" id="timer">
                            <i class="fas fa-clock me-2"></i>
                            Tempo restante: <span id="countdown"></span>
                        </div>
                        
                        <!-- Informações do Participante -->
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <h5><i class="fas fa-user me-2"></i>Dados da Inscrição</h5>
                                <p class="mb-1"><strong>Nome:</strong> <?php echo htmlspecialchars($dados['nome']); ?></p>
                                <p class="mb-1"><strong>E-mail:</strong> <?php echo htmlspecialchars($dados['email']); ?></p>
                                <p class="mb-1"><strong>CPF:</strong> <?php echo htmlspecialchars($dados['cpf']); ?></p>
                            </div>
                            <div class="col-md-6 text-end">
                                <h5><i class="fas fa-money-bill me-2"></i>Valor</h5>
                                <div class="h3 text-primary">R$ <?php echo number_format($dados['valor'], 2, ',', '.'); ?></div>
                                <small class="text-muted">Taxa de inscrição</small>
                            </div>
                        </div>
                        
                        <!-- QR Code -->
                        <div class="qr-container">
                            <h5 class="mb-3">
                                <i class="fas fa-mobile-alt me-2"></i>
                                Escaneie o QR Code com seu app do banco
                            </h5>
                            <img src="data:image/png;base64,<?php echo $dados['qr_code_image']; ?>" 
                                 alt="QR Code PIX" class="img-fluid" style="max-width: 300px;">
                            
                            <div class="mt-3">
                                <p class="mb-2"><strong>Ou copie o código PIX:</strong></p>
                                <div class="pix-code" id="pixCode"><?php echo htmlspecialchars($dados['qr_code']); ?></div>
                                <button class="btn btn-copy mt-2" onclick="copiarCodigo()">
                                    <i class="fas fa-copy me-2"></i>Copiar Código PIX
                                </button>
                            </div>
                        </div>
                        
                        <!-- Status do Pagamento -->
                        <div class="status-checking text-center">
                            <i class="fas fa-sync fa-spin me-2"></i>
                            Aguardando confirmação do pagamento...
                        </div>
                        
                        <!-- Instruções -->
                        <div class="alert alert-info mt-4">
                            <h6><i class="fas fa-info-circle me-2"></i>Como pagar:</h6>
                            <ol class="mb-0">
                                <li>Abra o app do seu banco</li>
                                <li>Escolha a opção PIX</li>
                                <li>Escaneie o QR Code ou cole o código</li>
                                <li>Confirme o pagamento</li>
                                <li>Aguarde a confirmação automática</li>
                            </ol>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let tempoRestante = <?php echo $tempo_restante; ?>;
        
        function atualizarTimer() {
            if (tempoRestante <= 0) {
                document.getElementById('countdown').textContent = 'EXPIRADO';
                document.getElementById('timer').style.background = '#dc3545';
                setTimeout(() => {
                    window.location.href = 'expirado.php?txid=<?php echo urlencode($txid); ?>';
                }, 2000);
                return;
            }
            
            let minutos = Math.floor(tempoRestante / 60);
            let segundos = tempoRestante % 60;
            
            document.getElementById('countdown').textContent = 
                minutos.toString().padStart(2, '0') + ':' + 
                segundos.toString().padStart(2, '0');
            
            tempoRestante--;
        }
        
        function copiarCodigo() {
            let codigo = document.getElementById('pixCode').textContent;
            navigator.clipboard.writeText(codigo).then(() => {
                alert('Código PIX copiado para a área de transferência!');
            });
        }
        
        function verificarPagamento() {
            fetch('verificar_pagamento.php?txid=<?php echo urlencode($txid); ?>')
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'pago') {
                        window.location.href = 'confirmacao.php?txid=<?php echo urlencode($txid); ?>';
                    }
                })
                .catch(error => console.log('Erro ao verificar pagamento:', error));
        }
        
        // Atualizar timer a cada segundo
        setInterval(atualizarTimer, 1000);
        atualizarTimer();
        
        // Verificar pagamento a cada 5 segundos
        setInterval(verificarPagamento, 5000);
    </script>
</body>
</html>
