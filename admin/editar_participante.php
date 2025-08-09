<?php
require_once '../config.php';
session_start();

// Verificar se está logado
if (!isset($_SESSION['admin_logado']) || !$_SESSION['admin_logado']) {
    header('Location: login.php');
    exit;
}

$participante_id = $_GET['id'] ?? $_POST['id'] ?? '';
$sucesso = null;
$erro = null;

if (empty($participante_id)) {
    header('Location: participantes.php');
    exit;
}

try {
    $pdo = getConnection();
    
    // Processar edição
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['salvar'])) {
        $nome = trim($_POST['nome'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $telefone = formatTelefone($_POST['telefone'] ?? '');
        $data_nascimento = $_POST['data_nascimento'] ?? '';
        $endereco = trim($_POST['endereco'] ?? '');
        
        // Validações
        if (empty($nome) || empty($email) || empty($telefone) || empty($data_nascimento)) {
            throw new Exception('Por favor, preencha todos os campos obrigatórios.');
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('E-mail inválido.');
        }
        
        if (strlen($telefone) < 10) {
            throw new Exception('Telefone inválido.');
        }
        
        // Verificar se o email não está sendo usado por outro participante
        $stmt = $pdo->prepare("SELECT id FROM participantes WHERE email = ? AND id != ?");
        $stmt->execute([$email, $participante_id]);
        if ($stmt->fetch()) {
            throw new Exception('Este e-mail já está sendo usado por outro participante.');
        }
        
        // Atualizar participante
        $stmt = $pdo->prepare("
            UPDATE participantes 
            SET nome = ?, email = ?, telefone = ?, data_nascimento = ?, endereco = ?
            WHERE id = ?
        ");
        
        $resultado = $stmt->execute([$nome, $email, $telefone, $data_nascimento, $endereco, $participante_id]);
        
        if ($resultado) {
            $sucesso = 'Participante atualizado com sucesso!';
        } else {
            throw new Exception('Erro ao atualizar participante.');
        }
    }
    
    // Buscar dados do participante
    $stmt = $pdo->prepare("
        SELECT p.*, pg.status as status_pagamento, pg.valor, pg.data_pagamento, pg.txid
        FROM participantes p 
        LEFT JOIN pagamentos pg ON p.id = pg.participante_id 
        WHERE p.id = ?
    ");
    $stmt->execute([$participante_id]);
    $participante = $stmt->fetch();
    
    if (!$participante) {
        throw new Exception('Participante não encontrado.');
    }
    
} catch (Exception $e) {
    $erro = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Participante - XV Desperta tu que dormes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
        }
        .form-control {
            border-radius: 10px;
        }
        .btn-primary {
            background: linear-gradient(45deg, #667eea, #764ba2);
            border: none;
            border-radius: 25px;
        }
        .info-card {
            background: linear-gradient(45deg, #f093fb 0%, #f5576c 100%);
            color: white;
            border-radius: 15px;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="participantes.php">
                <i class="fas fa-arrow-left me-2"></i>
                Editar Participante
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

    <div class="container py-4">
        <?php if (!$erro && $participante): ?>
            <div class="row">
                <!-- Informações do Pagamento -->
                <div class="col-md-4 mb-4">
                    <div class="card info-card">
                        <div class="card-body">
                            <h5 class="card-title">
                                <i class="fas fa-info-circle me-2"></i>
                                Informações do Pagamento
                            </h5>
                            
                            <div class="mb-3">
                                <strong>Status:</strong>
                                <?php
                                $status = $participante['status_pagamento'] ?? 'pendente';
                                $badges = [
                                    'pago' => 'success',
                                    'pendente' => 'warning',
                                    'expirado' => 'danger',
                                    'cancelado' => 'secondary'
                                ];
                                $badge_class = $badges[$status] ?? 'secondary';
                                ?>
                                <br><span class="badge bg-<?php echo $badge_class; ?>">
                                    <?php echo ucfirst($status); ?>
                                </span>
                            </div>
                            
                            <?php if ($participante['valor']): ?>
                                <div class="mb-3">
                                    <strong>Valor:</strong><br>
                                    R$ <?php echo number_format($participante['valor'], 2, ',', '.'); ?>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($participante['data_pagamento']): ?>
                                <div class="mb-3">
                                    <strong>Data do Pagamento:</strong><br>
                                    <?php echo date('d/m/Y H:i', strtotime($participante['data_pagamento'])); ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="mb-3">
                                <strong>Presença:</strong><br>
                                <?php if ($participante['presente']): ?>
                                    <span class="badge bg-success">
                                        <i class="fas fa-check me-1"></i>Presente
                                    </span>
                                    <?php if ($participante['data_checkin']): ?>
                                        <br><small>Check-in: <?php echo date('d/m/Y H:i', strtotime($participante['data_checkin'])); ?></small>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Ausente</span>
                                <?php endif; ?>
                            </div>
                            
                            <?php if ($participante['txid']): ?>
                                <div class="mb-0">
                                    <strong>TXID:</strong><br>
                                    <small class="font-monospace"><?php echo htmlspecialchars($participante['txid']); ?></small>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Formulário de Edição -->
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-edit me-2"></i>
                                Dados do Participante
                            </h5>
                        </div>
                        <div class="card-body">
                            <?php if ($sucesso): ?>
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

                            <form method="POST" id="formEdicao">
                                <input type="hidden" name="id" value="<?php echo $participante_id; ?>">
                                
                                <div class="row">
                                    <div class="col-12 mb-3">
                                        <label for="nome" class="form-label">
                                            <i class="fas fa-user me-1"></i>Nome Completo *
                                        </label>
                                        <input type="text" class="form-control" id="nome" name="nome" 
                                               value="<?php echo htmlspecialchars($participante['nome']); ?>" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="email" class="form-label">
                                            <i class="fas fa-envelope me-1"></i>E-mail *
                                        </label>
                                        <input type="email" class="form-control" id="email" name="email" 
                                               value="<?php echo htmlspecialchars($participante['email']); ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="cpf" class="form-label">
                                            <i class="fas fa-id-card me-1"></i>CPF
                                        </label>
                                        <input type="text" class="form-control" id="cpf" name="cpf" 
                                               value="<?php echo htmlspecialchars($participante['cpf']); ?>" readonly>
                                        <div class="form-text">O CPF não pode ser alterado.</div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="telefone" class="form-label">
                                            <i class="fas fa-phone me-1"></i>Telefone *
                                        </label>
                                        <input type="tel" class="form-control" id="telefone" name="telefone" 
                                               value="<?php echo htmlspecialchars($participante['telefone']); ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="data_nascimento" class="form-label">
                                            <i class="fas fa-birthday-cake me-1"></i>Data de Nascimento *
                                        </label>
                                        <input type="date" class="form-control" id="data_nascimento" name="data_nascimento" 
                                               value="<?php echo $participante['data_nascimento']; ?>" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-12 mb-4">
                                        <label for="endereco" class="form-label">
                                            <i class="fas fa-home me-1"></i>Endereço Completo
                                        </label>
                                        <textarea class="form-control" id="endereco" name="endereco" rows="3"><?php echo htmlspecialchars($participante['endereco']); ?></textarea>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-12 mb-3">
                                        <small class="text-muted">
                                            <i class="fas fa-info-circle me-1"></i>
                                            Data da inscrição: <?php echo date('d/m/Y H:i', strtotime($participante['data_inscricao'])); ?>
                                        </small>
                                    </div>
                                </div>

                                <div class="d-flex justify-content-between">
                                    <a href="participantes.php" class="btn btn-secondary">
                                        <i class="fas fa-arrow-left me-2"></i>Voltar
                                    </a>
                                    <div>
                                        <?php if (!$participante['presente'] && $participante['status_pagamento'] === 'pago'): ?>
                                            <button type="button" class="btn btn-success me-2" onclick="marcarPresente()">
                                                <i class="fas fa-check me-2"></i>Marcar Presente
                                            </button>
                                        <?php endif; ?>
                                        <button type="submit" name="salvar" class="btn btn-primary">
                                            <i class="fas fa-save me-2"></i>Salvar Alterações
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="row justify-content-center">
                <div class="col-md-6">
                    <div class="alert alert-danger text-center">
                        <i class="fas fa-exclamation-triangle fa-3x mb-3"></i>
                        <h4>Erro</h4>
                        <p><?php echo htmlspecialchars($erro ?? 'Participante não encontrado'); ?></p>
                        <a href="participantes.php" class="btn btn-primary">
                            <i class="fas fa-arrow-left me-2"></i>Voltar para Lista
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.16/jquery.mask.min.js"></script>
    
    <script>
        $(document).ready(function() {
            // Máscara para telefone
            $('#telefone').mask('(00) 00000-0000');
            
            // Validação do formulário
            $('#formEdicao').on('submit', function(e) {
                let telefone = $('#telefone').val().replace(/\D/g, '');
                if (telefone.length < 10) {
                    e.preventDefault();
                    alert('Por favor, insira um telefone válido.');
                    $('#telefone').focus();
                    return false;
                }
            });
        });
        
        function marcarPresente() {
            if (confirm('Confirmar presença deste participante?')) {
                fetch('marcar_presente.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `id=<?php echo $participante_id; ?>`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Erro ao marcar presença: ' + (data.error || 'Erro desconhecido'));
                    }
                })
                .catch(error => {
                    alert('Erro ao marcar presença');
                });
            }
        }
    </script>
</body>
</html>
