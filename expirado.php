<?php
require_once 'config.php';

$txid = $_GET['txid'] ?? '';

if (!empty($txid)) {
    try {
        $pdo = getConnection();
        
        // Marcar como expirado
        $stmt = $pdo->prepare("UPDATE pagamentos SET status = 'expirado' WHERE txid = ? AND status = 'pendente'");
        $stmt->execute([$txid]);
        
    } catch (Exception $e) {
        // Log do erro, mas não interromper a exibição da página
        error_log("Erro ao marcar pagamento como expirado: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pagamento Expirado - XV Desperta tu que dormes</title>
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
        .warning-icon {
            font-size: 4rem;
            color: #ffc107;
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
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header bg-warning text-dark text-center">
                        <h3 class="mb-0">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            Pagamento Expirado
                        </h3>
                    </div>
                    <div class="card-body p-5 text-center">
                        <div class="warning-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        
                        <h2 class="text-warning mb-4">Tempo Esgotado!</h2>
                        <p class="lead mb-4">
                            O tempo para pagamento do PIX expirou. Não se preocupe, você pode fazer uma nova inscrição.
                        </p>
                        
                        <div class="alert alert-info">
                            <h6><i class="fas fa-info-circle me-2"></i>O que aconteceu?</h6>
                            <p class="mb-0">
                                O PIX tem um tempo limite de 30 minutos para ser pago. 
                                Como esse tempo foi ultrapassado, o código PIX não é mais válido.
                            </p>
                        </div>
                        
                        <div class="alert alert-success">
                            <h6><i class="fas fa-redo me-2"></i>Como prosseguir?</h6>
                            <p class="mb-0">
                                Clique no botão abaixo para fazer uma nova inscrição. 
                                Seus dados podem ser preenchidos novamente rapidamente.
                            </p>
                        </div>
                        
                        <div class="mt-4">
                            <a href="index.php" class="btn btn-primary btn-lg">
                                <i class="fas fa-plus me-2"></i>
                                Nova Inscrição
                            </a>
                        </div>
                    </div>
                </div>
                
                <div class="text-center mt-4">
                    <small class="text-white">
                        <i class="fas fa-headset me-1"></i>
                        Precisa de ajuda? Entre em contato conosco
                    </small>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
