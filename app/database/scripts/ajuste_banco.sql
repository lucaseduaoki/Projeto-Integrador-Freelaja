-- =====================================================================
-- FreelaJá – ajuste do banco já publicado para ficar igual ao
-- Modelo Entidade-Relacionamento (Figura 12) e ao script.sql atual.
-- Rodar UMA vez no phpMyAdmin, na base do sistema, de cima para baixo.
-- Faça um backup (Exportar) antes.
-- =====================================================================

-- ---------------------------------------------------------------------
-- 1) Conferência: estas consultas devem retornar 0. Se alguma retornar
--    mais que 0, avise antes de rodar as próximas partes.
-- ---------------------------------------------------------------------
SELECT COUNT(*) AS vagas_ocultas          FROM vaga        WHERE visibilidade = 'OCULTA';
SELECT COUNT(*) AS denuncias_antigas      FROM denuncia    WHERE status IN ('APROVADA','REJEITADA');
SELECT COUNT(*) AS acoes_vaga_oculta      FROM denuncia    WHERE acao_moderacao = 'VAGA_OCULTA';
SELECT COUNT(*) AS candidaturas_recusadas FROM candidatura WHERE status NOT IN ('PENDENTE','ACEITO');
-- contas com mais de um papel (a especialização é exclusiva)
SELECT COUNT(*) AS contas_com_dois_papeis FROM usuario     WHERE is_admin + is_trabalhador + is_contratante > 1;

-- ---------------------------------------------------------------------
-- 2) Valores de ENUM que não existem mais
-- ---------------------------------------------------------------------
ALTER TABLE vaga
    MODIFY visibilidade ENUM('VISIVEL','REMOVIDA') NOT NULL DEFAULT 'VISIVEL';

ALTER TABLE denuncia
    MODIFY status ENUM('PENDENTE','ANALISADA') DEFAULT 'PENDENTE',
    MODIFY acao_moderacao ENUM('NENHUMA','BLOQUEIO','VAGA_REMOVIDA') NULL;

-- ---------------------------------------------------------------------
-- 3) Especialização de usuario: trabalhador, contratante e administrador
-- ---------------------------------------------------------------------
CREATE TABLE trabalhador (
    id_usuario INT PRIMARY KEY,
    CONSTRAINT fk_trabalhador_usuario FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario) ON DELETE CASCADE
);

CREATE TABLE contratante (
    id_usuario INT PRIMARY KEY,
    CONSTRAINT fk_contratante_usuario FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario) ON DELETE CASCADE
);

CREATE TABLE administrador (
    id_usuario INT PRIMARY KEY,
    CONSTRAINT fk_administrador_usuario FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario) ON DELETE CASCADE
);

-- copia o papel atual de cada conta para a tabela do seu tipo
INSERT INTO administrador (id_usuario) SELECT id_usuario FROM usuario WHERE is_admin = 1;
INSERT INTO trabalhador   (id_usuario) SELECT id_usuario FROM usuario WHERE is_trabalhador = 1 AND is_admin = 0;
INSERT INTO contratante   (id_usuario) SELECT id_usuario FROM usuario WHERE is_contratante = 1 AND is_admin = 0;

-- as chaves estrangeiras passam a apontar para o subtipo
ALTER TABLE usuario_habilidade DROP FOREIGN KEY fk_usuario_habilidade_usuario;
ALTER TABLE usuario_habilidade ADD CONSTRAINT fk_usuario_habilidade_usuario
    FOREIGN KEY (id_usuario) REFERENCES trabalhador(id_usuario) ON DELETE CASCADE;

ALTER TABLE vaga DROP FOREIGN KEY fk_vaga_contratante;
ALTER TABLE vaga ADD CONSTRAINT fk_vaga_contratante
    FOREIGN KEY (id_contratante) REFERENCES contratante(id_usuario) ON DELETE CASCADE;

ALTER TABLE candidatura DROP FOREIGN KEY fk_candidatura_trabalhador;
ALTER TABLE candidatura ADD CONSTRAINT fk_candidatura_trabalhador
    FOREIGN KEY (id_trabalhador) REFERENCES trabalhador(id_usuario) ON DELETE CASCADE;

ALTER TABLE denuncia DROP FOREIGN KEY fk_denuncia_admin;
ALTER TABLE denuncia ADD CONSTRAINT fk_denuncia_admin
    FOREIGN KEY (id_admin) REFERENCES administrador(id_usuario) ON DELETE SET NULL;

-- ---------------------------------------------------------------------
-- 4) Colunas que saem de usuario
-- ---------------------------------------------------------------------
ALTER TABLE usuario DROP CONSTRAINT chk_usuario_tem_papel;
ALTER TABLE usuario DROP CONSTRAINT chk_usuario_pj_papel_unico;

ALTER TABLE usuario
    DROP COLUMN is_admin,
    DROP COLUMN is_trabalhador,
    DROP COLUMN is_contratante,
    DROP COLUMN razao_social,
    DROP COLUMN nome_fantasia;

-- se o banco publicado ainda tiver esta coluna antiga, rode também:
-- ALTER TABLE usuario DROP COLUMN nome_responsavel;
