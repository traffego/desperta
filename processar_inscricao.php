<?php
require_once 'config.php';
require_once 'EfiPayAPI.php';
require_once 'gerar_qrcode.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

try {
    // Validação dos dados
    $nome = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $cpf = formatCPF($_POST['cpf'] ?? '');
    $telefone = formatTelefone($_POST['telefone'] ?? '');
    $data_nascimento = $_POST['data_nascimento'] ?? '';
    $endereco = trim($_POST['endereco'] ?? '');
    
    // Validações básicas
    if (empty($nome) || empty($email) || empty($cpf) || empty($telefone) || empty($data_nascimento)) {
        throw new Exception('Por favor, preencha todos os campos obrigatórios.');
    }
    
    if (!MODO_TESTE && !validaCPF($cpf)) {
        throw new Exception('CPF inválido.');
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('E-mail inválido.');
    }
    
    if (strlen($telefone) < 10) {
        throw new Exception('Telefone inválido.');
    }
    
    // Verificar se já existe inscrição com o mesmo CPF ou e-mail
    $pdo = getConnection();
    
    $stmt = $pdo->prepare("SELECT id FROM participantes WHERE cpf = ? OR email = ?");
    $stmt->execute([$cpf, $email]);
    if ($stmt->fetch()) {
        throw new Exception('Já existe uma inscrição com este CPF ou e-mail.');
    }
    
    // Inserir participante
    $stmt = $pdo->prepare("
        INSERT INTO participantes (nome, email, cpf, telefone, data_nascimento, endereco) 
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$nome, $email, $cpf, $telefone, $data_nascimento, $endereco]);
    $participante_id = $pdo->lastInsertId();
    
    // Verificar conectividade básica antes de tentar EfiPay
    if (!verificarConectividadeBasica()) {
        throw new Exception('Sem conexão com a internet. Tente novamente em alguns minutos.');
    }
    
    // Gerar TXID e criar cobrança PIX
    $txid = generateTxid();
    $valor = EVENTO_VALOR;
    
    debugLog("Iniciando criação de cobrança PIX", ['txid' => $txid, 'valor' => $valor, 'cpf' => $cpf]);
    
    if (MODO_OFFLINE) {
        // Modo offline: simular PIX sem conectar com API
        debugLog("Modo offline ativo - simulando PIX");
        
        // Simular dados de cobrança
        $cobranca = [
            'txid' => $txid,
            'loc' => ['id' => 'SIMULADO_' . time()]
        ];
        
        // Gerar QR Code REAL mesmo no modo offline
        $qrCode = gerarQRCodeCompleto($txid, $valor, EFI_CHAVE_PIX);
        
        debugLog("PIX simulado criado com QR Code real", ['qrcode_length' => strlen($qrCode['qrcode'])]);
        
    } else {
        try {
            $efiPay = new EfiPayAPI();
            debugLog("EfiPayAPI inicializada com sucesso");
        } catch (Exception $e) {
            debugLog("Erro ao inicializar EfiPayAPI", ['erro' => $e->getMessage()]);
            throw new Exception('Erro de conectividade com o sistema de pagamentos. Tente novamente em alguns minutos ou entre em contato conosco.');
        }
    }
    
    $devedor = [
        'cpf' => $cpf,
        'nome' => $nome
    ];
    
    if (!MODO_OFFLINE) {
        try {
            $cobranca = $efiPay->criarCobranca($txid, $valor, $devedor);
            debugLog("Cobrança PIX criada com sucesso", ['location_id' => $cobranca['loc']['id'] ?? 'N/A']);
        } catch (Exception $e) {
            debugLog("Erro ao criar cobrança PIX", ['erro' => $e->getMessage()]);
            throw new Exception('Erro ao gerar PIX. Tente novamente ou entre em contato conosco.');
        }
        
        // Gerar QR Code
        try {
            $qrCode = $efiPay->gerarQRCode($cobranca['loc']['id']);
            debugLog("QR Code gerado com sucesso");
        } catch (Exception $e) {
            debugLog("Erro ao gerar QR Code", ['erro' => $e->getMessage()]);
            throw new Exception('Erro ao gerar código PIX. Tente novamente ou entre em contato conosco.');
        }
    }
    
    // Calcular data de vencimento (30 minutos)
    $data_vencimento = new DateTime();
    $data_vencimento->add(new DateInterval('PT30M'));
    
    // Inserir pagamento
    $stmt = $pdo->prepare("
        INSERT INTO pagamentos (participante_id, txid, valor, qr_code, qr_code_image, data_vencimento) 
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $participante_id,
        $txid,
        $valor,
        $qrCode['qrcode'],
        $qrCode['imagemQrcode'],
        $data_vencimento->format('Y-m-d H:i:s')
    ]);
    
    // Redirecionar para página de pagamento
    header('Location: pagamento.php?txid=' . urlencode($txid));
    exit;
    
} catch (Exception $e) {
    $erro = urlencode($e->getMessage());
    header('Location: index.php?erro=' . $erro);
    exit;
}
?>
