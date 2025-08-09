<?php
require_once 'config.php';

header('Content-Type: application/json');

$txid = $_GET['txid'] ?? '';

if (empty($txid)) {
    echo json_encode(['error' => 'TXID não fornecido']);
    exit;
}

try {
    $pdo = getConnection();
    
    // Buscar status atual do pagamento
    $stmt = $pdo->prepare("SELECT status FROM pagamentos WHERE txid = ?");
    $stmt->execute([$txid]);
    $pagamento = $stmt->fetch();
    
    if (!$pagamento) {
        echo json_encode(['error' => 'Pagamento não encontrado']);
        exit;
    }
    
    echo json_encode(['status' => $pagamento['status']]);
    
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>
