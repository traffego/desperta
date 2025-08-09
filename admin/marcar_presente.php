<?php
require_once '../config.php';
session_start();

header('Content-Type: application/json');

// Verificar se está logado
if (!isset($_SESSION['admin_logado']) || !$_SESSION['admin_logado']) {
    echo json_encode(['success' => false, 'error' => 'Não autorizado']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Método não permitido']);
    exit;
}

$participante_id = $_POST['id'] ?? '';

if (empty($participante_id)) {
    echo json_encode(['success' => false, 'error' => 'ID do participante não fornecido']);
    exit;
}

try {
    $pdo = getConnection();
    
    // Verificar se o participante existe e tem pagamento confirmado
    $stmt = $pdo->prepare("
        SELECT p.nome, pg.status 
        FROM participantes p 
        LEFT JOIN pagamentos pg ON p.id = pg.participante_id 
        WHERE p.id = ?
    ");
    $stmt->execute([$participante_id]);
    $participante = $stmt->fetch();
    
    if (!$participante) {
        echo json_encode(['success' => false, 'error' => 'Participante não encontrado']);
        exit;
    }
    
    if ($participante['status'] !== 'pago') {
        echo json_encode(['success' => false, 'error' => 'Pagamento não confirmado']);
        exit;
    }
    
    // Marcar como presente
    $stmt = $pdo->prepare("
        UPDATE participantes 
        SET presente = 1, data_checkin = NOW() 
        WHERE id = ?
    ");
    $resultado = $stmt->execute([$participante_id]);
    
    if ($resultado) {
        echo json_encode(['success' => true, 'message' => 'Presença confirmada com sucesso']);
    } else {
        echo json_encode(['success' => false, 'error' => 'Erro ao confirmar presença']);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
