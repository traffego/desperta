<?php
require_once '../config.php';
session_start();

// Verificar se está logado
if (!isset($_SESSION['admin_logado']) || !$_SESSION['admin_logado']) {
    header('Location: login.php');
    exit;
}

$resultado = null;
$erro = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cpf_busca = formatCPF($_POST['cpf'] ?? '');
    
    if (!empty($cpf_busca)) {
        try {
            $pdo = getConnection();
            
            // Buscar participante pelo CPF
            $stmt = $pdo->prepare("
                SELECT p.*, pg.status as status_pagamento 
                FROM participantes p 
                LEFT JOIN pagamentos pg ON p.id = pg.participante_id 
                WHERE p.cpf = ?
            ");
            $stmt->execute([$cpf_busca]);
            $participante = $stmt->fetch();
            
            if ($participante) {
                if ($participante['status_pagamento'] === 'pago') {
                    $resultado = $participante;
                } else {
                    $erro = 'Participante encontrado, mas o pagamento não foi confirmado.';
                }
            } else {
                $erro = 'CPF não encontrado nas inscrições.';
            }
            
        } catch (Exception $e) {
            $erro = 'Erro ao buscar participante: ' . $e->getMessage();
        }
    } else {
        $erro = 'Por favor, informe um CPF válido.';
    }
}

