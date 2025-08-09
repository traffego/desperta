<?php
require_once '../config.php';
session_start();

// Verificar se está logado
if (!isset($_SESSION['admin_logado']) || !$_SESSION['admin_logado']) {
    header('Location: login.php');
    exit;
}

try {
    $pdo = getConnection();
    
    // Estatísticas gerais
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM participantes");
    $total_participantes = $stmt->fetch()['total'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM pagamentos WHERE status = 'pago'");
    $pagamentos_confirmados = $stmt->fetch()['total'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM pagamentos WHERE status = 'pendente'");
    $pagamentos_pendentes = $stmt->fetch()['total'];
    
    $stmt = $pdo->query("SELECT SUM(valor) as total FROM pagamentos WHERE status = 'pago'");
    $total_arrecadado = $stmt->fetch()['total'] ?? 0;
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM participantes WHERE presente = 1");
    $presentes = $stmt->fetch()['total'];
    
} catch (Exception $e) {
    die('Erro: ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - XV Desperta tu que dormes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .navbar-brand {
            font-weight: bold;
        }
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
        }
        .card-icon {
            font-size: 2.5rem;
            margin-bottom: 10px;
        }
        .stat-card {
            transition: transform 0.3s ease;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .btn-action {
            border-radius: 25px;
            padding: 12px 30px;
            font-weight: 600;
            margin: 5px;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="#">
                <i class="fas fa-cross me-2"></i>
                XV Desperta tu que dormes - Admin
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="logout.php">
                    <i class="fas fa-sign-out-alt me-1"></i>Sair
                </a>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        <!-- Estatísticas -->
        <div class="row mb-4">
            <div class="col-12">
                <h2><i class="fas fa-chart-bar me-2"></i>Estatísticas do Evento</h2>
            </div>
        </div>
        
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="card stat-card bg-primary text-white">
                    <div class="card-body text-center">
                        <div class="card-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <h3><?php echo $total_participantes; ?></h3>
                        <p class="mb-0">Total de Inscrições</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3 mb-3">
                <div class="card stat-card bg-success text-white">
                    <div class="card-body text-center">
                        <div class="card-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <h3><?php echo $pagamentos_confirmados; ?></h3>
                        <p class="mb-0">Pagamentos Confirmados</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3 mb-3">
                <div class="card stat-card bg-warning text-white">
                    <div class="card-body text-center">
                        <div class="card-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <h3><?php echo $pagamentos_pendentes; ?></h3>
                        <p class="mb-0">Pagamentos Pendentes</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3 mb-3">
                <div class="card stat-card bg-info text-white">
                    <div class="card-body text-center">
                        <div class="card-icon">
                            <i class="fas fa-money-bill"></i>
                        </div>
                        <h3>R$ <?php echo number_format($total_arrecadado, 2, ',', '.'); ?></h3>
                        <p class="mb-0">Total Arrecadado</p>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row mb-4">
            <div class="col-md-6 mb-3">
                <div class="card stat-card bg-secondary text-white">
                    <div class="card-body text-center">
                        <div class="card-icon">
                            <i class="fas fa-user-check"></i>
                        </div>
                        <h3><?php echo $presentes; ?></h3>
                        <p class="mb-0">Participantes Presentes</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6 mb-3">
                <div class="card stat-card bg-dark text-white">
                    <div class="card-body text-center">
                        <div class="card-icon">
                            <i class="fas fa-percentage"></i>
                        </div>
                        <h3><?php echo $total_participantes > 0 ? round(($presentes / $total_participantes) * 100, 1) : 0; ?>%</h3>
                        <p class="mb-0">Taxa de Presença</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Ações Rápidas -->
        <div class="row mb-4">
            <div class="col-12">
                <h2><i class="fas fa-cogs me-2"></i>Ações Rápidas</h2>
            </div>
        </div>
        
        <div class="row mb-4">
            <div class="col-12 text-center">
                <a href="participantes.php" class="btn btn-primary btn-action">
                    <i class="fas fa-list me-2"></i>
                    Ver Participantes
                </a>
                <a href="checkin.php" class="btn btn-success btn-action">
                    <i class="fas fa-check me-2"></i>
                    Check-in
                </a>
                <a href="pagamentos.php" class="btn btn-secondary btn-action">
                    <i class="fas fa-credit-card me-2"></i>
                    Pagamentos
                </a>
                <a href="relatorios.php" class="btn btn-info btn-action">
                    <i class="fas fa-chart-pie me-2"></i>
                    Relatórios
                </a>
                <a href="configuracoes.php" class="btn btn-warning btn-action">
                    <i class="fas fa-cogs me-2"></i>
                    Configurações
                </a>
                <a href="../index.php" class="btn btn-outline-secondary btn-action" target="_blank">
                    <i class="fas fa-external-link-alt me-2"></i>
                    Ver Site
                </a>
            </div>
        </div>

        <!-- Últimas Inscrições -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-clock me-2"></i>
                            Últimas Inscrições
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php
                        try {
                            $stmt = $pdo->query("
                                SELECT p.nome, p.email, pg.status, p.data_inscricao 
                                FROM participantes p 
                                LEFT JOIN pagamentos pg ON p.id = pg.participante_id 
                                ORDER BY p.data_inscricao DESC 
                                LIMIT 5
                            ");
                            $ultimas_inscricoes = $stmt->fetchAll();
                            
                            if ($ultimas_inscricoes):
                        ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Nome</th>
                                            <th>E-mail</th>
                                            <th>Status</th>
                                            <th>Data</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($ultimas_inscricoes as $inscricao): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($inscricao['nome']); ?></td>
                                                <td><?php echo htmlspecialchars($inscricao['email']); ?></td>
                                                <td>
                                                    <?php
                                                    $status = $inscricao['status'] ?? 'pendente';
                                                    $badges = [
                                                        'pago' => 'success',
                                                        'pendente' => 'warning',
                                                        'expirado' => 'danger',
                                                        'cancelado' => 'secondary'
                                                    ];
                                                    $badge_class = $badges[$status] ?? 'secondary';
                                                    ?>
                                                    <span class="badge bg-<?php echo $badge_class; ?>">
                                                        <?php echo ucfirst($status); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo date('d/m/Y H:i', strtotime($inscricao['data_inscricao'])); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-center text-muted">Nenhuma inscrição encontrada.</p>
                        <?php endif; ?>
                        <?php } catch (Exception $e): ?>
                            <div class="alert alert-danger">
                                Erro ao carregar inscrições: <?php echo htmlspecialchars($e->getMessage()); ?>
                            </div>
                        <?php endtry; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
