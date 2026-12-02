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

    // -----------------------------------------------------------------
    // PARÂMETROS DE ORDENAÇÃO (WHITELIST EXPLÍCITA)
    // -----------------------------------------------------------------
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

    $ord_lab_col = "relatos";
    if (isset($_GET['ord_lab'])) {
        $cand_lab = trim((string) $_GET['ord_lab']);
        $cols_lab_permitidas = array("laboratorio", "dispositivos", "relatos");
        if (in_array($cand_lab, $cols_lab_permitidas, true)) {
            $ord_lab_col = $cand_lab;
        }
    }

    $ord_lab_dir = "DESC";
    if (isset($_GET['dir_lab'])) {
        $cand_dir_lab = strtoupper(trim((string) $_GET['dir_lab']));
        if ($cand_dir_lab === "ASC" || $cand_dir_lab === "DESC") {
            $ord_lab_dir = $cand_dir_lab;
        }
    }

    $sql_order_lab = "total_relatos " . $ord_lab_dir . ", l.descritivo ASC";
    if ($ord_lab_col === "laboratorio") {
        $sql_order_lab = "l.descritivo " . $ord_lab_dir;
    } elseif ($ord_lab_col === "dispositivos") {
        $sql_order_lab = "total_dispositivos " . $ord_lab_dir . ", l.descritivo ASC";
    }

    $ord_cat_col = "relatos";
    if (isset($_GET['ord_cat'])) {
        $cand_cat = trim((string) $_GET['ord_cat']);
        $cols_cat_permitidas = array("categoria", "relatos");
        if (in_array($cand_cat, $cols_cat_permitidas, true)) {
            $ord_cat_col = $cand_cat;
        }
    }

    $ord_cat_dir = "DESC";
    if (isset($_GET['dir_cat'])) {
        $cand_dir_cat = strtoupper(trim((string) $_GET['dir_cat']));
        if ($cand_dir_cat === "ASC" || $cand_dir_cat === "DESC") {
            $ord_cat_dir = $cand_dir_cat;
        }
    }

    $sql_order_cat = "total_relatos " . $ord_cat_dir . ", c.descritivo ASC";
    if ($ord_cat_col === "categoria") {
        $sql_order_cat = "c.descritivo " . $ord_cat_dir;
    }

    $ord_usr_col = "relatos";
    if (isset($_GET['ord_usr'])) {
        $cand_usr = trim((string) $_GET['ord_usr']);
        $cols_usr_permitidas = array("usuario", "nivel", "relatos");
        if (in_array($cand_usr, $cols_usr_permitidas, true)) {
            $ord_usr_col = $cand_usr;
        }
    }

    $ord_usr_dir = "DESC";
    if (isset($_GET['dir_usr'])) {
        $cand_dir_usr = strtoupper(trim((string) $_GET['dir_usr']));
        if ($cand_dir_usr === "ASC" || $cand_dir_usr === "DESC") {
            $ord_usr_dir = $cand_dir_usr;
        }
    }

    $sql_order_usr = "total_relatos " . $ord_usr_dir . ", u.nome ASC";
    if ($ord_usr_col === "usuario") {
        $sql_order_usr = "u.nome " . $ord_usr_dir;
    } elseif ($ord_usr_col === "nivel") {
        $sql_order_usr = "n.descritivo " . $ord_usr_dir . ", u.nome ASC";
    }

    // -----------------------------------------------------------------
    // CONSULTA 1: RELATÓRIO PRINCIPAL DE RELATOS (TABELA)
    // -----------------------------------------------------------------
    $relatos = array();
    $erro_filtro = "";

    $dadosabertos = mysqli_query($con, "SELECT COUNT(*) FROM vw_relatos WHERE status = 'Aberto';");
    $qtd_abertos = mysqli_fetch_all($dadosabertos);
    $qtd_abertos = (int) $qtd_abertos[0][0];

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

    // -----------------------------------------------------------------
    // CONSULTA 2: RELATÓRIO POR LABORATÓRIO (LISTA / CARDS)
    // -----------------------------------------------------------------
    $relatorio_labs = array();
    $sql_rel_labs = "SELECT l.id_laboratorio,
                            l.descritivo,
                            COUNT(DISTINCT e.id_equipamento) AS total_dispositivos,
                            COUNT(r.id_relato) AS total_relatos
                     FROM tb_laboratorios AS l
                     LEFT JOIN tb_equipamentos AS e
                         ON e.fk_id_laboratorio = l.id_laboratorio
                     LEFT JOIN tb_relatos AS r
                         ON r.fk_id_equipamento = e.id_equipamento
                     GROUP BY l.id_laboratorio, l.descritivo
                     ORDER BY " . $sql_order_lab;

    $res_rel_labs = mysqli_query($con, $sql_rel_labs);
    if ($res_rel_labs) {
        while ($rl = mysqli_fetch_array($res_rel_labs, MYSQLI_NUM)) {
            $relatorio_labs[] = array(
                'id_lab'       => (int) $rl[0],
                'laboratorio'  => (string) $rl[1],
                'dispositivos' => (int) $rl[2],
                'relatos'      => (int) $rl[3]
            );
        }
        mysqli_free_result($res_rel_labs);
    }

    // -----------------------------------------------------------------
    // CONSULTA 3: RELATÓRIO POR CATEGORIA (LISTA / CARDS)
    // -----------------------------------------------------------------
    $relatorio_cats = array();
    $sql_rel_cats = "SELECT c.id_categoria,
                            c.descritivo,
                            COUNT(r.id_relato) AS total_relatos
                     FROM tb_categorias AS c
                     LEFT JOIN tb_relatos AS r
                         ON r.fk_id_categoria = c.id_categoria
                     GROUP BY c.id_categoria, c.descritivo
                     ORDER BY " . $sql_order_cat;

    $res_rel_cats = mysqli_query($con, $sql_rel_cats);
    if ($res_rel_cats) {
        while ($rc = mysqli_fetch_array($res_rel_cats, MYSQLI_NUM)) {
            $relatorio_cats[] = array(
                'id_categoria' => (int) $rc[0],
                'categoria'    => (string) $rc[1],
                'relatos'      => (int) $rc[2]
            );
        }
        mysqli_free_result($res_rel_cats);
    }

    // -----------------------------------------------------------------
    // CONSULTA 4: RELATÓRIO POR USUÁRIO (LISTA / CARDS)
    // -----------------------------------------------------------------
    $relatorio_users = array();
    $sql_rel_users = "SELECT u.id_user,
                             u.nome,
                             n.descritivo,
                             COUNT(r.id_relato) AS total_relatos
                      FROM tb_users AS u
                      INNER JOIN tb_nivel_users AS n
                          ON u.fk_id_nivel_user = n.id_nivel_user
                      LEFT JOIN tb_relatos AS r
                          ON r.fk_id_user = u.id_user
                      GROUP BY u.id_user, u.nome, n.descritivo
                      ORDER BY " . $sql_order_usr;

    $res_rel_users = mysqli_query($con, $sql_rel_users);
    if ($res_rel_users) {
        while ($ru = mysqli_fetch_array($res_rel_users, MYSQLI_NUM)) {
            $relatorio_users[] = array(
                'id_user' => (int) $ru[0],
                'usuario' => (string) $ru[1],
                'nivel'   => (string) $ru[2],
                'relatos' => (int) $ru[3]
            );
        }
        mysqli_free_result($res_rel_users);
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
    <link rel="stylesheet" href="../styles/geral_temporario_style.css">
    <style>
        .grade-relatorios {
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
            margin-top: 15px;
        }
        .bloco-relatorio {
            flex: 1 1 280px;
            border: 1px solid #bbb;
            border-radius: 6px;
            padding: 12px;
        }
        .lista-resumo {
            list-style: none;
            padding: 0;
            margin: 10px 0 0 0;
        }
        .lista-resumo li {
            display: flex;
            justify-content: space-between;
            padding: 6px 0;
            border-bottom: 1px solid #e0e0e0;
        }
        .barra-ordenacao {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin: 8px 0;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
    <?php cabecalho(1); ?>

    <main>
        <h1><?php echo htmlspecialchars($titulo_pagina, ENT_QUOTES, 'UTF-8'); ?></h1>

        <?php if ($nivel_sessao === 1): ?>
            <p>
                <a href="gerencia_usuarios.php"><button type="button">Gerenciar Usuários</button></a>
                <a href="gerencia_laboratorios.php"><button type="button">Gerenciar Laboratórios</button></a>
                <a href="cadastros_auxiliares.php"><button type="button">Cadastros Auxiliares</button></a>
            </p>
        <?php endif; ?>

        <p><a href="relatorio.php"><button type="button">Relatório mensal</button></a></p>

        <?php if ($mensagem_sucesso !== ""): ?>
            <p style="color: green;"><?php echo htmlspecialchars($mensagem_sucesso, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>

        <?php if ($mensagem_erro !== ""): ?>
            <p style="color: red;"><?php echo htmlspecialchars($mensagem_erro, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>

        <p><strong>Quantidade de relatos em aberto:</strong> <?php echo $qtd_abertos; ?></p>

        <h2>Todos os relatos:</h2>
        <form action="principal_admin_tecnico.php" method="get">
            <p>
                Status:
                <select name="sel_status">
                    <option value="">Todos</option>
                    <?php
                        foreach ($lista_status as $status) {
                            $selected = ($status[0] == $filtro_status) ? "selected" : "";
                            echo "<option value='{$status[0]}' $selected>{$status[0]}</option>";
                        }
                    ?>
                </select>

                Prioridade:
                <select name="sel_urgencia">
                    <option value="">Todas</option>
                    <?php
                        foreach ($lista_urgencias as $urgencia) {
                            $selected = ($urgencia[0] == $filtro_urgencia) ? "selected" : "";
                            echo "<option value='{$urgencia[0]}' $selected>{$urgencia[0]}</option>";
                        }
                    ?>
                </select>

                Laboratório:
                <select name="sel_lab">
                    <option value="">Todos</option>
                    <?php
                        foreach ($lista_labs as $lab) {
                            $selected = ($lab[0] == $filtro_lab) ? "selected" : "";
                            echo "<option value='{$lab[0]}' $selected>{$lab[1]}</option>";
                        }
                    ?>
                </select>

                Categoria:
                <select name="sel_categoria">
                    <option value="">Todas</option>
                    <?php
                        foreach ($lista_cats as $cat) {
                            $selected = ($cat[0] == $filtro_categoria) ? "selected" : "";
                            echo "<option value='{$cat[0]}' $selected>{$cat[1]}</option>";
                        }
                    ?>
                </select>
            </p>
            <p>
                Data:
                <input type="date" name="dat_data" value="<?php echo htmlspecialchars((string) $filtro_data, ENT_QUOTES, 'UTF-8'); ?>">

                Ordem:
                <select name="sel_ordem">
                    <option value="DESC" <?php if ($filtro_ordem == 'DESC') echo "selected"; ?>>Mais recentes</option>
                    <option value="ASC" <?php if ($filtro_ordem == 'ASC') echo "selected"; ?>>Mais antigos</option>
                </select>

                <input type="submit" value="Filtrar">
                <a href="principal_admin_tecnico.php">Limpar</a>
            </p>
        </form>

        <?php if ($erro_filtro !== ""): ?>
            <p style="color: red;"><?php echo htmlspecialchars($erro_filtro, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>

        <?php if (count($relatos) > 0): ?>
            <table border="1">
                <thead>
                    <tr>
                        <th>ID Relato</th>
                        <th>Descrição</th>
                        <th>Data</th>
                        <th>Usuário</th>
                        <th>Laboratório</th>
                        <th>Dispositivo</th>
                        <th>Categoria</th>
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
                            $data_segura        = htmlspecialchars($relato['data'], ENT_QUOTES, 'UTF-8');
                            $usuario_seguro     = htmlspecialchars($relato['usuario'], ENT_QUOTES, 'UTF-8');
                            $lab_seguro         = htmlspecialchars($relato['laboratorio'], ENT_QUOTES, 'UTF-8');
                            $equipamento_seguro = htmlspecialchars($relato['equipamento'], ENT_QUOTES, 'UTF-8');
                            $categoria_segura   = htmlspecialchars($relato['categoria'], ENT_QUOTES, 'UTF-8');
                            $status_seguro      = htmlspecialchars($relato['status'], ENT_QUOTES, 'UTF-8');
                            $urgencia_segura    = htmlspecialchars($relato['urgencia'], ENT_QUOTES, 'UTF-8');
                        ?>
                        <tr>
                            <td><?php echo $id_seguro; ?></td>
                            <td><?php echo $descricao_segura; ?></td>
                            <td><?php echo $data_segura; ?></td>
                            <td><?php echo $usuario_seguro; ?></td>
                            <td><?php echo $lab_seguro; ?></td>
                            <td><?php echo $equipamento_seguro; ?></td>
                            <td><?php echo $categoria_segura; ?></td>
                            <td><?php echo $status_seguro; ?></td>
                            <td><?php echo $urgencia_segura; ?></td>
                            <td>
                                <a href="visualizar_problema.php?id_relato=<?php echo $id_seguro; ?>">
                                    <button>Visualizar</button>
                                </a>

                                <?php if ($nivel_sessao === 1): ?>
                                    <form method="post" action="principal_admin_tecnico.php" style="display:inline;">
                                        <input type="hidden" name="acao" value="excluir_relato">
                                        <input type="hidden" name="id_relato" value="<?php echo $id_seguro; ?>">
                                        <button type="submit">Excluir</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>Nenhum relato encontrado.</p>
        <?php endif; ?>

        <hr>

        <h2>Relatórios por Tabelas (Ordenáveis):</h2>
        <div class="grade-relatorios">
            <section class="bloco-relatorio">
                <h3>Por Laboratório</h3>
                <div class="barra-ordenacao">
                    <a href="?ord_lab=laboratorio&amp;dir_lab=ASC"><button>Nome (A-Z)</button></a>
                    <a href="?ord_lab=dispositivos&amp;dir_lab=DESC"><button>Mais Dispositivos</button></a>
                    <a href="?ord_lab=relatos&amp;dir_lab=DESC"><button>Mais Relatos</button></a>
                    <a href="?ord_lab=relatos&amp;dir_lab=ASC"><button>Menos Relatos</button></a>
                </div>

                <?php if (count($relatorio_labs) > 0): ?>
                    <ul class="lista-resumo">
                        <?php foreach ($relatorio_labs as $rl_item): ?>
                            <li>
                                <span>
                                    <strong>#<?php echo (int) $rl_item['id_lab']; ?> <?php echo htmlspecialchars($rl_item['laboratorio'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                    (<?php echo (int) $rl_item['dispositivos']; ?> dispositivos)
                                </span>
                                <strong><?php echo (int) $rl_item['relatos']; ?> relatos</strong>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p>Nenhum laboratório cadastrado.</p>
                <?php endif; ?>
            </section>

            <section class="bloco-relatorio">
                <h3>Por Categoria</h3>
                <div class="barra-ordenacao">
                    <a href="?ord_cat=categoria&amp;dir_cat=ASC"><button>Nome (A-Z)</button></a>
                    <a href="?ord_cat=relatos&amp;dir_cat=DESC"><button>Mais Relatos</button></a>
                    <a href="?ord_cat=relatos&amp;dir_cat=ASC"><button>Menos Relatos</button></a>
                </div>

                <?php if (count($relatorio_cats) > 0): ?>
                    <ul class="lista-resumo">
                        <?php foreach ($relatorio_cats as $rc_item): ?>
                            <li>
                                <span>
                                    <strong>#<?php echo (int) $rc_item['id_categoria']; ?> <?php echo htmlspecialchars($rc_item['categoria'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                </span>
                                <strong><?php echo (int) $rc_item['relatos']; ?> relatos</strong>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p>Nenhuma categoria cadastrada.</p>
                <?php endif; ?>
            </section>

            <section class="bloco-relatorio">
                <h3>Por Usuário</h3>
                <div class="barra-ordenacao">
                    <a href="?ord_usr=usuario&amp;dir_usr=ASC"><button>Nome (A-Z)</button></a>
                    <a href="?ord_usr=nivel&amp;dir_usr=ASC"><button>Nível (A-Z)</button></a>
                    <a href="?ord_usr=relatos&amp;dir_usr=DESC"><button>Mais Relatos</button></a>
                    <a href="?ord_usr=relatos&amp;dir_usr=ASC"><button>Menos Relatos</button></a>
                </div>

                <?php if (count($relatorio_users) > 0): ?>
                    <ul class="lista-resumo">
                        <?php foreach ($relatorio_users as $ru_item): ?>
                            <li>
                                <span>
                                    <strong>#<?php echo (int) $ru_item['id_user']; ?> <?php echo htmlspecialchars($ru_item['usuario'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                    (<?php echo htmlspecialchars($ru_item['nivel'], ENT_QUOTES, 'UTF-8'); ?>)
                                </span>
                                <strong><?php echo (int) $ru_item['relatos']; ?> relatos</strong>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p>Nenhum usuário encontrado.</p>
                <?php endif; ?>
            </section>
        </div>
    </main>

    <?php rodape(); ?>
</body>
</html>