// Confirmar presença
if (isset($_POST['confirmar_presenca']) && isset($_POST['participante_id'])) {
    try {
        $pdo = getConnection();
        
        $stmt = $pdo->prepare("
            UPDATE participantes 
            SET presente = 1, data_checkin = NOW() 
            WHERE id = ?
        ");
        $stmt->execute([$_POST['participante_id']]);
        
        $sucesso = 'Presença confirmada com sucesso!';
        $resultado = null; // Limpar resultado para nova busca
        
    } catch (Exception $e) {
        $erro = 'Erro ao confirmar presença: ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Check-in - XV Desperta tu que dormes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
        }
        .form-control {
            border-radius: 10px;
            border: 2px solid #e9ecef;
            font-size: 1.1em;
            padding: 15px;
        }
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .btn-primary {
            background: linear-gradient(45deg, #667eea, #764ba2);
            border: none;
            border-radius: 25px;
            padding: 15px 30px;
            font-weight: 600;
            font-size: 1.1em;
        }
        .btn-success {
            border-radius: 25px;
            padding: 15px 30px;
            font-weight: 600;
            font-size: 1.1em;
        }
        .participant-card {
            background: linear-gradient(45deg, #f093fb 0%, #f5576c 100%);
            color: white;
            border-radius: 15px;
            padding: 30px;
            margin: 20px 0;
        }
        .status-badge {
            font-size: 1.2em;
            padding: 10px 20px;
            border-radius: 25px;
        }
        .check-icon {
            font-size: 3rem;
            color: #28a745;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-arrow-left me-2"></i>
                Check-in do Evento
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="dashboard.php">Dashboard</a>
                <a class="nav-link" href="participantes.php">Participantes</a>
                <a class="nav-link" href="logout.php">
                    <i class="fas fa-sign-out-alt me-1"></i>Sair
                </a>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                
                <!-- Mensagens -->
                <?php if (isset($sucesso)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i>
                        <?php echo htmlspecialchars($sucesso); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if ($erro): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <?php echo htmlspecialchars($erro); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Formulário de Busca -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white text-center">
                        <h3 class="mb-0">
                            <i class="fas fa-search me-2"></i>
                            Buscar Participante por CPF
                        </h3>
                    </div>
                    <div class="card-body p-4">
                        <form method="POST" id="formBusca">
                            <div class="row">
                                <div class="col-md-8 mb-3">
                                    <label for="cpf" class="form-label">
                                        <i class="fas fa-id-card me-1"></i>
                                        CPF do Participante
                                    </label>
                                    <input type="text" class="form-control" id="cpf" name="cpf" 
                                           placeholder="000.000.000-00" maxlength="14" required autofocus>
                                </div>
                                <div class="col-md-4 mb-3 d-flex align-items-end">
                                    <button type="submit" class="btn btn-primary w-100">
                                        <i class="fas fa-search me-2"></i>
                                        Buscar
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Resultado da Busca -->
                <?php if ($resultado): ?>
                    <div class="card">
                        <div class="card-header bg-success text-white text-center">
                            <h4 class="mb-0">
                                <i class="fas fa-user-check me-2"></i>
                                Participante Encontrado
                            </h4>
                        </div>
                        <div class="card-body">
                            <div class="participant-card text-center">
                                <div class="row">
                                    <div class="col-md-8">
                                        <h3 class="mb-3"><?php echo htmlspecialchars($resultado['nome']); ?></h3>
                                        <p class="mb-2">
                                            <i class="fas fa-envelope me-2"></i>
                                            <?php echo htmlspecialchars($resultado['email']); ?>
                                        </p>
                                        <p class="mb-2">
                                            <i class="fas fa-id-card me-2"></i>
                                            <?php echo htmlspecialchars($resultado['cpf']); ?>
                                        </p>
                                        <p class="mb-2">
                                            <i class="fas fa-phone me-2"></i>
                                            <?php echo htmlspecialchars($resultado['telefone']); ?>
                                        </p>
                                        <p class="mb-0">
                                            <i class="fas fa-calendar me-2"></i>
                                            Nascimento: <?php echo date('d/m/Y', strtotime($resultado['data_nascimento'])); ?>
                                        </p>
                                    </div>
                                    <div class="col-md-4 text-center">
                                        <?php if ($resultado['presente']): ?>
                                            <div class="check-icon text-success">
                                                <i class="fas fa-check-circle"></i>
                                            </div>
                                            <h5 class="text-success">JÁ PRESENTE</h5>
                                            <p class="mb-0">
                                                Check-in: <?php echo date('d/m/Y H:i', strtotime($resultado['data_checkin'])); ?>
                                            </p>
                                        <?php else: ?>
                                            <div class="check-icon text-warning">
                                                <i class="fas fa-clock"></i>
                                            </div>
                                            <h5 class="text-warning">AGUARDANDO CHECK-IN</h5>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <?php if (!$resultado['presente']): ?>
                                <div class="text-center mt-4">
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="participante_id" value="<?php echo $resultado['id']; ?>">
                                        <button type="submit" name="confirmar_presenca" class="btn btn-success btn-lg">
                                            <i class="fas fa-check me-2"></i>
                                            CONFIRMAR PRESENÇA
                                        </button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Instruções -->
                <div class="card mt-4">
                    <div class="card-body">
                        <h6><i class="fas fa-info-circle me-2"></i>Instruções:</h6>
                        <ol class="mb-0">
                            <li>Digite o CPF do participante no campo acima</li>
                            <li>Verifique se os dados estão corretos</li>
                            <li>Confirme que o pagamento foi processado</li>
                            <li>Clique em "Confirmar Presença" para fazer o check-in</li>
                            <li>O participante já presente aparecerá com status "JÁ PRESENTE"</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.16/jquery.mask.min.js"></script>
    
    <script>
        $(document).ready(function() {
            // Máscara para CPF
            $('#cpf').mask('000.000.000-00');
            
            // Limpar formulário ao clicar no campo CPF se já houve busca
            $('#cpf').on('focus', function() {
                if ($(this).val()) {
                    $(this).select();
                }
            });
            
            // Validação do formulário
            $('#formBusca').on('submit', function(e) {
                let cpf = $('#cpf').val().replace(/\D/g, '');
                
                if (cpf.length !== 11) {
                    e.preventDefault();
                    alert('Por favor, digite um CPF completo.');
                    $('#cpf').focus();
                    return false;
                }
            });
            
            // Auto-focus no campo CPF após 2 segundos se estiver vazio
            setTimeout(function() {
                if (!$('#cpf').val()) {
                    $('#cpf').focus();
                }
            }, 2000);
        });
    </script>
</body>
</html>
