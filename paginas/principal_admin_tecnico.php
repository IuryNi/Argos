<?php
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    require_once("../conecta.php");
    require_once("cabecalho-rodape.php");

    if (!isset($_SESSION['id_user']) || !isset($_SESSION['nivel'])) {
        header("Location: login.php");
        exit();
    }

    $nivel_sessao = (int) $_SESSION['nivel'];
    if ($nivel_sessao === 3) {
        header("Location: principal.php");
        exit();
    }
    if ($nivel_sessao !== 1 && $nivel_sessao !== 2) {
        header("Location: login.php");
        exit();
    }

    $mensagem_sucesso = "";
    $mensagem_erro = "";

    if (isset($_SESSION['sucesso_relato'])) {
        $mensagem_sucesso = (string) $_SESSION['sucesso_relato'];
        unset($_SESSION['sucesso_relato']);
    }
    if (isset($_SESSION['erro_relato'])) {
        $mensagem_erro = (string) $_SESSION['erro_relato'];
        unset($_SESSION['erro_relato']);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $acao = "";
        if (isset($_POST['acao'])) {
            $acao = trim((string) $_POST['acao']);
        }

        if ($acao === "excluir_relato") {
            if ($nivel_sessao !== 1) {
                $_SESSION['erro_relato'] = "Apenas administradores podem excluir relatos.";
                header("Location: principal_admin_tecnico.php");
                exit();
            }

            $id_relato_excluir = 0;
            if (isset($_POST['id_relato'])) {
                $id_relato_excluir = (int) $_POST['id_relato'];
            }

            if ($id_relato_excluir <= 0) {
                $_SESSION['erro_relato'] = "Relato inválido para exclusão.";
                header("Location: principal_admin_tecnico.php");
                exit();
            }

            $id_imagem_vinculada = 0;
            $caminho_imagem_vinculada = "";
            $relato_encontrado = false;

            $stmt_busca = mysqli_prepare(
                $con,
                "SELECT r.fk_id_imagem, i.caminho
                 FROM tb_relatos AS r
                 LEFT JOIN tb_imagens AS i
                     ON r.fk_id_imagem = i.id_imagem
                 WHERE r.id_relato = ?
                 LIMIT 1"
            );

            if ($stmt_busca) {
                mysqli_stmt_bind_param($stmt_busca, "i", $id_relato_excluir);
                mysqli_stmt_execute($stmt_busca);
                $res_busca = mysqli_stmt_get_result($stmt_busca);
                if ($res_busca) {
                    while ($linha_rel = mysqli_fetch_array($res_busca, MYSQLI_NUM)) {
                        $relato_encontrado = true;
                        if ($linha_rel[0] !== null && (int) $linha_rel[0] > 0) {
                            $id_imagem_vinculada = (int) $linha_rel[0];
                        }
                        if ($linha_rel[1] !== null) {
                            $caminho_imagem_vinculada = (string) $linha_rel[1];
                        }
                        break;
                    }
                    mysqli_free_result($res_busca);
                }
                mysqli_stmt_close($stmt_busca);
            }

            if (!$relato_encontrado) {
                $_SESSION['erro_relato'] = "Relato não encontrado.";
                header("Location: principal_admin_tecnico.php");
                exit();
            }

            $stmt_del = mysqli_prepare($con, "DELETE FROM tb_relatos WHERE id_relato = ?");
            if ($stmt_del) {
                mysqli_stmt_bind_param($stmt_del, "i", $id_relato_excluir);
                try {
                    $ok_del = mysqli_stmt_execute($stmt_del);
                    mysqli_stmt_close($stmt_del);

                    if ($ok_del) {
                        if ($id_imagem_vinculada > 0) {
                            $outros_relatos_com_img = 0;
                            $stmt_outros = mysqli_prepare(
                                $con,
                                "SELECT COUNT(*) FROM tb_relatos WHERE fk_id_imagem = ?"
                            );
                            if ($stmt_outros) {
                                mysqli_stmt_bind_param($stmt_outros, "i", $id_imagem_vinculada);
                                mysqli_stmt_execute($stmt_outros);
                                $res_outros = mysqli_stmt_get_result($stmt_outros);
                                if ($res_outros) {
                                    while ($linha_out = mysqli_fetch_array($res_outros, MYSQLI_NUM)) {
                                        $outros_relatos_com_img = (int) $linha_out[0];
                                        break;
                                    }
                                    mysqli_free_result($res_outros);
                                }
                                mysqli_stmt_close($stmt_outros);
                            }

                            if ($outros_relatos_com_img === 0) {
                                $stmt_del_img = mysqli_prepare(
                                    $con,
                                    "DELETE FROM tb_imagens WHERE id_imagem = ?"
                                );
                                if ($stmt_del_img) {
                                    mysqli_stmt_bind_param($stmt_del_img, "i", $id_imagem_vinculada);
                                    mysqli_stmt_execute($stmt_del_img);
                                    mysqli_stmt_close($stmt_del_img);
                                }

                                if ($caminho_imagem_vinculada !== "" && file_exists($caminho_imagem_vinculada)) {
                                    unlink($caminho_imagem_vinculada);
                                }
                            }
                        }

                        $_SESSION['sucesso_relato'] = "Relato excluído com sucesso!";
                    } else {
                        $_SESSION['erro_relato'] = "Não foi possível excluir o relato.";
                    }
                } catch (mysqli_sql_exception $e) {
                    if ($stmt_del instanceof mysqli_stmt) {
                        mysqli_stmt_close($stmt_del);
                    }
                    $_SESSION['erro_relato'] = "Falha ao excluir o relato.";
                }
            } else {
                $_SESSION['erro_relato'] = "Falha ao preparar a exclusão do relato.";
            }

            header("Location: principal_admin_tecnico.php");
            exit();
        }
    }

    $dadosstatus = mysqli_query($con, "SELECT DISTINCT STATUS FROM tb_relatos_interacoes ORDER BY STATUS;");
    $lista_status = mysqli_fetch_all($dadosstatus);

    $dadosurg = mysqli_query($con, "SELECT DISTINCT urgencia FROM tb_relatos_interacoes ORDER BY urgencia;");
    $lista_urgencias = mysqli_fetch_all($dadosurg);

    $dadoslab = mysqli_query($con, "SELECT * FROM vw_laboratorios;");
    $lista_labs = mysqli_fetch_all($dadoslab);

    $dadoscat = mysqli_query($con, "SELECT * FROM vw_categorias;");
    $lista_cats = mysqli_fetch_all($dadoscat);

    $filtro_status    = !empty($_GET['sel_status']) ? $_GET['sel_status'] : null;
    $filtro_urgencia  = !empty($_GET['sel_urgencia']) ? $_GET['sel_urgencia'] : null;
    $filtro_data      = !empty($_GET['dat_data']) ? $_GET['dat_data'] : null;
    $filtro_lab       = !empty($_GET['sel_lab']) ? (int) $_GET['sel_lab'] : null;
    $filtro_categoria = !empty($_GET['sel_categoria']) ? (int) $_GET['sel_categoria'] : null;
    $filtro_ordem     = !empty($_GET['sel_ordem']) ? $_GET['sel_ordem'] : 'DESC';

    // -----------------------------------------------------------------
    // CONSULTA 1: RELATÓRIO PRINCIPAL DE RELATOS (TABELA)
    // -----------------------------------------------------------------
    $relatos = array();
    $erro_filtro = "";

    $dadosabertos = mysqli_query($con, "SELECT COUNT(*) FROM vw_relatos WHERE status = 'Aberto';");
    $qtd_abertos = mysqli_fetch_all($dadosabertos);
    $qtd_abertos = (int) $qtd_abertos[0][0];

    $dadosandamento = mysqli_query($con, "SELECT COUNT(*) FROM vw_relatos WHERE status = 'Em andamento';");
    $qtd_andamento = mysqli_fetch_all($dadosandamento);
    $qtd_andamento = (int) $qtd_andamento[0][0];

    $dadosalta = mysqli_query($con, "SELECT COUNT(*) FROM vw_relatos WHERE urgencia = 'Alta' AND status <> 'Resolvido' AND status <> 'Cancelado';");
    $qtd_alta = mysqli_fetch_all($dadosalta);
    $qtd_alta = (int) $qtd_alta[0][0];

    $stmt_relatos = mysqli_prepare($con, "CALL proc_relatos_todos(?, ?, ?, ?, ?, ?);");
    if ($stmt_relatos) {
        mysqli_stmt_bind_param($stmt_relatos, "sssiis", $filtro_status, $filtro_urgencia, $filtro_data, $filtro_lab, $filtro_categoria, $filtro_ordem);

        try {
            mysqli_stmt_execute($stmt_relatos);
            $resultado_relatos = mysqli_stmt_get_result($stmt_relatos);

            if ($resultado_relatos) {
                while ($linha = mysqli_fetch_assoc($resultado_relatos)) {
                    $status_relato = "Aberto";
                    if ($linha['status'] !== null && trim((string) $linha['status']) !== "") {
                        $status_relato = (string) $linha['status'];
                    }

                    $urgencia_relato = "Média";
                    if ($linha['urgencia'] !== null && trim((string) $linha['urgencia']) !== "") {
                        $urgencia_relato = (string) $linha['urgencia'];
                    }

                    $equip_completo = (string) $linha['equipamento'];
                    if ($linha['identificacao'] !== null && trim((string) $linha['identificacao']) !== "") {
                        $equip_completo = $equip_completo . " (" . (string) $linha['identificacao'] . ")";
                    }

                    $relatos[] = array(
                        'id_relato'   => (int) $linha['id_relato'],
                        'descricao'   => (string) $linha['descricao'],
                        'data'        => (string) $linha['data'],
                        'usuario'     => (string) $linha['nome_relator'],
                        'categoria'   => (string) $linha['categoria'],
                        'equipamento' => $equip_completo,
                        'laboratorio' => (string) $linha['laboratorio'],
                        'status'      => $status_relato,
                        'urgencia'    => $urgencia_relato
                    );
                }
                mysqli_free_result($resultado_relatos);
            }
        } catch (mysqli_sql_exception $e) {
            $erro_filtro = mysqli_stmt_error($stmt_relatos);
        }
        mysqli_stmt_close($stmt_relatos);
    }

    $titulo_pagina = "Painel - Argos";
    if ($nivel_sessao === 1) {
        $titulo_pagina = "Painel Administrador - Argos";
    } elseif ($nivel_sessao === 2) {
        $titulo_pagina = "Painel Técnico - Argos";
    }
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($titulo_pagina, ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="stylesheet" href="../styles/argos.css">
</head>
<body>
    <?php cabecalho(1); ?>

    <main>
        <h1>Chamados</h1>

        <?php if ($mensagem_sucesso !== ""): ?>
            <p class="alerta alerta-sucesso"><?php echo htmlspecialchars($mensagem_sucesso, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>

        <?php if ($mensagem_erro !== ""): ?>
            <p class="alerta alerta-erro"><?php echo htmlspecialchars($mensagem_erro, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>

        <div class="indicadores">
            <div class="indicador">
                <span class="numero"><?php echo $qtd_abertos; ?></span>
                <span class="legenda">Chamados em aberto</span>
            </div>
            <div class="indicador">
                <span class="numero"><?php echo $qtd_andamento; ?></span>
                <span class="legenda">Em andamento</span>
            </div>
            <div class="indicador indicador-alerta">
                <span class="numero"><?php echo $qtd_alta; ?></span>
                <span class="legenda">Prioridade alta pendentes</span>
            </div>
        </div>

        <form action="principal_admin_tecnico.php" method="get" class="filtros">
            <label>
                Status
                <select name="sel_status">
                    <option value="">Todos</option>
                    <?php
                        foreach ($lista_status as $status) {
                            $selected = ($status[0] == $filtro_status) ? "selected" : "";
                            echo "<option value='{$status[0]}' $selected>{$status[0]}</option>";
                        }
                    ?>
                </select>
            </label>

            <label>
                Prioridade
                <select name="sel_urgencia">
                    <option value="">Todas</option>
                    <?php
                        foreach ($lista_urgencias as $urgencia) {
                            $selected = ($urgencia[0] == $filtro_urgencia) ? "selected" : "";
                            echo "<option value='{$urgencia[0]}' $selected>{$urgencia[0]}</option>";
                        }
                    ?>
                </select>
            </label>

            <label>
                Laboratório
                <select name="sel_lab">
                    <option value="">Todos</option>
                    <?php
                        foreach ($lista_labs as $lab) {
                            $selected = ($lab[0] == $filtro_lab) ? "selected" : "";
                            echo "<option value='{$lab[0]}' $selected>{$lab[1]}</option>";
                        }
                    ?>
                </select>
            </label>

            <label>
                Categoria
                <select name="sel_categoria">
                    <option value="">Todas</option>
                    <?php
                        foreach ($lista_cats as $cat) {
                            $selected = ($cat[0] == $filtro_categoria) ? "selected" : "";
                            echo "<option value='{$cat[0]}' $selected>{$cat[1]}</option>";
                        }
                    ?>
                </select>
            </label>

            <label>
                Data
                <input type="date" name="dat_data" value="<?php echo htmlspecialchars((string) $filtro_data, ENT_QUOTES, 'UTF-8'); ?>">
            </label>

            <label>
                Ordem
                <select name="sel_ordem">
                    <option value="DESC" <?php if ($filtro_ordem == 'DESC') echo "selected"; ?>>Mais recentes</option>
                    <option value="ASC" <?php if ($filtro_ordem == 'ASC') echo "selected"; ?>>Mais antigos</option>
                </select>
            </label>

            <div class="acoes">
                <input type="submit" value="Filtrar">
                <a href="principal_admin_tecnico.php" class="botao botao-secundario">Limpar</a>
            </div>
        </form>

        <?php if ($erro_filtro !== ""): ?>
            <p class="alerta alerta-erro"><?php echo htmlspecialchars($erro_filtro, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>

        <?php if (count($relatos) > 0): ?>
            <table class="tabela-chamados">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Chamado</th>
                        <th>Local</th>
                        <th>Aberto por</th>
                        <th>Status</th>
                        <th>Prioridade</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($relatos as $relato): ?>
                        <?php
                            $id_seguro          = (int) $relato['id_relato'];
                            $descricao_segura   = htmlspecialchars($relato['descricao'], ENT_QUOTES, 'UTF-8');
                            $data_segura        = date('d/m/Y H:i', strtotime($relato['data']));
                            $usuario_seguro     = htmlspecialchars($relato['usuario'], ENT_QUOTES, 'UTF-8');
                            $lab_seguro         = htmlspecialchars($relato['laboratorio'], ENT_QUOTES, 'UTF-8');
                            $equipamento_seguro = htmlspecialchars($relato['equipamento'], ENT_QUOTES, 'UTF-8');
                            $categoria_segura   = htmlspecialchars($relato['categoria'], ENT_QUOTES, 'UTF-8');
                        ?>
                        <tr>
                            <td data-label="Chamado" class="numero">#<?php echo $id_seguro; ?></td>
                            <td data-label="Descrição" class="descricao">
                                <span class="linha-principal" title="<?php echo $descricao_segura; ?>"><?php echo $descricao_segura; ?></span>
                                <span class="linha-detalhe"><?php echo $categoria_segura; ?></span>
                            </td>
                            <td data-label="Local">
                                <span class="linha-principal"><?php echo $lab_seguro; ?></span>
                                <span class="linha-detalhe"><?php echo $equipamento_seguro; ?></span>
                            </td>
                            <td data-label="Aberto por">
                                <span class="linha-principal"><?php echo $usuario_seguro; ?></span>
                                <span class="linha-detalhe"><?php echo $data_segura; ?></span>
                            </td>
                            <td data-label="Status"><?php echo etiqueta($relato['status']); ?></td>
                            <td data-label="Prioridade"><?php echo etiqueta($relato['urgencia']); ?></td>
                            <td class="acoes-tabela">
                                <a href="visualizar_problema.php?id_relato=<?php echo $id_seguro; ?>">
                                    <button>Visualizar</button>
                                </a>

                                <?php if ($nivel_sessao === 1): ?>
                                    <?php echo link_excluir("relato", $id_seguro); ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="vazio">Nenhum chamado encontrado com esses filtros.</p>
        <?php endif; ?>

        <?php
            $id_confirmar = pedido_exclusao("relato");
            if ($nivel_sessao === 1 && $id_confirmar > 0) {
                foreach ($relatos as $relato) {
                    if ($relato['id_relato'] === $id_confirmar) {
                        modal_confirmacao(
                            "principal_admin_tecnico.php",
                            "Excluir o chamado #" . $id_confirmar . "? Essa ação não pode ser desfeita.",
                            array("acao" => "excluir_relato", "id_relato" => $id_confirmar)
                        );
                    }
                }
            }
        ?>
    </main>

    <?php rodape(); ?>
</body>
</html>