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
    
    // Estatísticas detalhadas
    $stats = [];
    
    // Total de participantes
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM participantes");
    $stats['total_participantes'] = $stmt->fetch()['total'];
    
    // Participantes por status de pagamento
    $stmt = $pdo->query("
        SELECT pg.status, COUNT(*) as total 
        FROM participantes p 
        LEFT JOIN pagamentos pg ON p.id = pg.participante_id 
        GROUP BY pg.status
    ");
    $stats['por_status'] = $stmt->fetchAll();
    
    // Arrecadação
    $stmt = $pdo->query("SELECT SUM(valor) as total FROM pagamentos WHERE status = 'pago'");
    $stats['total_arrecadado'] = $stmt->fetch()['total'] ?? 0;
    
    // Presentes vs Ausentes
    $stmt = $pdo->query("
        SELECT 
            SUM(CASE WHEN presente = 1 THEN 1 ELSE 0 END) as presentes,
            SUM(CASE WHEN presente = 0 THEN 1 ELSE 0 END) as ausentes
        FROM participantes p
        JOIN pagamentos pg ON p.id = pg.participante_id 
        WHERE pg.status = 'pago'
    ");
    $presenca = $stmt->fetch();
    $stats['presentes'] = $presenca['presentes'] ?? 0;
    $stats['ausentes'] = $presenca['ausentes'] ?? 0;
    
    // Inscrições por dia
    $stmt = $pdo->query("
        SELECT DATE(data_inscricao) as data, COUNT(*) as total 
        FROM participantes 
        GROUP BY DATE(data_inscricao) 
        ORDER BY data DESC 
        LIMIT 30
    ");
    $stats['por_dia'] = $stmt->fetchAll();
    
    // Pagamentos por dia
    $stmt = $pdo->query("
        SELECT DATE(data_pagamento) as data, COUNT(*) as total, SUM(valor) as valor_total
        FROM pagamentos 
        WHERE status = 'pago' AND data_pagamento IS NOT NULL
        GROUP BY DATE(data_pagamento) 
        ORDER BY data DESC 
        LIMIT 30
    ");
    $stats['pagamentos_por_dia'] = $stmt->fetchAll();
    
    // Faixa etária
    $stmt = $pdo->query("
        SELECT 
            CASE 
                WHEN TIMESTAMPDIFF(YEAR, data_nascimento, CURDATE()) < 18 THEN 'Menor de 18'
                WHEN TIMESTAMPDIFF(YEAR, data_nascimento, CURDATE()) BETWEEN 18 AND 25 THEN '18-25 anos'
                WHEN TIMESTAMPDIFF(YEAR, data_nascimento, CURDATE()) BETWEEN 26 AND 35 THEN '26-35 anos'
                WHEN TIMESTAMPDIFF(YEAR, data_nascimento, CURDATE()) BETWEEN 36 AND 50 THEN '36-50 anos'
                WHEN TIMESTAMPDIFF(YEAR, data_nascimento, CURDATE()) > 50 THEN 'Mais de 50'
                ELSE 'Não informado'
            END as faixa_etaria,
            COUNT(*) as total
        FROM participantes p
        JOIN pagamentos pg ON p.id = pg.participante_id 
        WHERE pg.status = 'pago'
        GROUP BY faixa_etaria
    ");
    $stats['faixa_etaria'] = $stmt->fetchAll();
    
} catch (Exception $e) {
    die('Erro: ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatórios - XV Desperta tu que dormes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body {
            background-color: #f8f9fa;
        }
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
        }
        .card-header {
            border-radius: 15px 15px 0 0;
        }
        .stat-card {
            transition: transform 0.3s ease;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .chart-container {
            position: relative;
            height: 300px;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-arrow-left me-2"></i>
                Relatórios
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
        <!-- Cabeçalho -->
        <div class="row mb-4">
            <div class="col-md-8">
                <h2><i class="fas fa-chart-pie me-2"></i>Relatórios do Evento</h2>
                <p class="text-muted">Análise detalhada das inscrições e participação</p>
            </div>
            <div class="col-md-4 text-end">
                <div class="btn-group">
                    <button class="btn btn-success" onclick="exportarRelatorio('csv')">
                        <i class="fas fa-file-csv me-2"></i>CSV
                    </button>
                    <button class="btn btn-info" onclick="exportarRelatorio('excel')">
                        <i class="fas fa-file-excel me-2"></i>Excel
                    </button>
                    <button class="btn btn-warning" onclick="window.print()">
                        <i class="fas fa-print me-2"></i>Imprimir
                    </button>
                </div>
            </div>
        </div>

        <!-- Estatísticas Resumo -->
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="card stat-card bg-primary text-white">
                    <div class="card-body text-center">
                        <h3><?php echo $stats['total_participantes']; ?></h3>
                        <p class="mb-0">Total Inscritos</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card stat-card bg-success text-white">
                    <div class="card-body text-center">
                        <h3><?php echo $stats['presentes']; ?></h3>
                        <p class="mb-0">Presentes</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card stat-card bg-info text-white">
                    <div class="card-body text-center">
                        <h3>R$ <?php echo number_format($stats['total_arrecadado'], 2, ',', '.'); ?></h3>
                        <p class="mb-0">Arrecadado</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card stat-card bg-warning text-white">
                    <div class="card-body text-center">
                        <h3><?php echo $stats['total_participantes'] > 0 ? round(($stats['presentes'] / $stats['total_participantes']) * 100, 1) : 0; ?>%</h3>
                        <p class="mb-0">Taxa Presença</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Gráficos -->
        <div class="row mb-4">
            <!-- Status de Pagamento -->
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Status de Pagamento</h5>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="chartStatusPagamento"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Presença -->
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Presença no Evento</h5>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="chartPresenca"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mb-4">
            <!-- Faixa Etária -->
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Faixa Etária</h5>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="chartFaixaEtaria"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Inscrições por Dia -->
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Inscrições por Dia (Últimos 15 dias)</h5>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="chartInscricoesDia"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabelas Detalhadas -->
        <div class="row">
            <!-- Inscrições por Dia -->
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Detalhamento por Dia</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Data</th>
                                        <th>Inscrições</th>
                                        <th>Pagamentos</th>
                                        <th>Valor</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $pagamentos_por_data = [];
                                    foreach ($stats['pagamentos_por_dia'] as $pag) {
                                        $pagamentos_por_data[$pag['data']] = $pag;
                                    }
                                    
                                    foreach (array_slice($stats['por_dia'], 0, 10) as $dia): 
                                        $pagamento_dia = $pagamentos_por_data[$dia['data']] ?? null;
                                    ?>
                                        <tr>
                                            <td><?php echo date('d/m/Y', strtotime($dia['data'])); ?></td>
                                            <td><?php echo $dia['total']; ?></td>
                                            <td><?php echo $pagamento_dia ? $pagamento_dia['total'] : 0; ?></td>
                                            <td>R$ <?php echo $pagamento_dia ? number_format($pagamento_dia['valor_total'], 2, ',', '.') : '0,00'; ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Resumo Geral -->
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Resumo Detalhado</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-12 mb-3">
                                <h6>Status de Pagamento:</h6>
                                <?php foreach ($stats['por_status'] as $status): ?>
                                    <div class="d-flex justify-content-between">
                                        <span><?php echo ucfirst($status['status'] ?? 'Sem status'); ?>:</span>
                                        <span><?php echo $status['total']; ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <div class="col-12 mb-3">
                                <h6>Distribuição Etária:</h6>
                                <?php foreach ($stats['faixa_etaria'] as $faixa): ?>
                                    <div class="d-flex justify-content-between">
                                        <span><?php echo $faixa['faixa_etaria']; ?>:</span>
                                        <span><?php echo $faixa['total']; ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Cores padrão
        const cores = {
            primary: '#667eea',
            success: '#28a745',
            warning: '#ffc107',
            danger: '#dc3545',
            info: '#17a2b8',
            secondary: '#6c757d'
        };

        // Gráfico Status Pagamento
        const ctxStatus = document.getElementById('chartStatusPagamento').getContext('2d');
        new Chart(ctxStatus, {
            type: 'doughnut',
            data: {
                labels: [<?php echo "'" . implode("','", array_map(function($s) { return ucfirst($s['status'] ?? 'Sem status'); }, $stats['por_status'])) . "'"; ?>],
                datasets: [{
                    data: [<?php echo implode(',', array_map(function($s) { return $s['total']; }, $stats['por_status'])); ?>],
                    backgroundColor: [cores.success, cores.warning, cores.danger, cores.secondary]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });

        // Gráfico Presença
        const ctxPresenca = document.getElementById('chartPresenca').getContext('2d');
        new Chart(ctxPresenca, {
            type: 'pie',
            data: {
                labels: ['Presentes', 'Ausentes'],
                datasets: [{
                    data: [<?php echo $stats['presentes']; ?>, <?php echo $stats['ausentes']; ?>],
                    backgroundColor: [cores.success, cores.secondary]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });

        // Gráfico Faixa Etária
        const ctxFaixa = document.getElementById('chartFaixaEtaria').getContext('2d');
        new Chart(ctxFaixa, {
            type: 'bar',
            data: {
                labels: [<?php echo "'" . implode("','", array_map(function($f) { return $f['faixa_etaria']; }, $stats['faixa_etaria'])) . "'"; ?>],
                datasets: [{
                    label: 'Participantes',
                    data: [<?php echo implode(',', array_map(function($f) { return $f['total']; }, $stats['faixa_etaria'])); ?>],
                    backgroundColor: cores.primary
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });

        // Gráfico Inscrições por Dia
        const ctxDia = document.getElementById('chartInscricoesDia').getContext('2d');
        new Chart(ctxDia, {
            type: 'line',
            data: {
                labels: [<?php echo "'" . implode("','", array_map(function($d) { return date('d/m', strtotime($d['data'])); }, array_reverse(array_slice($stats['por_dia'], 0, 15)))) . "'"; ?>],
                datasets: [{
                    label: 'Inscrições',
                    data: [<?php echo implode(',', array_map(function($d) { return $d['total']; }, array_reverse(array_slice($stats['por_dia'], 0, 15)))); ?>],
                    borderColor: cores.info,
                    backgroundColor: cores.info + '20',
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });

        function exportarRelatorio(formato) {
            window.open(`exportar.php?tipo=relatorio&formato=${formato}`, '_blank');
        }
    </script>
</body>
</html>
