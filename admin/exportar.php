<?php
require_once '../config.php';
session_start();

// Verificar se está logado
if (!isset($_SESSION['admin_logado']) || !$_SESSION['admin_logado']) {
    header('Location: login.php');
    exit;
}

$tipo = $_GET['tipo'] ?? 'participantes';
$formato = $_GET['formato'] ?? 'csv';

// Filtros vindos da URL (para manter filtros da listagem)
$filtro_status = $_GET['status'] ?? '';
$filtro_busca = $_GET['busca'] ?? '';
$filtro_presente = $_GET['presente'] ?? '';

try {
    $pdo = getConnection();
    
    if ($tipo === 'participantes') {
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
            SELECT 
                p.nome,
                p.email,
                p.cpf,
                p.telefone,
                DATE_FORMAT(p.data_nascimento, '%d/%m/%Y') as data_nascimento,
                p.endereco,
                CASE WHEN p.presente = 1 THEN 'Sim' ELSE 'Não' END as presente,
                DATE_FORMAT(p.data_checkin, '%d/%m/%Y %H:%i') as data_checkin,
                DATE_FORMAT(p.data_inscricao, '%d/%m/%Y %H:%i') as data_inscricao,
                COALESCE(pg.status, 'pendente') as status_pagamento,
                COALESCE(pg.valor, 0) as valor,
                DATE_FORMAT(pg.data_pagamento, '%d/%m/%Y %H:%i') as data_pagamento,
                pg.txid
            FROM participantes p 
            LEFT JOIN pagamentos pg ON p.id = pg.participante_id 
            $where_clause
            ORDER BY p.data_inscricao DESC
        ";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $dados = $stmt->fetchAll();
        
        $colunas = [
            'nome' => 'Nome',
            'email' => 'E-mail',
            'cpf' => 'CPF',
            'telefone' => 'Telefone',
            'data_nascimento' => 'Data Nascimento',
            'endereco' => 'Endereço',
            'presente' => 'Presente',
            'data_checkin' => 'Data Check-in',
            'data_inscricao' => 'Data Inscrição',
            'status_pagamento' => 'Status Pagamento',
            'valor' => 'Valor',
            'data_pagamento' => 'Data Pagamento',
            'txid' => 'TXID'
        ];
        
        $nome_arquivo = 'participantes_desperta_' . date('Y-m-d_H-i-s');
        
    } elseif ($tipo === 'pagamentos') {
        // Exportar pagamentos
        $where_conditions = [];
        $params = [];
        
        if (!empty($filtro_status)) {
            $where_conditions[] = "pg.status = ?";
            $params[] = $filtro_status;
        }
        
        if (!empty($_GET['data_inicio'])) {
            $where_conditions[] = "DATE(pg.data_criacao) >= ?";
            $params[] = $_GET['data_inicio'];
        }
        
        if (!empty($_GET['data_fim'])) {
            $where_conditions[] = "DATE(pg.data_criacao) <= ?";
            $params[] = $_GET['data_fim'];
        }
        
        $where_clause = '';
        if (!empty($where_conditions)) {
            $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
        }
        
        $sql = "
            SELECT 
                p.nome,
                p.email,
                p.cpf,
                pg.txid,
                pg.valor,
                pg.status,
                DATE_FORMAT(pg.data_criacao, '%d/%m/%Y %H:%i') as data_criacao,
                DATE_FORMAT(pg.data_pagamento, '%d/%m/%Y %H:%i') as data_pagamento,
                DATE_FORMAT(pg.data_vencimento, '%d/%m/%Y %H:%i') as data_vencimento,
                pg.end_to_end_id
            FROM pagamentos pg
            JOIN participantes p ON pg.participante_id = p.id
            $where_clause
            ORDER BY pg.data_criacao DESC
        ";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $dados = $stmt->fetchAll();
        
        $colunas = [
            'nome' => 'Nome',
            'email' => 'E-mail',
            'cpf' => 'CPF',
            'txid' => 'TXID',
            'valor' => 'Valor',
            'status' => 'Status',
            'data_criacao' => 'Data Criação',
            'data_pagamento' => 'Data Pagamento',
            'data_vencimento' => 'Data Vencimento',
            'end_to_end_id' => 'End to End ID'
        ];
        
        $nome_arquivo = 'pagamentos_desperta_' . date('Y-m-d_H-i-s');
        
    } elseif ($tipo === 'relatorio') {
        // Dados para relatório completo
        $dados_relatorio = [];
        
        // Estatísticas gerais
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM participantes");
        $total_participantes = $stmt->fetch()['total'];
        
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM pagamentos WHERE status = 'pago'");
        $pagamentos_confirmados = $stmt->fetch()['total'];
        
        $stmt = $pdo->query("SELECT SUM(valor) as total FROM pagamentos WHERE status = 'pago'");
        $total_arrecadado = $stmt->fetch()['total'] ?? 0;
        
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM participantes WHERE presente = 1");
        $presentes = $stmt->fetch()['total'];
        
        // Montar dados para exportação
        $dados = [
            ['Métrica', 'Valor'],
            ['Total de Participantes', $total_participantes],
            ['Pagamentos Confirmados', $pagamentos_confirmados],
            ['Total Arrecadado', 'R$ ' . number_format($total_arrecadado, 2, ',', '.')],
            ['Participantes Presentes', $presentes],
            ['Taxa de Presença', $total_participantes > 0 ? round(($presentes / $total_participantes) * 100, 1) . '%' : '0%'],
            [''],
            ['Status de Pagamento', 'Quantidade']
        ];
        
        // Status de pagamento
        $stmt = $pdo->query("
            SELECT COALESCE(pg.status, 'pendente') as status, COUNT(*) as total 
            FROM participantes p 
            LEFT JOIN pagamentos pg ON p.id = pg.participante_id 
            GROUP BY pg.status
        ");
        foreach ($stmt->fetchAll() as $status) {
            $dados[] = [ucfirst($status['status']), $status['total']];
        }
        
        $colunas = ['Métrica', 'Valor'];
        $nome_arquivo = 'relatorio_desperta_' . date('Y-m-d_H-i-s');
    }
    
    if ($formato === 'csv') {
        // Exportar CSV
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $nome_arquivo . '.csv"');
        
        $output = fopen('php://output', 'w');
        
        // BOM para UTF-8
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        
        if ($tipo === 'participantes' || $tipo === 'pagamentos') {
            // Cabeçalho
            fputcsv($output, array_values($colunas), ';');
            
            // Dados
            foreach ($dados as $linha) {
                $linha_formatada = [];
                foreach (array_keys($colunas) as $coluna) {
                    $linha_formatada[] = $linha[$coluna] ?? '';
                }
                fputcsv($output, $linha_formatada, ';');
            }
        } else {
            // Relatório
            foreach ($dados as $linha) {
                fputcsv($output, $linha, ';');
            }
        }
        
        fclose($output);
        
    } elseif ($formato === 'excel') {
        // Exportar como HTML que o Excel pode abrir
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $nome_arquivo . '.xls"');
        
        echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel">';
        echo '<head><meta charset="UTF-8"></head>';
        echo '<body>';
        echo '<table border="1">';
        
        if ($tipo === 'participantes' || $tipo === 'pagamentos') {
            // Cabeçalho
            echo '<tr>';
            foreach ($colunas as $coluna) {
                echo '<th>' . htmlspecialchars($coluna) . '</th>';
            }
            echo '</tr>';
            
            // Dados
            foreach ($dados as $linha) {
                echo '<tr>';
                foreach (array_keys($colunas) as $coluna) {
                    echo '<td>' . htmlspecialchars($linha[$coluna] ?? '') . '</td>';
                }
                echo '</tr>';
            }
        } else {
            // Relatório
            foreach ($dados as $linha) {
                echo '<tr>';
                foreach ($linha as $celula) {
                    echo '<td>' . htmlspecialchars($celula) . '</td>';
                }
                echo '</tr>';
            }
        }
        
        echo '</table>';
        echo '</body>';
        echo '</html>';
    }
    
} catch (Exception $e) {
    die('Erro na exportação: ' . $e->getMessage());
}
?>
