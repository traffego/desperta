<?php
require_once '../config.php';
session_start();

// Verificar se está logado
if (!isset($_SESSION['admin_logado']) || !$_SESSION['admin_logado']) {
    echo '<div class="alert alert-danger">Não autorizado</div>';
    exit;
}

$participante_id = $_GET['id'] ?? '';

if (empty($participante_id)) {
    echo '<div class="alert alert-danger">ID do participante não fornecido</div>';
    exit;
}

try {
    $pdo = getConnection();
    
    // Buscar dados completos do participante
    $stmt = $pdo->prepare("
        SELECT p.*, pg.status as status_pagamento, pg.valor, pg.data_pagamento, 
               pg.txid, pg.end_to_end_id, pg.data_vencimento, pg.data_criacao
        FROM participantes p 
        LEFT JOIN pagamentos pg ON p.id = pg.participante_id 
        WHERE p.id = ?
    ");
    $stmt->execute([$participante_id]);
    $participante = $stmt->fetch();
    
    if (!$participante) {
        echo '<div class="alert alert-danger">Participante não encontrado</div>';
        exit;
    }
    
} catch (Exception $e) {
    echo '<div class="alert alert-danger">Erro ao carregar dados: ' . htmlspecialchars($e->getMessage()) . '</div>';
    exit;
}
?>

<div class="row">
    <div class="col-12">
        <h5 class="border-bottom pb-2 mb-3">Dados Pessoais</h5>
        <div class="row mb-3">
            <div class="col-sm-4"><strong>Nome:</strong></div>
            <div class="col-sm-8"><?php echo htmlspecialchars($participante['nome']); ?></div>
        </div>
        <div class="row mb-3">
            <div class="col-sm-4"><strong>E-mail:</strong></div>
            <div class="col-sm-8"><?php echo htmlspecialchars($participante['email']); ?></div>
        </div>
        <div class="row mb-3">
            <div class="col-sm-4"><strong>CPF:</strong></div>
            <div class="col-sm-8"><?php echo htmlspecialchars($participante['cpf']); ?></div>
        </div>
        <div class="row mb-3">
            <div class="col-sm-4"><strong>Telefone:</strong></div>
            <div class="col-sm-8"><?php echo htmlspecialchars($participante['telefone']); ?></div>
        </div>
        <div class="row mb-3">
            <div class="col-sm-4"><strong>Data de Nascimento:</strong></div>
            <div class="col-sm-8"><?php echo date('d/m/Y', strtotime($participante['data_nascimento'])); ?></div>
        </div>
        <?php if ($participante['endereco']): ?>
            <div class="row mb-3">
                <div class="col-sm-4"><strong>Endereço:</strong></div>
                <div class="col-sm-8"><?php echo htmlspecialchars($participante['endereco']); ?></div>
            </div>
        <?php endif; ?>
        <div class="row mb-3">
            <div class="col-sm-4"><strong>Data da Inscrição:</strong></div>
            <div class="col-sm-8"><?php echo date('d/m/Y H:i:s', strtotime($participante['data_inscricao'])); ?></div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <h5 class="border-bottom pb-2 mb-3">Informações de Pagamento</h5>
        <div class="row mb-3">
            <div class="col-sm-4"><strong>Status:</strong></div>
            <div class="col-sm-8">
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
            </div>
        </div>
        <?php if ($participante['valor']): ?>
            <div class="row mb-3">
                <div class="col-sm-4"><strong>Valor:</strong></div>
                <div class="col-sm-8">R$ <?php echo number_format($participante['valor'], 2, ',', '.'); ?></div>
            </div>
        <?php endif; ?>
        <?php if ($participante['txid']): ?>
            <div class="row mb-3">
                <div class="col-sm-4"><strong>TXID:</strong></div>
                <div class="col-sm-8"><code><?php echo htmlspecialchars($participante['txid']); ?></code></div>
            </div>
        <?php endif; ?>
        <?php if ($participante['data_pagamento']): ?>
            <div class="row mb-3">
                <div class="col-sm-4"><strong>Data do Pagamento:</strong></div>
                <div class="col-sm-8"><?php echo date('d/m/Y H:i:s', strtotime($participante['data_pagamento'])); ?></div>
            </div>
        <?php endif; ?>
        <?php if ($participante['end_to_end_id']): ?>
            <div class="row mb-3">
                <div class="col-sm-4"><strong>End to End ID:</strong></div>
                <div class="col-sm-8"><code><?php echo htmlspecialchars($participante['end_to_end_id']); ?></code></div>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <h5 class="border-bottom pb-2 mb-3">Status de Presença</h5>
        <div class="row mb-3">
            <div class="col-sm-4"><strong>Situação:</strong></div>
            <div class="col-sm-8">
                <?php if ($participante['presente']): ?>
                    <span class="badge bg-success">
                        <i class="fas fa-check me-1"></i>Presente
                    </span>
                <?php else: ?>
                    <span class="badge bg-secondary">Ausente</span>
                <?php endif; ?>
            </div>
        </div>
        <?php if ($participante['data_checkin']): ?>
            <div class="row mb-3">
                <div class="col-sm-4"><strong>Data do Check-in:</strong></div>
                <div class="col-sm-8"><?php echo date('d/m/Y H:i:s', strtotime($participante['data_checkin'])); ?></div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if (!$participante['presente'] && $participante['status_pagamento'] === 'pago'): ?>
    <div class="row">
        <div class="col-12 text-center">
            <button class="btn btn-success" onclick="marcarPresente(<?php echo $participante['id']; ?>)">
                <i class="fas fa-check me-2"></i>Marcar como Presente
            </button>
        </div>
    </div>
<?php endif; ?>
