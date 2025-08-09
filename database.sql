-- Banco de dados para o evento XV Desperta tu que dormes
CREATE DATABASE IF NOT EXISTS desperta;
USE desperta;

-- Tabela de participantes
CREATE TABLE participantes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    cpf VARCHAR(14) NOT NULL UNIQUE,
    telefone VARCHAR(15) NOT NULL,
    data_nascimento DATE NOT NULL,
    endereco TEXT,
    presente BOOLEAN DEFAULT FALSE,
    data_checkin DATETIME NULL,
    data_inscricao TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabela de pagamentos
CREATE TABLE pagamentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    participante_id INT NOT NULL,
    txid VARCHAR(255) NOT NULL UNIQUE,
    valor DECIMAL(10,2) NOT NULL DEFAULT 5.00,
    status ENUM('pendente', 'pago', 'cancelado', 'expirado') DEFAULT 'pendente',
    qr_code TEXT,
    qr_code_image TEXT,
    end_to_end_id VARCHAR(255) NULL,
    data_vencimento DATETIME NOT NULL,
    data_pagamento DATETIME NULL,
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (participante_id) REFERENCES participantes(id) ON DELETE CASCADE
);

-- Índices para otimização
CREATE INDEX idx_participantes_cpf ON participantes(cpf);
CREATE INDEX idx_participantes_email ON participantes(email);
CREATE INDEX idx_pagamentos_txid ON pagamentos(txid);
CREATE INDEX idx_pagamentos_status ON pagamentos(status);
