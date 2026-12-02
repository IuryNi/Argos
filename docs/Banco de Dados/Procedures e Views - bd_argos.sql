-- =====================================================================
--  ARGOS - Procedures, Views e Trigger
--  Rode DEPOIS do "DUMP - bd_argos.sql".
--  Os parâmetros começam com p_ para não confundir com o nome das colunas.
-- =====================================================================
-- Lê o arquivo como UTF-8, qualquer que seja o cliente (evita acentos quebrados como "AnÃ¡lise").
SET NAMES utf8mb4;
USE bd_argos;

-- =====================================================================
--  VIEWS
-- =====================================================================

-- ---------------------------------------------------------------------
-- View com todos os dados de um relato (usada pelas procedures abaixo).
-- LEFT JOIN na imagem e na interação porque elas podem ser NULL.
-- ---------------------------------------------------------------------
DROP VIEW IF EXISTS vw_relatos;
CREATE VIEW vw_relatos AS
SELECT r.id_relato,
       r.DATA            AS data,
       r.descricao,
       ri.STATUS         AS status,
       ri.urgencia,
       img.caminho       AS caminho_imagem,
       e.descritivo      AS equipamento,
       e.identificacao,
       c.id_categoria,
       c.descritivo      AS categoria,
       l.id_laboratorio,
       l.descritivo      AS laboratorio,
       u.id_user,
       u.nome            AS nome_relator,
       cu.descritivo     AS curso_relator
FROM tb_relatos r
INNER JOIN tb_equipamentos e        ON r.fk_id_equipamento = e.id_equipamento
INNER JOIN tb_laboratorios l        ON e.fk_id_laboratorio = l.id_laboratorio
INNER JOIN tb_categorias c          ON r.fk_id_categoria = c.id_categoria
INNER JOIN tb_users u               ON r.fk_id_user = u.id_user
INNER JOIN tb_cursos cu             ON u.fk_id_curso = cu.id_curso
LEFT JOIN tb_relatos_interacoes ri  ON r.fk_id_relato_interacao = ri.id_relato_interacao
LEFT JOIN tb_imagens img            ON r.fk_id_imagem = img.id_imagem;

-- ---------------------------------------------------------------------
-- Administrador: listas simples (id e descritivo)
-- ---------------------------------------------------------------------
DROP VIEW IF EXISTS vw_laboratorios;
CREATE VIEW vw_laboratorios AS
SELECT id_laboratorio, descritivo FROM tb_laboratorios;

DROP VIEW IF EXISTS vw_categorias;
CREATE VIEW vw_categorias AS
SELECT id_categoria, descritivo FROM tb_categorias;

DROP VIEW IF EXISTS vw_niveis_users;
CREATE VIEW vw_niveis_users AS
SELECT id_nivel_user, descritivo FROM tb_nivel_users;

DROP VIEW IF EXISTS vw_cursos;
CREATE VIEW vw_cursos AS
SELECT id_curso, descritivo FROM tb_cursos;


-- =====================================================================
--  PROCEDURES
-- =====================================================================
DELIMITER //

-- ---------------------------------------------------------------------
-- Relatos de UM usuário relator.
-- Filtros (NULL = todos): status e data (dia).
-- Ordem: 'ASC' (mais antigo primeiro) ou 'DESC' (mais recente primeiro).
-- ---------------------------------------------------------------------
DROP PROCEDURE IF EXISTS proc_relatos_relator //
CREATE PROCEDURE proc_relatos_relator (
    IN p_id_user INT,
    IN p_status  VARCHAR(20),
    IN p_data    DATE,
    IN p_ordem   VARCHAR(4)
)
BEGIN
    IF p_id_user IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Informe o id do usuário.';
    END IF;

    IF p_ordem IS NULL THEN
        SET p_ordem = 'DESC';
    END IF;

    IF p_ordem <> 'ASC' AND p_ordem <> 'DESC' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ordem inválida. Use ASC ou DESC.';
    END IF;

    IF p_ordem = 'ASC' THEN
        SELECT id_relato, data, descricao, status, caminho_imagem,
               equipamento, identificacao, categoria, laboratorio
        FROM vw_relatos
        WHERE id_user = p_id_user
          AND (p_status IS NULL OR status = p_status)
          AND (p_data IS NULL OR DATE(data) = p_data)
        ORDER BY data ASC;
    ELSE
        SELECT id_relato, data, descricao, status, caminho_imagem,
               equipamento, identificacao, categoria, laboratorio
        FROM vw_relatos
        WHERE id_user = p_id_user
          AND (p_status IS NULL OR status = p_status)
          AND (p_data IS NULL OR DATE(data) = p_data)
        ORDER BY data DESC;
    END IF;
