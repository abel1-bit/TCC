-- =====================================================
-- OrcaSystem - Script adicional (executar após banco.sql)
-- =====================================================

USE orcasystem;

-- ========================
-- TABELA: viabilidade (RF12)
-- Análise de viabilidade dos orçamentos
-- ========================
CREATE TABLE IF NOT EXISTS viabilidade (
    id INT AUTO_INCREMENT PRIMARY KEY,
    orcamento_id INT NOT NULL UNIQUE,
    custo_estimado DECIMAL(10,2) DEFAULT 0.00,
    margem_lucro DECIMAL(5,2) DEFAULT 0.00,
    prazo_execucao INT DEFAULT 0 COMMENT 'Em dias',
    nivel_risco ENUM('baixo','medio','alto') DEFAULT 'baixo',
    recursos_necessarios TEXT,
    observacoes TEXT,
    recomendacao ENUM('viavel','inviavel','analisar') DEFAULT 'analisar',
    usuario_id INT,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (orcamento_id) REFERENCES orcamentos(id) ON DELETE CASCADE,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- ========================
-- TABELA: notificacoes
-- ========================
CREATE TABLE IF NOT EXISTS notificacoes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    titulo VARCHAR(150),
    mensagem TEXT,
    lida TINYINT(1) DEFAULT 0,
    link VARCHAR(255),
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Associar cliente de demo ao utilizador cliente
UPDATE clientes SET usuario_id = (
    SELECT id FROM usuarios WHERE email='cliente@orcasystem.com' LIMIT 1
) WHERE nome = 'Maria Cliente';

-- Adicionar orçamento de demo para o cliente
INSERT IGNORE INTO orcamentos (numero, cliente_id, usuario_id, titulo, status, validade, subtotal, total)
SELECT 'ORC-2025-004',
       (SELECT id FROM clientes WHERE nome='Maria Cliente' LIMIT 1),
       (SELECT id FROM usuarios WHERE nivel_acesso='admin' LIMIT 1),
       'Consultoria de TI',
       'enviado',
       DATE_ADD(CURDATE(), INTERVAL 30 DAY),
       60000.00,
       60000.00
WHERE NOT EXISTS (SELECT 1 FROM orcamentos WHERE numero='ORC-2025-004');

INSERT IGNORE INTO orcamento_itens (orcamento_id, servico_id, descricao, quantidade, preco_unitario, subtotal)
SELECT
    (SELECT id FROM orcamentos WHERE numero='ORC-2025-004' LIMIT 1),
    (SELECT id FROM servicos WHERE nome='Consultoria' LIMIT 1),
    'Consultoria de Tecnologia de Informação',
    3,
    20000.00,
    60000.00
WHERE EXISTS (SELECT 1 FROM orcamentos WHERE numero='ORC-2025-004');
