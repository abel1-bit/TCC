-- =====================================================
-- OrcaSystem - Script de criação do banco de dados
-- MySQL - Sem PDO, usando mysqli
-- =====================================================

CREATE DATABASE IF NOT EXISTS orcasystem CHARACTER SET utf8 COLLATE utf8_general_ci;
USE orcasystem;

-- ========================
-- TABELA: usuarios
-- ========================
CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    senha VARCHAR(255) NOT NULL,
    nivel_acesso ENUM('admin', 'funcionario', 'cliente') NOT NULL DEFAULT 'cliente',
    telefone VARCHAR(20),
    status ENUM('ativo', 'inativo') DEFAULT 'ativo',
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- ========================
-- TABELA: clientes
-- ========================
CREATE TABLE IF NOT EXISTS clientes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(150),
    telefone VARCHAR(20),
    cpf_cnpj VARCHAR(20),
    endereco TEXT,
    cidade VARCHAR(80),
    estado VARCHAR(2),
    status ENUM('ativo', 'inativo') DEFAULT 'ativo',
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- ========================
-- TABELA: servicos
-- ========================
CREATE TABLE IF NOT EXISTS servicos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(150) NOT NULL,
    descricao TEXT,
    preco_base DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    unidade VARCHAR(30) DEFAULT 'un',
    categoria VARCHAR(80),
    status ENUM('ativo', 'inativo') DEFAULT 'ativo',
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- ========================
-- TABELA: orcamentos
-- ========================
CREATE TABLE IF NOT EXISTS orcamentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    numero VARCHAR(20) NOT NULL UNIQUE,
    cliente_id INT NOT NULL,
    usuario_id INT NOT NULL,
    titulo VARCHAR(200),
    descricao TEXT,
    status ENUM('rascunho', 'enviado', 'aprovado', 'recusado', 'cancelado') DEFAULT 'rascunho',
    validade DATE,
    subtotal DECIMAL(10,2) DEFAULT 0.00,
    desconto DECIMAL(10,2) DEFAULT 0.00,
    total DECIMAL(10,2) DEFAULT 0.00,
    observacoes TEXT,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (cliente_id) REFERENCES clientes(id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- ========================
-- TABELA: orcamento_itens
-- ========================
CREATE TABLE IF NOT EXISTS orcamento_itens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    orcamento_id INT NOT NULL,
    servico_id INT,
    descricao VARCHAR(200) NOT NULL,
    quantidade DECIMAL(10,2) DEFAULT 1,
    preco_unitario DECIMAL(10,2) DEFAULT 0.00,
    subtotal DECIMAL(10,2) DEFAULT 0.00,
    FOREIGN KEY (orcamento_id) REFERENCES orcamentos(id) ON DELETE CASCADE,
    FOREIGN KEY (servico_id) REFERENCES servicos(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- ========================
-- TABELA: historico
-- ========================
CREATE TABLE IF NOT EXISTS historico (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tabela VARCHAR(50),
    registro_id INT,
    usuario_id INT,
    acao VARCHAR(50),
    descricao TEXT,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- ========================
-- TABELA: recuperacao_senha
-- ========================
CREATE TABLE IF NOT EXISTS recuperacao_senha (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    token VARCHAR(100) NOT NULL UNIQUE,
    expira_em DATETIME NOT NULL,
    usado TINYINT(1) DEFAULT 0,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- ========================
-- DADOS INICIAIS
-- ========================

-- Usuário admin padrão (senha: admin123)
INSERT INTO usuarios (nome, email, senha, nivel_acesso) VALUES
('Administrador', 'admin@orcasystem.com', MD5('admin123'), 'admin'),
('João Funcionário', 'funcionario@orcasystem.com', MD5('func123'), 'funcionario'),
('Maria Cliente', 'cliente@orcasystem.com', MD5('cli123'), 'cliente');

-- Clientes de exemplo
INSERT INTO clientes (nome, email, telefone, cpf_cnpj, cidade, estado) VALUES
('Empresa ABC Lda', 'contato@abc.com', '923000001', '5417267890001-83', 'Luanda', 'LU'),
('Carlos Fernandes', 'carlos@email.com', '912345678', '123.456.789-00', 'Luanda', 'LU'),
('Tech Solutions', 'tech@solutions.com', '934567890', '12.345.678/0001-90', 'Benguela', 'BE');

-- Serviços de exemplo
INSERT INTO servicos (nome, descricao, preco_base, unidade, categoria) VALUES
('Desenvolvimento Web', 'Criação de site ou sistema web', 150000.00, 'projeto', 'Tecnologia'),
('Suporte Técnico', 'Suporte técnico por hora', 5000.00, 'hora', 'Suporte'),
('Consultoria', 'Consultoria especializada', 20000.00, 'hora', 'Consultoria'),
('Instalação de Rede', 'Instalação e configuração de rede', 80000.00, 'projeto', 'Infraestrutura'),
('Manutenção Mensal', 'Contrato de manutenção mensal', 35000.00, 'mês', 'Suporte');

-- Orçamentos de exemplo
INSERT INTO orcamentos (numero, cliente_id, usuario_id, titulo, status, validade, subtotal, total) VALUES
('ORC-2025-001', 1, 2, 'Desenvolvimento do Site Institucional', 'aprovado', '2025-08-01', 150000.00, 150000.00),
('ORC-2025-002', 2, 2, 'Suporte Técnico Mensal', 'enviado', '2025-07-15', 35000.00, 35000.00),
('ORC-2025-003', 3, 2, 'Instalação de Rede Corporativa', 'rascunho', '2025-07-30', 80000.00, 80000.00);

-- Itens dos orçamentos
INSERT INTO orcamento_itens (orcamento_id, servico_id, descricao, quantidade, preco_unitario, subtotal) VALUES
(1, 1, 'Desenvolvimento Web Institucional', 1, 150000.00, 150000.00),
(2, 5, 'Manutenção Mensal - Julho', 1, 35000.00, 35000.00),
(3, 4, 'Instalação de Rede Corporativa', 1, 80000.00, 80000.00);
