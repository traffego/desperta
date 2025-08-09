<?php
require_once '../config.php';
session_start();

// Verificar se está logado
if (!isset($_SESSION['admin_logado']) || !$_SESSION['admin_logado']) {
    header('Location: login.php');
    exit;
}

// Filtros
$filtro_status = $_GET['status'] ?? '';
$filtro_data_inicio = $_GET['data_inicio'] ?? '';
$filtro_data_fim = $_GET['data_fim'] ?? '';

$sucesso = null;
$erro = null;

// Processar ações
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';
    $pagamento_id = $_POST['pagamento_id'] ?? '';
    
    try {
        $pdo = getConnection();
        
        if ($acao === 'confirmar_manual' && !empty($pagamento_id)) {
            // Confirmar pagamento manualmente
            $stmt = $pdo->prepare("
                UPDATE pagamentos 
                SET status = 'pago', data_pagamento = NOW() 
                WHERE id = ? AND status = 'pendente'
            ");
            $resultado = $stmt->execute([$pagamento_id]);
            
            if ($resultado && $stmt->rowCount() > 0) {
                $sucesso = 'Pagamento confirmado manualmente com sucesso!';
            } else {
                throw new Exception('Não foi possível confirmar o pagamento.');
            }
            
        } elseif ($acao === 'cancelar' && !empty($pagamento_id)) {
            // Cancelar pagamento
            $stmt = $pdo->prepare("
                UPDATE pagamentos 
                SET status = 'cancelado' 
                WHERE id = ? AND status IN ('pendente', 'expirado')
            ");
            $resultado = $stmt->execute([$pagamento_id]);
            
            if ($resultado && $stmt->rowCount() > 0) {
                $sucesso = 'Pagamento cancelado com sucesso!';
            } else {
                throw new Exception('Não foi possível cancelar o pagamento.');
            }
        }
        
    } catch (Exception $e) {
        $erro = $e->getMessage();
    }
}

try {
    $pdo = getConnection();
    
    // Construir query com filtros
    $where_conditions = [];
    $params = [];
    
    if (!empty($filtro_status)) {
        $where_conditions[] = "pg.status = ?";
        $params[] = $filtro_status;
    }
    
    if (!empty($filtro_data_inicio)) {
        $where_conditions[] = "DATE(pg.data_criacao) >= ?";
        $params[] = $filtro_data_inicio;
    }
    
    if (!empty($filtro_data_fim)) {
        $where_conditions[] = "DATE(pg.data_criacao) <= ?";
        $params[] = $filtro_data_fim;
    }
    
    $where_clause = '';
    if (!empty($where_conditions)) {
        $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
    }
    
    $sql = "
        SELECT 
            pg.*,
            p.nome,
            p.email,
            p.cpf
        FROM pagamentos pg
        JOIN participantes p ON pg.participante_id = p.id
        $where_clause
        ORDER BY pg.data_criacao DESC
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $pagamentos = $stmt->fetchAll();
    
    // Estatísticas
    $stmt = $pdo->query("
        SELECT 
            status,
            COUNT(*) as quantidade,
            SUM(valor) as total_valor
        FROM pagamentos 
        GROUP BY status
    ");
    $stats_por_status = $stmt->fetchAll();
    
} catch (Exception $e) {
    die('Erro: ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestão de Pagamentos - XV Desperta tu que dormes</title>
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
        .table th {
            border-top: none;
            font-weight: 600;
        }
        .btn-sm {
            border-radius: 15px;
        }
        .filter-card {
            background: linear-gradient(45deg, #667eea, #764ba2);
            color: white;
        }
        .stat-card {
            transition: transform 0.3s ease;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-arrow-left me-2"></i>
                Gestão de Pagamentos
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
        <!-- Mensagens -->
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

        <!-- Estatísticas -->
        <div class="row mb-4">
            <?php foreach ($stats_por_status as $stat): ?>
                <div class="col-md-3 mb-3">
                    <?php
                    $badge_classes = [
                        'pago' => 'success',
                        'pendente' => 'warning',
                        'expirado' => 'danger',
                        'cancelado' => 'secondary'
                    ];
                    $badge_class = $badge_classes[$stat['status']] ?? 'secondary';
                    ?>
                    <div class="card stat-card bg-<?php echo $badge_class; ?> text-white">
                        <div class="card-body text-center">
                            <h3><?php echo $stat['quantidade']; ?></h3>
                            <p class="mb-1"><?php echo ucfirst($stat['status']); ?></p>
                            <small>R$ <?php echo number_format($stat['total_valor'], 2, ',', '.'); ?></small>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Filtros -->
        <div class="card filter-card mb-4">
            <div class="card-body">
                <h5 class="card-title mb-3">
                    <i class="fas fa-filter me-2"></i>Filtros
                </h5>
                <form method="GET" class="row g-3">
                    <div class="col-md-3">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status">
                            <option value="">Todos</option>
                            <option value="pago" <?php echo $filtro_status === 'pago' ? 'selected' : ''; ?>>Pago</option>
                            <option value="pendente" <?php echo $filtro_status === 'pendente' ? 'selected' : ''; ?>>Pendente</option>
                            <option value="expirado" <?php echo $filtro_status === 'expirado' ? 'selected' : ''; ?>>Expirado</option>
                            <option value="cancelado" <?php echo $filtro_status === 'cancelado' ? 'selected' : ''; ?>>Cancelado</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="data_inicio" class="form-label">Data Início</label>
                        <input type="date" class="form-control" id="data_inicio" name="data_inicio" 
                               value="<?php echo htmlspecialchars($filtro_data_inicio); ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="data_fim" class="form-label">Data Fim</label>
                        <input type="date" class="form-control" id="data_fim" name="data_fim" 
                               value="<?php echo htmlspecialchars($filtro_data_fim); ?>">
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <button type="submit" class="btn btn-light me-2">
                            <i class="fas fa-search me-1"></i>Filtrar
                        </button>
                        <a href="pagamentos.php" class="btn btn-outline-light">
                            <i class="fas fa-times me-1"></i>Limpar
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Lista de Pagamentos -->
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    <i class="fas fa-credit-card me-2"></i>
                    Lista de Pagamentos (<?php echo count($pagamentos); ?>)
                </h5>
                <div>
                    <button class="btn btn-success btn-sm" onclick="exportarPagamentos()">
                        <i class="fas fa-download me-1"></i>Exportar
                    </button>
                </div>
            </div>
            <div class="card-body">
                <?php if (!empty($pagamentos)): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Participante</th>
                                    <th>TXID</th>
                                    <th>Valor</th>
                                    <th>Status</th>
                                    <th>Data Criação</th>
                                    <th>Data Pagamento</th>
                                    <th>Data Vencimento</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pagamentos as $pagamento): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($pagamento['nome']); ?></strong><br>
                                            <small class="text-muted"><?php echo htmlspecialchars($pagamento['email']); ?></small><br>
                                            <small class="text-muted"><?php echo htmlspecialchars($pagamento['cpf']); ?></small>
                                        </td>
                                        <td>
                                            <code class="small"><?php echo htmlspecialchars($pagamento['txid']); ?></code>
                                        </td>
                                        <td>
                                            <strong>R$ <?php echo number_format($pagamento['valor'], 2, ',', '.'); ?></strong>
                                        </td>
                                        <td>
                                            <?php
                                            $status = $pagamento['status'];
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
                                        <td>
                                            <?php echo date('d/m/Y H:i', strtotime($pagamento['data_criacao'])); ?>
                                        </td>
                                        <td>
                                            <?php echo $pagamento['data_pagamento'] ? date('d/m/Y H:i', strtotime($pagamento['data_pagamento'])) : '-'; ?>
                                        </td>
                                        <td>
                                            <?php 
                                            if ($pagamento['data_vencimento']) {
                                                $vencimento = new DateTime($pagamento['data_vencimento']);
                                                $agora = new DateTime();
                                                $class = $vencimento < $agora ? 'text-danger' : 'text-muted';
                                                echo '<span class="' . $class . '">' . $vencimento->format('d/m/Y H:i') . '</span>';
                                            } else {
                                                echo '-';
                                            }
                                            ?>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <?php if ($pagamento['status'] === 'pendente'): ?>
                                                    <button class="btn btn-outline-success" 
                                                            onclick="confirmarPagamento(<?php echo $pagamento['id']; ?>)"
                                                            title="Confirmar Pagamento">
                                                        <i class="fas fa-check"></i>
                                                    </button>
                                                <?php endif; ?>
                                                
                                                <?php if (in_array($pagamento['status'], ['pendente', 'expirado'])): ?>
                                                    <button class="btn btn-outline-danger" 
                                                            onclick="cancelarPagamento(<?php echo $pagamento['id']; ?>)"
                                                            title="Cancelar Pagamento">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                <?php endif; ?>
                                                
                                                <button class="btn btn-outline-primary" 
                                                        onclick="verDetalhes(<?php echo $pagamento['id']; ?>)"
                                                        title="Ver Detalhes">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-credit-card text-muted" style="font-size: 3rem;"></i>
                        <h5 class="mt-3 text-muted">Nenhum pagamento encontrado</h5>
                        <p class="text-muted">Ajuste os filtros ou aguarde novos pagamentos.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Modais para ações -->
    <form method="POST" id="formAcao" style="display: none;">
        <input type="hidden" name="acao" id="inputAcao">
        <input type="hidden" name="pagamento_id" id="inputPagamentoId">
    </form>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function confirmarPagamento(pagamentoId) {
            if (confirm('Confirmar este pagamento manualmente?\n\nEsta ação marcará o pagamento como pago.')) {
                document.getElementById('inputAcao').value = 'confirmar_manual';
                document.getElementById('inputPagamentoId').value = pagamentoId;
                document.getElementById('formAcao').submit();
            }
        }
        
        function cancelarPagamento(pagamentoId) {
            if (confirm('Cancelar este pagamento?\n\nEsta ação não pode ser desfeita.')) {
                document.getElementById('inputAcao').value = 'cancelar';
                document.getElementById('inputPagamentoId').value = pagamentoId;
                document.getElementById('formAcao').submit();
            }
        }
        
        function verDetalhes(pagamentoId) {
            // Implementar modal de detalhes ou redirecionar
            alert('Funcionalidade de detalhes será implementada');
        }
        
        function exportarPagamentos() {
            const params = new URLSearchParams(window.location.search);
            params.set('export', 'csv');
            params.set('tipo', 'pagamentos');
            window.location.href = 'exportar.php?' + params.toString();
        }
    </script>
</body>
</html>