END //

-- ---------------------------------------------------------------------
-- Todos os relatos (para técnico e administrador).
-- Filtros (NULL = todos): status, urgência, data (dia), laboratório e categoria.
-- Ordem: 'ASC' ou 'DESC'.
-- ---------------------------------------------------------------------
DROP PROCEDURE IF EXISTS proc_relatos_todos //
CREATE PROCEDURE proc_relatos_todos (
    IN p_status         VARCHAR(20),
    IN p_urgencia       VARCHAR(10),
    IN p_data           DATE,
    IN p_id_laboratorio INT,
    IN p_id_categoria   INT,
    IN p_ordem          VARCHAR(4)
)
BEGIN
    IF p_ordem IS NULL THEN
        SET p_ordem = 'DESC';
    END IF;

    IF p_ordem <> 'ASC' AND p_ordem <> 'DESC' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ordem inválida. Use ASC ou DESC.';
    END IF;

    IF p_ordem = 'ASC' THEN
        SELECT id_relato, data, descricao, status, urgencia, caminho_imagem,
               equipamento, identificacao, categoria, laboratorio,
               nome_relator, curso_relator
        FROM vw_relatos
        WHERE (p_status IS NULL OR status = p_status)
          AND (p_urgencia IS NULL OR urgencia = p_urgencia)
          AND (p_data IS NULL OR DATE(data) = p_data)
          AND (p_id_laboratorio IS NULL OR id_laboratorio = p_id_laboratorio)
          AND (p_id_categoria IS NULL OR id_categoria = p_id_categoria)
        ORDER BY data ASC;
    ELSE
        SELECT id_relato, data, descricao, status, urgencia, caminho_imagem,
               equipamento, identificacao, categoria, laboratorio,
               nome_relator, curso_relator
        FROM vw_relatos
        WHERE (p_status IS NULL OR status = p_status)
          AND (p_urgencia IS NULL OR urgencia = p_urgencia)
          AND (p_data IS NULL OR DATE(data) = p_data)
          AND (p_id_laboratorio IS NULL OR id_laboratorio = p_id_laboratorio)
          AND (p_id_categoria IS NULL OR id_categoria = p_id_categoria)
        ORDER BY data DESC;
    END IF;
END //

-- ---------------------------------------------------------------------
-- Relatório mensal: todos os relatos do mês/ano informado.
-- ---------------------------------------------------------------------
DROP PROCEDURE IF EXISTS proc_relatorio_mensal //
CREATE PROCEDURE proc_relatorio_mensal (
    IN p_mes INT,
    IN p_ano INT
)
BEGIN
    IF p_mes IS NULL OR p_ano IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Informe o mês e o ano.';
    END IF;

    IF p_mes < 1 OR p_mes > 12 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Mês inválido. Use de 1 a 12.';
    END IF;

    SELECT id_relato, descricao, data, status, urgencia, caminho_imagem,
           equipamento, identificacao, categoria, laboratorio,
           nome_relator, curso_relator
    FROM vw_relatos
    WHERE MONTH(data) = p_mes
      AND YEAR(data) = p_ano
    ORDER BY data ASC;
END //

