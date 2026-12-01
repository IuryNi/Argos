<?php
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    require_once("../conecta.php");

    if (!isset($_SESSION['id_user']) || !isset($_SESSION['nivel'])) {
        header("Location: ../paginas/login.php");
        exit();
    }

    $nivel_sessao = (int) $_SESSION['nivel'];
    if ($nivel_sessao !== 1 && $nivel_sessao !== 2) {
        if ($nivel_sessao === 3) {
            header("Location: ../paginas/principal.php");
        } else {
            header("Location: ../paginas/login.php");
        }
        exit();
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header("Location: ../paginas/principal_admin_tecnico.php");
        exit();
    }

    $id_relato = 0;
    if (isset($_POST['id_relato'])) {
        $id_relato = (int) $_POST['id_relato'];
    }

    if ($id_relato <= 0) {
        $_SESSION['falha_edicao'] = 1;
        header("Location: ../paginas/principal_admin_tecnico.php");
        exit();
    }

    $status_recebido = "";
    if (isset($_POST['status_relato'])) {
        $status_recebido = trim((string) $_POST['status_relato']);
    }

    $urgencia_recebida = "";
    if (isset($_POST['prioridade_relato'])) {
        $urgencia_recebida = trim((string) $_POST['prioridade_relato']);
    }

    $status_permitidos = array();
    $urgencias_permitidas = array();

    $stmt_enum = mysqli_prepare(
        $con,
        "SELECT COLUMN_NAME, COLUMN_TYPE
         FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'tb_relatos_interacoes'
           AND COLUMN_NAME IN ('STATUS', 'urgencia')"
    );

    if ($stmt_enum) {
        mysqli_stmt_execute($stmt_enum);
        $res_enum = mysqli_stmt_get_result($stmt_enum);

        if ($res_enum) {
            while ($col = mysqli_fetch_array($res_enum, MYSQLI_NUM)) {
                $nome_col = (string) $col[0];
                $tipo_col = (string) $col[1];

                $valores_extraidos = array();
                $matches = array();
                if (preg_match_all("/'([^']+)'/", $tipo_col, $matches)) {
                    foreach ($matches[1] as $val_enum) {
                        $valores_extraidos[] = $val_enum;
                    }
                }

                if ($nome_col === 'STATUS') {
                    $status_permitidos = $valores_extraidos;
                } elseif ($nome_col === 'urgencia') {
                    $urgencias_permitidas = $valores_extraidos;
                }
            }
            mysqli_free_result($res_enum);
        }
        mysqli_stmt_close($stmt_enum);
    }

    if (count($status_permitidos) === 0) {
        $status_permitidos = array('Aberto', 'Em andamento', 'Aguardando peça', 'Resolvido', 'Cancelado');
    }

    if (count($urgencias_permitidas) === 0) {
        $urgencias_permitidas = array('Baixa', 'Média', 'Alta');
    }

    if (!in_array($status_recebido, $status_permitidos, true) || !in_array($urgencia_recebida, $urgencias_permitidas, true)) {
        $_SESSION['falha_edicao'] = 1;
        header("Location: ../paginas/visualizar_problema.php?id_relato=" . $id_relato);
        exit();
    }

    $id_interacao_atual = null;
    $relato_existe = false;

    $stmt_busca = mysqli_prepare(
        $con,
        "SELECT fk_id_relato_interacao FROM tb_relatos WHERE id_relato = ? LIMIT 1"
    );

    if ($stmt_busca) {
        mysqli_stmt_bind_param($stmt_busca, "i", $id_relato);
        mysqli_stmt_execute($stmt_busca);
        $res_busca = mysqli_stmt_get_result($stmt_busca);

        if ($res_busca) {
            while ($linha_busca = mysqli_fetch_array($res_busca, MYSQLI_NUM)) {
                $relato_existe = true;
                if ($linha_busca[0] !== null && (int) $linha_busca[0] > 0) {
                    $id_interacao_atual = (int) $linha_busca[0];
                }
                break;
            }
            mysqli_free_result($res_busca);
        }
        mysqli_stmt_close($stmt_busca);
    }

    if (!$relato_existe) {
        $_SESSION['falha_edicao'] = 1;
        header("Location: ../paginas/principal_admin_tecnico.php");
        exit();
    }

    try {
        if ($id_interacao_atual !== null) {
            $stmt_upd = mysqli_prepare(
                $con,
                "UPDATE tb_relatos_interacoes SET STATUS = ?, urgencia = ? WHERE id_relato_interacao = ?"
            );
            if (!$stmt_upd) {
                throw new Exception("Falha ao preparar UPDATE de interacao");
            }
            mysqli_stmt_bind_param($stmt_upd, "ssi", $status_recebido, $urgencia_recebida, $id_interacao_atual);
            $ok_upd = mysqli_stmt_execute($stmt_upd);
            mysqli_stmt_close($stmt_upd);

            if (!$ok_upd) {
                throw new Exception("Falha ao executar UPDATE de interacao");
            }
        } else {
            $stmt_ins = mysqli_prepare(
                $con,
                "INSERT INTO tb_relatos_interacoes (STATUS, urgencia) VALUES (?, ?)"
            );
            if (!$stmt_ins) {
                throw new Exception("Falha ao preparar INSERT de interacao");
            }
            mysqli_stmt_bind_param($stmt_ins, "ss", $status_recebido, $urgencia_recebida);
            $ok_ins = mysqli_stmt_execute($stmt_ins);
            $novo_id_interacao = (int) mysqli_stmt_insert_id($stmt_ins);
            mysqli_stmt_close($stmt_ins);

            if (!$ok_ins || $novo_id_interacao <= 0) {
                throw new Exception("Falha ao inserir interacao");
            }

            $stmt_link = mysqli_prepare(
                $con,
                "UPDATE tb_relatos SET fk_id_relato_interacao = ? WHERE id_relato = ?"
            );
            if (!$stmt_link) {
                throw new Exception("Falha ao vincular interacao ao relato");
            }
            mysqli_stmt_bind_param($stmt_link, "ii", $novo_id_interacao, $id_relato);
            $ok_link = mysqli_stmt_execute($stmt_link);
            mysqli_stmt_close($stmt_link);

            if (!$ok_link) {
                throw new Exception("Falha ao executar vinculo da interacao");
            }
        }

        $_SESSION['sucesso_edicao'] = 1;
        header("Location: ../paginas/visualizar_problema.php?id_relato=" . $id_relato);
        exit();
    } catch (Throwable $e) {
        $_SESSION['falha_edicao'] = 1;
        header("Location: ../paginas/visualizar_problema.php?id_relato=" . $id_relato);
        exit();
    }
?>