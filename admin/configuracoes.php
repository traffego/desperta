<?php
require_once '../config.php';
session_start();

// Verificar se está logado
if (!isset($_SESSION['admin_logado']) || !$_SESSION['admin_logado']) {
    header('Location: login.php');
    exit;
}

$sucesso = null;
$erro = null;

// Arquivo de configurações customizadas
$config_file = '../config_evento.json';

// Configurações padrão
$configuracoes_default = [
    'evento_nome' => 'XV Desperta tu que dormes',
    'evento_descricao' => 'Um encontro de fé, esperança e renovação espiritual',
    'evento_data' => '',
    'evento_local' => '',
    'evento_horario' => '',
    'valor_inscricao' => 5.00,
    'max_participantes' => 0,
    'inscricoes_abertas' => true,
    'checkin_liberado' => true,
    'email_organizador' => '',
    'telefone_organizador' => '',
    'mensagem_confirmacao' => 'Sua inscrição foi confirmada com sucesso! Em breve você receberá mais informações sobre o evento.',
    'cor_primaria' => '#667eea',
    'cor_secundaria' => '#764ba2'
];

// Carregar configurações existentes
$configuracoes = $configuracoes_default;
if (file_exists($config_file)) {
    $config_json = file_get_contents($config_file);
    $config_carregado = json_decode($config_json, true);
    if ($config_carregado) {
        $configuracoes = array_merge($configuracoes_default, $config_carregado);
    }
}

// Processar formulário
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $novas_config = [
            'evento_nome' => trim($_POST['evento_nome'] ?? ''),
            'evento_descricao' => trim($_POST['evento_descricao'] ?? ''),
            'evento_data' => $_POST['evento_data'] ?? '',
            'evento_local' => trim($_POST['evento_local'] ?? ''),
            'evento_horario' => trim($_POST['evento_horario'] ?? ''),
            'valor_inscricao' => floatval($_POST['valor_inscricao'] ?? 0),
            'max_participantes' => intval($_POST['max_participantes'] ?? 0),
            'inscricoes_abertas' => isset($_POST['inscricoes_abertas']),
            'checkin_liberado' => isset($_POST['checkin_liberado']),
            'email_organizador' => trim($_POST['email_organizador'] ?? ''),
            'telefone_organizador' => trim($_POST['telefone_organizador'] ?? ''),
            'mensagem_confirmacao' => trim($_POST['mensagem_confirmacao'] ?? ''),
            'cor_primaria' => $_POST['cor_primaria'] ?? '#667eea',
            'cor_secundaria' => $_POST['cor_secundaria'] ?? '#764ba2'
        ];
        
        // Validações básicas
        if (empty($novas_config['evento_nome'])) {
            throw new Exception('O nome do evento é obrigatório.');
        }
        
        if ($novas_config['valor_inscricao'] < 0) {
            throw new Exception('O valor da inscrição não pode ser negativo.');
        }
        
        if (!empty($novas_config['email_organizador']) && !filter_var($novas_config['email_organizador'], FILTER_VALIDATE_EMAIL)) {
            throw new Exception('E-mail do organizador inválido.');
        }
        
        // Salvar configurações
        $json_config = json_encode($novas_config, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        if (file_put_contents($config_file, $json_config)) {
            $configuracoes = $novas_config;
            $sucesso = 'Configurações salvas com sucesso!';
        } else {
            throw new Exception('Erro ao salvar configurações.');
        }
        
    } catch (Exception $e) {
        $erro = $e->getMessage();
    }
}

