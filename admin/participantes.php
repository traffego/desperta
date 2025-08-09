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
$filtro_busca = $_GET['busca'] ?? '';
$filtro_presente = $_GET['presente'] ?? '';

try {
    $pdo = getConnection();
    
    // Construir query com filtros
    $where_conditions = [];
    $params = [];
    
    if (!empty($filtro_status)) {
        $where_conditions[] = "pg.status = ?";
        $params[] = $filtro_status;
    }
    
    if (!empty($filtro_busca)) {
        $where_conditions[] = "(p.nome LIKE ? OR p.email LIKE ? OR p.cpf LIKE ?)";
        $busca_param = '%' . $filtro_busca . '%';
        $params[] = $busca_param;
        $params[] = $busca_param;
        $params[] = $busca_param;
    }
    
    if ($filtro_presente !== '') {
        $where_conditions[] = "p.presente = ?";
        $params[] = $filtro_presente;
    }
    
    $where_clause = '';
    if (!empty($where_conditions)) {
        $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
    }
    
    $sql = "
        SELECT p.*, pg.status as status_pagamento, pg.valor, pg.data_pagamento, pg.txid
        FROM participantes p 
        LEFT JOIN pagamentos pg ON p.id = pg.participante_id 
        $where_clause
        ORDER BY p.data_inscricao DESC
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $participantes = $stmt->fetchAll();
    
} catch (Exception $e) {
    die('Erro: ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Participantes - XV Desperta tu que dormes</title>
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
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-arrow-left me-2"></i>
                Participantes
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="dashboard.php">Dashboard</a>
                <a class="nav-link" href="logout.php">
                    <i class="fas fa-sign-out-alt me-1"></i>Sair
                </a>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        <!-- Filtros -->
        <div class="card filter-card mb-4">
            <div class="card-body">
                <h5 class="card-title mb-3">
                    <i class="fas fa-filter me-2"></i>Filtros
                </h5>
                <form method="GET" class="row g-3">
                    <div class="col-md-3">
                        <label for="busca" class="form-label">Buscar</label>
                        <input type="text" class="form-control" id="busca" name="busca" 
                               placeholder="Nome, e-mail ou CPF" value="<?php echo htmlspecialchars($filtro_busca); ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="status" class="form-label">Status Pagamento</label>
                        <select class="form-select" id="status" name="status">
                            <option value="">Todos</option>
                            <option value="pago" <?php echo $filtro_status === 'pago' ? 'selected' : ''; ?>>Pago</option>
                            <option value="pendente" <?php echo $filtro_status === 'pendente' ? 'selected' : ''; ?>>Pendente</option>
                            <option value="expirado" <?php echo $filtro_status === 'expirado' ? 'selected' : ''; ?>>Expirado</option>
                            <option value="cancelado" <?php echo $filtro_status === 'cancelado' ? 'selected' : ''; ?>>Cancelado</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="presente" class="form-label">Presença</label>
                        <select class="form-select" id="presente" name="presente">
                            <option value="">Todos</option>
                            <option value="1" <?php echo $filtro_presente === '1' ? 'selected' : ''; ?>>Presente</option>
                            <option value="0" <?php echo $filtro_presente === '0' ? 'selected' : ''; ?>>Ausente</option>
                        </select>
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <button type="submit" class="btn btn-light me-2">
                            <i class="fas fa-search me-1"></i>Filtrar
                        </button>
                        <a href="participantes.php" class="btn btn-outline-light">
                            <i class="fas fa-times me-1"></i>Limpar
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Lista de Participantes -->
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    <i class="fas fa-users me-2"></i>
                    Lista de Participantes (<?php echo count($participantes); ?>)
                </h5>
                <div>
                    <button class="btn btn-success btn-sm" onclick="exportarCSV()">
                        <i class="fas fa-download me-1"></i>Exportar CSV
                    </button>
                </div>
            </div>
            <div class="card-body">
                <?php if (!empty($participantes)): ?>
                    <div class="table-responsive">
                        <table class="table table-hover" id="tabelaParticipantes">
                            <thead class="table-light">
                                <tr>
                                    <th>Nome</th>
                                    <th>E-mail</th>
                                    <th>CPF</th>
                                    <th>Telefone</th>
                                    <th>Status Pagamento</th>
                                    <th>Presença</th>
                                    <th>Data Inscrição</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($participantes as $participante): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($participante['nome']); ?></td>
                                        <td><?php echo htmlspecialchars($participante['email']); ?></td>
                                        <td><?php echo htmlspecialchars($participante['cpf']); ?></td>
                                        <td><?php echo htmlspecialchars($participante['telefone']); ?></td>
                                        <td>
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
                                            <span class="badge bg-<?php echo $badge_class; ?>">
                                                <?php echo ucfirst($status); ?>
                                            </span>
                                            <?php if ($participante['data_pagamento']): ?>
                                                <br><small class="text-muted">
                                                    <?php echo date('d/m/Y H:i', strtotime($participante['data_pagamento'])); ?>
                                                </small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($participante['presente']): ?>
                                                <span class="badge bg-success">
                                                    <i class="fas fa-check me-1"></i>Presente
                                                </span>
                                                <?php if ($participante['data_checkin']): ?>
                                                    <br><small class="text-muted">
                                                        <?php echo date('d/m/Y H:i', strtotime($participante['data_checkin'])); ?>
                                                    </small>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Ausente</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php echo date('d/m/Y H:i', strtotime($participante['data_inscricao'])); ?>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <button class="btn btn-outline-primary" 
                                                        onclick="verDetalhes(<?php echo $participante['id']; ?>)">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <a href="editar_participante.php?id=<?php echo $participante['id']; ?>" 
                                                   class="btn btn-outline-warning">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <?php if (!$participante['presente']): ?>
                                                    <button class="btn btn-outline-success" 
                                                            onclick="marcarPresente(<?php echo $participante['id']; ?>)">
                                                        <i class="fas fa-check"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-users text-muted" style="font-size: 3rem;"></i>
                        <h5 class="mt-3 text-muted">Nenhum participante encontrado</h5>
                        <p class="text-muted">Tente ajustar os filtros ou aguarde novas inscrições.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Modal de Detalhes -->
    <div class="modal fade" id="modalDetalhes" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Detalhes do Participante</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="conteudoDetalhes">
                    <div class="text-center">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Carregando...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function verDetalhes(participanteId) {
            const modal = new bootstrap.Modal(document.getElementById('modalDetalhes'));
            modal.show();
            
            fetch(`detalhes_participante.php?id=${participanteId}`)
                .then(response => response.text())
                .then(html => {
                    document.getElementById('conteudoDetalhes').innerHTML = html;
                })
                .catch(error => {
                    document.getElementById('conteudoDetalhes').innerHTML = 
                        '<div class="alert alert-danger">Erro ao carregar detalhes</div>';
                });
        }
        
        function marcarPresente(participanteId) {
            if (confirm('Confirmar presença deste participante?')) {
                fetch('marcar_presente.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `id=${participanteId}`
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
        
        function exportarCSV() {
            const params = new URLSearchParams(window.location.search);
            params.set('export', 'csv');
            window.location.href = 'exportar.php?' + params.toString();
        }
    </script>
</body>
</html>
