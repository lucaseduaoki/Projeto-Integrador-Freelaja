-- ============================================================================
-- FREELAJA: Database Schema v1.0 (Alinhado à Especificação)
-- ============================================================================
-- Estrutura completa do banco de dados com todas as alterações:
-- - Tabela "interesse" renomeada para "candidatura"
-- - Remoção de "type_servico" (sistema é só temporário)
-- - Remoção de tabela "advertencia"
-- - Adição de campos: bairro, excluida_em
-- - Especialização de usuario: tabelas trabalhador, contratante e administrador
-- - Atualização de acao_moderacao enum
-- - Rastreabilidade: id_admin, analisada_em em denuncia
-- ============================================================================

-- ============================================================================
-- ESTRUTURA
-- ============================================================================

CREATE TABLE usuario (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,

    nome VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    senha VARCHAR(255) NOT NULL,

    telefone VARCHAR(20),
    bairro VARCHAR(100),

    foto_perfil VARCHAR(255),
    descricao TEXT,

    documento VARCHAR(20),

    -- PF usa CPF e PJ usa CNPJ no campo documento
    tipo_pessoa ENUM('PF','PJ') NOT NULL DEFAULT 'PF',

    ativo BOOLEAN DEFAULT TRUE,

    data_cadastro DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================================
-- ESPECIALIZAÇÃO DE USUARIO (total e exclusiva)
-- Cada conta é de um único tipo, definido no cadastro (RN 01):
--   pessoa física (CPF) -> trabalhador, empresa (CNPJ) -> contratante,
--   administrador -> inserido direto no banco, nunca pelo cadastro público.
-- A chave primária de cada subtipo é a própria chave do usuário.
-- ============================================================================

CREATE TABLE trabalhador (
    id_usuario INT PRIMARY KEY,
    CONSTRAINT fk_trabalhador_usuario
        FOREIGN KEY (id_usuario)
        REFERENCES usuario(id_usuario)
        ON DELETE CASCADE
);

CREATE TABLE contratante (
    id_usuario INT PRIMARY KEY,
    CONSTRAINT fk_contratante_usuario
        FOREIGN KEY (id_usuario)
        REFERENCES usuario(id_usuario)
        ON DELETE CASCADE
);

CREATE TABLE administrador (
    id_usuario INT PRIMARY KEY,
    CONSTRAINT fk_administrador_usuario
        FOREIGN KEY (id_usuario)
        REFERENCES usuario(id_usuario)
        ON DELETE CASCADE
);

CREATE TABLE categoria (
    id_categoria INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE habilidade (
    id_habilidade INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE usuario_habilidade (

    id_usuario INT NOT NULL,
    id_habilidade INT NOT NULL,

    PRIMARY KEY (id_usuario, id_habilidade),

    -- habilidades pertencem ao trabalhador (RN 03)
    CONSTRAINT fk_usuario_habilidade_usuario
        FOREIGN KEY (id_usuario)
        REFERENCES trabalhador(id_usuario)
        ON DELETE CASCADE,

    CONSTRAINT fk_usuario_habilidade_habilidade
        FOREIGN KEY (id_habilidade)
        REFERENCES habilidade(id_habilidade)
        ON DELETE CASCADE
);

CREATE TABLE vaga (

    id_vaga INT AUTO_INCREMENT PRIMARY KEY,

    id_contratante INT NOT NULL,
    id_categoria INT NOT NULL,

    titulo VARCHAR(150) NOT NULL,
    descricao TEXT NOT NULL,

    bairro VARCHAR(100),
    localizacao VARCHAR(150),

    remuneracao DECIMAL(10,2),

    data_publicacao DATETIME DEFAULT CURRENT_TIMESTAMP,

    data_limite DATE,

    -- dia em que o serviço acontece (data_limite é só o prazo opcional de candidatura)
    data_servico DATE NULL,

    horario TIME NULL,

    -- Sistema só trata trabalho temporário, duração é obrigatória
    duracao VARCHAR(50) NULL,

    observacoes TEXT NULL,

    trabalhadores_limite INT NOT NULL DEFAULT 1,

    status ENUM(
        'ATIVA',
        'ENCERRADA'
    ) DEFAULT 'ATIVA',

    -- Espelha usuario.ativo do contratante (mantido pelos triggers abaixo).
    -- Vaga cujo dono está desativado não deve aparecer nem receber candidaturas.
    is_user_active BOOLEAN NOT NULL DEFAULT TRUE,

    -- moderação (RN 13): REMOVIDA some da listagem e trava o dono (exclusão lógica)
    visibilidade ENUM('VISIVEL','REMOVIDA') NOT NULL DEFAULT 'VISIVEL',

    -- exclusão lógica (RN 17)
    excluida_em DATETIME NULL,

    -- só contratantes publicam vagas (RN 04)
    CONSTRAINT fk_vaga_contratante
        FOREIGN KEY (id_contratante)
        REFERENCES contratante(id_usuario)
        ON DELETE CASCADE,

    CONSTRAINT fk_vaga_categoria
        FOREIGN KEY (id_categoria)
        REFERENCES categoria(id_categoria)
);

-- Tabela renomeada de "interesse" para "candidatura" (RN 15)
CREATE TABLE candidatura (

    id_candidatura INT AUTO_INCREMENT PRIMARY KEY,

    id_vaga INT NOT NULL,
    id_trabalhador INT NOT NULL,

    status ENUM(
        'PENDENTE',
        'ACEITO'
    ) DEFAULT 'PENDENTE',

    data_candidatura DATETIME DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_candidatura_vaga
        FOREIGN KEY (id_vaga)
        REFERENCES vaga(id_vaga)
        ON DELETE CASCADE,

    -- só trabalhadores se candidatam (RN 02)
    CONSTRAINT fk_candidatura_trabalhador
        FOREIGN KEY (id_trabalhador)
        REFERENCES trabalhador(id_usuario)
        ON DELETE CASCADE,

    CONSTRAINT uk_candidatura
        UNIQUE(id_vaga, id_trabalhador)
);

CREATE TABLE denuncia (

    id_denuncia INT AUTO_INCREMENT PRIMARY KEY,

    id_denunciante INT NOT NULL,

    id_usuario_denunciado INT NULL,
    id_vaga_denunciada INT NULL,

    motivo VARCHAR(255) NOT NULL,
    descricao TEXT,

    status ENUM(
        'PENDENTE',
        'ANALISADA'
    ) DEFAULT 'PENDENTE',

    -- decisão da moderação (RN 13): NENHUMA, BLOQUEIO, VAGA_REMOVIDA
    acao_moderacao ENUM('NENHUMA','BLOQUEIO','VAGA_REMOVIDA') NULL,

    data_denuncia DATETIME DEFAULT CURRENT_TIMESTAMP,

    -- Rastreabilidade: qual admin analisou e quando (RN 13)
    id_admin INT NULL,
    analisada_em DATETIME NULL,

    CONSTRAINT fk_denuncia_denunciante
        FOREIGN KEY (id_denunciante)
        REFERENCES usuario(id_usuario)
        ON DELETE CASCADE,

    CONSTRAINT fk_denuncia_usuario
        FOREIGN KEY (id_usuario_denunciado)
        REFERENCES usuario(id_usuario)
        ON DELETE SET NULL,

    CONSTRAINT fk_denuncia_vaga
        FOREIGN KEY (id_vaga_denunciada)
        REFERENCES vaga(id_vaga)
        ON DELETE SET NULL,

    -- só administradores moderam (RN 13)
    CONSTRAINT fk_denuncia_admin
        FOREIGN KEY (id_admin)
        REFERENCES administrador(id_usuario)
        ON DELETE SET NULL
);

-- ============================================================================
-- ÍNDICES
-- ============================================================================

CREATE INDEX idx_vaga_status
ON vaga(status);

CREATE INDEX idx_vaga_contratante
ON vaga(id_contratante);

CREATE INDEX idx_vaga_data_servico
ON vaga(data_servico);

CREATE INDEX idx_candidatura_vaga
ON candidatura(id_vaga);

CREATE INDEX idx_candidatura_trabalhador
ON candidatura(id_trabalhador);

-- ============================================================================
-- TRIGGERS: vaga.is_user_active acompanha usuario.ativo
-- (uma instrução por trigger, pois o DatabaseInitializer separa por ponto e vírgula)
-- ============================================================================

CREATE TRIGGER trg_usuario_ativo_atualiza_vagas
AFTER UPDATE ON usuario
FOR EACH ROW
UPDATE vaga
SET is_user_active = COALESCE(NEW.ativo, 1)
WHERE id_contratante = NEW.id_usuario
  AND NOT (COALESCE(NEW.ativo, 1) <=> COALESCE(OLD.ativo, 1));

CREATE TRIGGER trg_vaga_define_is_user_active
BEFORE INSERT ON vaga
FOR EACH ROW
SET NEW.is_user_active = COALESCE(
    (SELECT ativo FROM usuario WHERE id_usuario = NEW.id_contratante),
    1
);

-- ============================================================================
-- DADOS DE APOIO
-- ============================================================================

INSERT INTO categoria (nome) VALUES
('Faxina'),
('Garçom'),
('Construção Civil'),
('Jardinagem'),
('Entregas'),
('Tecnologia'),
('Eventos'),
('Atendimento'),
('Manutenção'),
('Outros');

INSERT INTO habilidade (nome) VALUES
('Limpeza'),
('Atendimento ao Cliente'),
('Informática'),
('Pintura'),
('Jardinagem'),
('Entrega'),
('Digitação'),
('Manutenção'),
('Organização'),
('Comunicação');

-- ============================================================================
-- USUÁRIOS
-- senha para todos os usuários abaixo: "senha123"
-- hash gerado com password_hash('senha123', PASSWORD_BCRYPT)
-- ============================================================================

INSERT INTO usuario (
    nome, email, senha, telefone, bairro, tipo_pessoa, ativo
)
VALUES
-- Admin
(
    'Administrador',
    'admin@freelaja.com',
    '$2y$10$IhxuWLqg3ge6jjc5qukdcu/f5TVA6TzUGlurGbqPS1zBgCD/.2qH6',
    '(45)99999-0001',
    'Centro',
    'PJ', 1
),
-- Trabalhadores (id 2 a 6)
(
    'João Trabalhador',
    'trabalhador@freelaja.com',
    '$2y$10$IhxuWLqg3ge6jjc5qukdcu/f5TVA6TzUGlurGbqPS1zBgCD/.2qH6',
    '(45)99999-0002',
    'Centro',
    'PF', 1
),
(
    'Maria Souza',
    'maria.souza@freelaja.com',
    '$2y$10$IhxuWLqg3ge6jjc5qukdcu/f5TVA6TzUGlurGbqPS1zBgCD/.2qH6',
    '(45)99999-0004',
    'Centro',
    'PF', 1
),
(
    'Carlos Mendes',
    'carlos.mendes@freelaja.com',
    '$2y$10$IhxuWLqg3ge6jjc5qukdcu/f5TVA6TzUGlurGbqPS1zBgCD/.2qH6',
    '(45)99999-0005',
    'Vila A',
    'PF', 1
),
(
    'Fernanda Lima',
    'fernanda.lima@freelaja.com',
    '$2y$10$IhxuWLqg3ge6jjc5qukdcu/f5TVA6TzUGlurGbqPS1zBgCD/.2qH6',
    '(45)99999-0006',
    'Vila Yolanda',
    'PF', 1
),
(
    'Ricardo Alves',
    'ricardo.alves@freelaja.com',
    '$2y$10$IhxuWLqg3ge6jjc5qukdcu/f5TVA6TzUGlurGbqPS1zBgCD/.2qH6',
    '(45)99999-0007',
    'Centro',
    'PF', 1
),
-- Contratantes (id 7 a 9)
(
    'Empresa Exemplo',
    'contratante@freelaja.com',
    '$2y$10$IhxuWLqg3ge6jjc5qukdcu/f5TVA6TzUGlurGbqPS1zBgCD/.2qH6',
    '(45)99999-0003',
    'Centro',
    'PJ', 1
),
(
    'Restaurante Sabor Real',
    'contato@saborreal.com',
    '$2y$10$IhxuWLqg3ge6jjc5qukdcu/f5TVA6TzUGlurGbqPS1zBgCD/.2qH6',
    '(45)99999-0008',
    'Centro',
    'PJ', 1
),
(
    'Condomínio Jardim das Flores',
    'sindico@jardimdasflores.com',
    '$2y$10$IhxuWLqg3ge6jjc5qukdcu/f5TVA6TzUGlurGbqPS1zBgCD/.2qH6',
    '(45)99999-0009',
    'Vila Yolanda',
    'PJ', 1
);

-- tipo de cada conta (especialização)
INSERT INTO administrador (id_usuario) VALUES (1);
INSERT INTO trabalhador (id_usuario) VALUES (2), (3), (4), (5), (6);
INSERT INTO contratante (id_usuario) VALUES (7), (8), (9);

-- ============================================================================
-- HABILIDADES DOS TRABALHADORES
-- ============================================================================

INSERT INTO usuario_habilidade (id_usuario, id_habilidade) VALUES
(2, 1), (2, 2), (2, 5),   -- João: Limpeza, Atendimento, Jardinagem
(3, 1), (3, 9),           -- Maria: Limpeza, Organização
(4, 4), (4, 8),           -- Carlos: Pintura, Manutenção
(5, 2), (5, 10),          -- Fernanda: Atendimento, Comunicação
(6, 6), (6, 3);           -- Ricardo: Entrega, Informática

-- ============================================================================
-- VAGAS
-- ============================================================================

INSERT INTO vaga (
    id_contratante, id_categoria, titulo, descricao,
    bairro, localizacao, remuneracao, data_limite,
    data_servico, horario, duracao, trabalhadores_limite, status
)
VALUES
-- Vaga 1: precisade 2 garçons, ainda ATIVA com 1 aceito e 1 pendente
(
    8, 2,
    'Garçom para Evento',
    'Necessário atuar em evento no sábado à noite.',
    'Centro', 'Rua Central, 123',
    250.00,
    DATE_ADD(CURDATE(), INTERVAL 15 DAY),
    DATE_ADD(CURDATE(), INTERVAL 20 DAY),
    '18:00',
    '5 horas',
    2, 'ATIVA'
),
-- Vaga 2: precisava de 1 faxineira, já ENCERRADA (aceito atingiu o limite)
(
    9, 1,
    'Faxina Pós-Obra',
    'Limpeza pesada em apartamento recém reformado.',
    'Vila', 'Avenida Flores, 456',
    180.00,
    DATE_ADD(CURDATE(), INTERVAL 5 DAY),
    DATE_ADD(CURDATE(), INTERVAL 8 DAY),
    '09:00',
    '3 horas',
    1, 'ENCERRADA'
),
-- Vaga 3: precisa de 3 pintores, ATIVA, só interesses pendentes ainda
(
    7, 3,
    'Pintura de Muro Comercial',
    'Pintura externa de muro de aproximadamente 40 metros.',
    'Centro', 'Rua Comercial, 789',
    600.00,
    DATE_ADD(CURDATE(), INTERVAL 10 DAY),
    DATE_ADD(CURDATE(), INTERVAL 14 DAY),
    '08:00',
    '8 horas',
    3, 'ATIVA'
),
-- Vaga 4: vaga de entrega, ATIVA, sem nenhum interesse ainda
(
    7, 5,
    'Entregador para Fim de Semana',
    'Entregas de pequeno porte na região central.',
    'Centro', 'Região Central',
    150.00,
    DATE_ADD(CURDATE(), INTERVAL 20 DAY),
    DATE_ADD(CURDATE(), INTERVAL 25 DAY),
    '08:00',
    '6 horas',
    1, 'ATIVA'
),
-- Vaga 5: sem prazo definido (data_limite NULL), ATIVA
(
    8, 8,
    'Atendente de Balcão',
    'Cobertura de folga de atendente por alguns dias.',
    'Centro', 'Centro da Cidade',
    200.00,
    NULL,
    DATE_ADD(CURDATE(), INTERVAL 3 DAY),
    '10:00',
    '4 horas',
    1, 'ATIVA'
);

-- ============================================================================
-- CANDIDATURAS (Tabela renomeada de "interesse")
-- ============================================================================

INSERT INTO candidatura (id_vaga, id_trabalhador, status) VALUES
-- Vaga 1 (limite 2): 1 aceito + 1 pendente -> continua ATIVA até aceitar mais 1
(1, 2, 'ACEITO'),
(1, 5, 'PENDENTE'),
-- Vaga 2 (limite 1): 1 aceito -> bateu o limite, por isso já está ENCERRADA
(2, 3, 'ACEITO'),
-- Vaga 3 (limite 3): só pendentes ainda, nenhum aceito
(3, 4, 'PENDENTE'),
(3, 6, 'PENDENTE'),
-- Vaga 5 (limite 1): 1 pendente, aguardando aceite do contratante
(5, 2, 'PENDENTE');

-- ============================================================================
-- DENÚNCIAS
-- ============================================================================

INSERT INTO denuncia (
    id_denunciante, id_vaga_denunciada, motivo, descricao, status
)
VALUES
(
    2, 1,
    'Conteúdo impróprio',
    'A descrição da vaga contém informações inconsistentes.',
    'PENDENTE'
),
(
    4, 3,
    'Vaga suspeita',
    'Remuneração parece incompatível com o serviço descrito.',
    'ANALISADA'
);

-- ============================================================================
-- FIM DO SCRIPT
-- ============================================================================
