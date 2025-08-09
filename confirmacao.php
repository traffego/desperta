<?php
require_once 'config.php';

$txid = $_GET['txid'] ?? '';

if (empty($txid)) {
    header('Location: index.php');
    exit;
}

try {
    $pdo = getConnection();
    
    // Buscar dados do participante e pagamento
    $stmt = $pdo->prepare("
        SELECT p.*, pg.* 
        FROM participantes p 
        JOIN pagamentos pg ON p.id = pg.participante_id 
        WHERE pg.txid = ? AND pg.status = 'pago'
    ");
    $stmt->execute([$txid]);
    $dados = $stmt->fetch();
    
    if (!$dados) {
        throw new Exception('Pagamento não encontrado ou não confirmado.');
    }
    
} catch (Exception $e) {
    die('Erro: ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscrição Confirmada - XV Desperta tu que dormes</title>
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
        .success-icon {
            font-size: 4rem;
            color: #28a745;
            margin-bottom: 20px;
        }
        .btn-primary {
            background: linear-gradient(45deg, #667eea, #764ba2);
            border: none;
            border-radius: 25px;
            padding: 12px 30px;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header bg-success text-white text-center">
                        <h3 class="mb-0">
                            <i class="fas fa-check-circle me-2"></i>
                            Inscrição Confirmada!
                        </h3>
                    </div>
                    <div class="card-body p-5 text-center">
                        <div class="success-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        
                        <h2 class="text-success mb-4">Parabéns!</h2>
                        <p class="lead mb-4">
                            Sua inscrição no evento <strong>XV Desperta tu que dormes</strong> foi confirmada com sucesso!
                        </p>
                        
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <div class="card border-0 bg-light">
                                    <div class="card-body">
                                        <h5><i class="fas fa-user me-2"></i>Participante</h5>
                                        <p class="mb-1"><strong><?php echo htmlspecialchars($dados['nome']); ?></strong></p>
                                        <p class="mb-1"><?php echo htmlspecialchars($dados['email']); ?></p>
                                        <p class="mb-0"><?php echo htmlspecialchars($dados['cpf']); ?></p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="card border-0 bg-light">
                                    <div class="card-body">
                                        <h5><i class="fas fa-receipt me-2"></i>Pagamento</h5>
                                        <p class="mb-1"><strong>R$ <?php echo number_format($dados['valor'], 2, ',', '.'); ?></strong></p>
                                        <p class="mb-1">Pago em: <?php echo date('d/m/Y H:i', strtotime($dados['data_pagamento'])); ?></p>
                                        <p class="mb-0"><small class="text-muted">TXID: <?php echo htmlspecialchars($dados['txid']); ?></small></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="alert alert-info">
                            <h6><i class="fas fa-info-circle me-2"></i>Próximos Passos</h6>
                            <ul class="mb-0 text-start">
                                <li>Guarde este comprovante de inscrição</li>
                                <li>Fique atento ao seu e-mail para mais informações</li>
                                <li>Em breve você receberá detalhes sobre local e horário</li>
                                <li>Traga um documento com foto no dia do evento</li>
                            </ul>
                        </div>
                        
                        <div class="mt-4">
                            <button onclick="window.print()" class="btn btn-outline-primary me-3">
                                <i class="fas fa-print me-2"></i>Imprimir Comprovante
                            </button>
                            <a href="index.php" class="btn btn-primary">
                                <i class="fas fa-home me-2"></i>Voltar ao Início
                            </a>
                        </div>
                    </div>
                </div>
                
                <div class="text-center mt-4">
                    <p class="text-white">
                        <i class="fas fa-heart me-2"></i>
                        Que Deus te abençoe nesta jornada espiritual!
                    </p>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