try {
    $pdo = getConnection();
    
    // Estatísticas rápidas
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM participantes");
    $total_participantes = $stmt->fetch()['total'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM pagamentos WHERE status = 'pago'");
    $participantes_pagos = $stmt->fetch()['total'];
    
} catch (Exception $e) {
    // Ignore erros de estatísticas
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configurações - XV Desperta tu que dormes</title>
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
        .form-control, .form-select {
            border-radius: 10px;
        }
        .btn-primary {
            background: linear-gradient(45deg, #667eea, #764ba2);
            border: none;
            border-radius: 25px;
        }
        .color-preview {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: 2px solid #dee2e6;
            display: inline-block;
            margin-left: 10px;
        }
        .stats-card {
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
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-arrow-left me-2"></i>
                Configurações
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
        <div class="row">
            <!-- Estatísticas Laterais -->
            <div class="col-md-4 mb-4">
                <div class="card stats-card">
                    <div class="card-body text-center">
                        <h5 class="card-title">
                            <i class="fas fa-chart-bar me-2"></i>
                            Status Atual
                        </h5>
                        
                        <div class="mb-3">
                            <h3><?php echo $total_participantes ?? 0; ?></h3>
                            <p class="mb-0">Total de Inscrições</p>
                        </div>
                        
                        <div class="mb-3">
                            <h3><?php echo $participantes_pagos ?? 0; ?></h3>
                            <p class="mb-0">Pagamentos Confirmados</p>
                        </div>
                        
                        <div class="mb-3">
                            <h3><?php echo $configuracoes['max_participantes'] > 0 ? $configuracoes['max_participantes'] : '∞'; ?></h3>
                            <p class="mb-0">Limite de Participantes</p>
                        </div>
                        
                        <div class="mb-0">
                            <span class="badge bg-<?php echo $configuracoes['inscricoes_abertas'] ? 'success' : 'danger'; ?> fs-6">
                                <?php echo $configuracoes['inscricoes_abertas'] ? 'Inscrições Abertas' : 'Inscrições Fechadas'; ?>
                            </span>
                        </div>
                    </div>
                </div>
                
                <div class="card mt-4">
                    <div class="card-header">
                        <h6 class="mb-0">
                            <i class="fas fa-info-circle me-2"></i>
                            Informações
                        </h6>
                    </div>
                    <div class="card-body">
                        <ul class="list-unstyled mb-0">
                            <li class="mb-2">
                                <i class="fas fa-file-code text-primary me-2"></i>
                                <small>As configurações são salvas em <code>config_evento.json</code></small>
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-palette text-primary me-2"></i>
                                <small>As cores são aplicadas automaticamente no site</small>
                            </li>
                            <li class="mb-0">
                                <i class="fas fa-shield-alt text-primary me-2"></i>
                                <small>Apenas administradores podem alterar estas configurações</small>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Formulário de Configurações -->
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-cogs me-2"></i>
                            Configurações do Evento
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

                        <form method="POST">
                            <!-- Informações Básicas -->
                            <h6 class="border-bottom pb-2 mb-3">
                                <i class="fas fa-info me-2"></i>Informações Básicas
                            </h6>
                            
                            <div class="row mb-3">
                                <div class="col-md-8">
                                    <label for="evento_nome" class="form-label">Nome do Evento *</label>
                                    <input type="text" class="form-control" id="evento_nome" name="evento_nome" 
                                           value="<?php echo htmlspecialchars($configuracoes['evento_nome']); ?>" required>
                                </div>
                                <div class="col-md-4">
                                    <label for="valor_inscricao" class="form-label">Valor da Inscrição (R$)</label>
                                    <input type="number" class="form-control" id="valor_inscricao" name="valor_inscricao" 
                                           step="0.01" min="0" value="<?php echo $configuracoes['valor_inscricao']; ?>">
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="evento_descricao" class="form-label">Descrição do Evento</label>
                                <textarea class="form-control" id="evento_descricao" name="evento_descricao" rows="2"><?php echo htmlspecialchars($configuracoes['evento_descricao']); ?></textarea>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <label for="evento_data" class="form-label">Data do Evento</label>
                                    <input type="date" class="form-control" id="evento_data" name="evento_data" 
                                           value="<?php echo $configuracoes['evento_data']; ?>">
                                </div>
                                <div class="col-md-4">
                                    <label for="evento_horario" class="form-label">Horário</label>
                                    <input type="text" class="form-control" id="evento_horario" name="evento_horario" 
                                           placeholder="Ex: 19:00" value="<?php echo htmlspecialchars($configuracoes['evento_horario']); ?>">
                                </div>
                                <div class="col-md-4">
                                    <label for="max_participantes" class="form-label">Limite de Participantes</label>
                                    <input type="number" class="form-control" id="max_participantes" name="max_participantes" 
                                           min="0" placeholder="0 = sem limite" value="<?php echo $configuracoes['max_participantes']; ?>">
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <label for="evento_local" class="form-label">Local do Evento</label>
                                <input type="text" class="form-control" id="evento_local" name="evento_local" 
                                       placeholder="Ex: Igreja São João, Rua das Flores, 123" 
                                       value="<?php echo htmlspecialchars($configuracoes['evento_local']); ?>">
                            </div>

                            <!-- Configurações de Sistema -->
                            <h6 class="border-bottom pb-2 mb-3">
                                <i class="fas fa-cog me-2"></i>Configurações do Sistema
                            </h6>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="inscricoes_abertas" 
                                               name="inscricoes_abertas" <?php echo $configuracoes['inscricoes_abertas'] ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="inscricoes_abertas">
                                            Inscrições Abertas
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="checkin_liberado" 
                                               name="checkin_liberado" <?php echo $configuracoes['checkin_liberado'] ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="checkin_liberado">
                                            Check-in Liberado
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <!-- Contato -->
                            <h6 class="border-bottom pb-2 mb-3">
                                <i class="fas fa-address-book me-2"></i>Contato do Organizador
                            </h6>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="email_organizador" class="form-label">E-mail</label>
                                    <input type="email" class="form-control" id="email_organizador" name="email_organizador" 
                                           value="<?php echo htmlspecialchars($configuracoes['email_organizador']); ?>">
                                </div>
                                <div class="col-md-6">
                                    <label for="telefone_organizador" class="form-label">Telefone</label>
                                    <input type="tel" class="form-control" id="telefone_organizador" name="telefone_organizador" 
                                           value="<?php echo htmlspecialchars($configuracoes['telefone_organizador']); ?>">
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <label for="mensagem_confirmacao" class="form-label">Mensagem de Confirmação</label>
                                <textarea class="form-control" id="mensagem_confirmacao" name="mensagem_confirmacao" 
                                          rows="3"><?php echo htmlspecialchars($configuracoes['mensagem_confirmacao']); ?></textarea>
                            </div>

                            <!-- Personalização Visual -->
                            <h6 class="border-bottom pb-2 mb-3">
                                <i class="fas fa-palette me-2"></i>Personalização Visual
                            </h6>
                            
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <label for="cor_primaria" class="form-label">Cor Primária</label>
                                    <div class="d-flex align-items-center">
                                        <input type="color" class="form-control" id="cor_primaria" name="cor_primaria" 
                                               value="<?php echo $configuracoes['cor_primaria']; ?>" style="width: 60px;">
                                        <span class="ms-2"><?php echo $configuracoes['cor_primaria']; ?></span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label for="cor_secundaria" class="form-label">Cor Secundária</label>
                                    <div class="d-flex align-items-center">
                                        <input type="color" class="form-control" id="cor_secundaria" name="cor_secundaria" 
                                               value="<?php echo $configuracoes['cor_secundaria']; ?>" style="width: 60px;">
                                        <span class="ms-2"><?php echo $configuracoes['cor_secundaria']; ?></span>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex justify-content-between">
                                <a href="dashboard.php" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left me-2"></i>Voltar
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Salvar Configurações
                                </button>
                            </div>
                        </form>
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
            // Máscara para telefone
            $('#telefone_organizador').mask('(00) 00000-0000');
        });
    </script>
</body>
</html>