-- ---------------------------------------------------------------------
-- Estatísticas do mês/ano informado.
-- Retorna: total de relatos, laboratório com mais relatos,
--          categoria com mais relatos e total de resolvidos.
-- ---------------------------------------------------------------------
DROP PROCEDURE IF EXISTS proc_estatisticas_mensal //
CREATE PROCEDURE proc_estatisticas_mensal (
    IN p_mes INT,
    IN p_ano INT
)
BEGIN
    IF p_mes IS NULL OR p_ano IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Informe o mês e o ano.';
    END IF;

    IF p_mes < 1 OR p_mes > 12 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Mês inválido. Use de 1 a 12.';
    END IF;

    SELECT
        (SELECT COUNT(*)
         FROM vw_relatos
         WHERE MONTH(data) = p_mes AND YEAR(data) = p_ano) AS qtd_relatos,

        (SELECT laboratorio
         FROM vw_relatos
         WHERE MONTH(data) = p_mes AND YEAR(data) = p_ano
         GROUP BY laboratorio
         ORDER BY COUNT(*) DESC
         LIMIT 1) AS laboratorio_mais_relatos,

        (SELECT categoria
         FROM vw_relatos
         WHERE MONTH(data) = p_mes AND YEAR(data) = p_ano
         GROUP BY categoria
         ORDER BY COUNT(*) DESC
         LIMIT 1) AS categoria_mais_relatos,

        (SELECT COUNT(*)
         FROM vw_relatos
         WHERE MONTH(data) = p_mes AND YEAR(data) = p_ano
           AND status = 'Resolvido') AS qtd_resolvidos;
END //

-- ---------------------------------------------------------------------
-- Administrador: equipamentos de um laboratório (NULL = todos).
-- ---------------------------------------------------------------------
DROP PROCEDURE IF EXISTS proc_equipamentos_laboratorio //
CREATE PROCEDURE proc_equipamentos_laboratorio (
    IN p_id_laboratorio INT
)
BEGIN
    SELECT id_equipamento, descritivo, identificacao
    FROM tb_equipamentos
    WHERE p_id_laboratorio IS NULL OR fk_id_laboratorio = p_id_laboratorio
    ORDER BY descritivo, identificacao;
END //

-- ---------------------------------------------------------------------
-- Administrador: todos os usuários, menos o que está logado.
-- ---------------------------------------------------------------------
DROP PROCEDURE IF EXISTS proc_usuarios //
CREATE PROCEDURE proc_usuarios (
    IN p_id_user_logado INT
)
BEGIN
    IF p_id_user_logado IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Informe o id do usuário logado.';
    END IF;

    SELECT u.id_user, u.nome, c.descritivo AS curso, u.email, n.descritivo AS nivel
    FROM tb_users u
    INNER JOIN tb_cursos c      ON u.fk_id_curso = c.id_curso
    INNER JOIN tb_nivel_users n ON u.fk_id_nivel_user = n.id_nivel_user
    WHERE u.id_user <> p_id_user_logado
    ORDER BY u.nome;
END //


-- =====================================================================
--  TRIGGER
-- =====================================================================

-- ---------------------------------------------------------------------
-- Todo relato novo já nasce com uma interação: status 'Aberto' e
-- urgência 'Média'. O técnico muda a urgência depois, se precisar.
-- ---------------------------------------------------------------------
DROP TRIGGER IF EXISTS trg_relato_nova_interacao //
CREATE TRIGGER trg_relato_nova_interacao
BEFORE INSERT ON tb_relatos
FOR EACH ROW
BEGIN
    IF NEW.fk_id_relato_interacao IS NULL THEN
        INSERT INTO tb_relatos_interacoes (STATUS, urgencia)
        VALUES ('Aberto', 'Média');

        SET NEW.fk_id_relato_interacao = LAST_INSERT_ID();
    END IF;
END //

DELIMITER ;


-- =====================================================================
--  EXEMPLOS DE USO (para testar no DBeaver)
-- =====================================================================
-- CALL proc_relatos_relator(5, NULL, NULL, 'DESC');
-- CALL proc_relatos_relator(5, 'Aberto', NULL, 'ASC');
-- CALL proc_relatos_todos(NULL, NULL, NULL, NULL, NULL, 'DESC');
-- CALL proc_relatos_todos('Aberto', 'Alta', NULL, 1, NULL, 'ASC');
-- CALL proc_relatorio_mensal(11, 2026);
-- CALL proc_estatisticas_mensal(11, 2026);
-- CALL proc_equipamentos_laboratorio(1);
-- CALL proc_equipamentos_laboratorio(NULL);
-- CALL proc_usuarios(1);
-- SELECT * FROM vw_laboratorios;
-- SELECT * FROM vw_categorias;
-- SELECT * FROM vw_niveis_users;
-- SELECT * FROM vw_cursos;
