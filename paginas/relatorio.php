<?php
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    require_once("../conecta.php");
    require_once("cabecalho-rodape.php");

    if (!isset($_SESSION['id_user']) || $_SESSION['nivel'] == 3) {
        header("Location: ../index.php");
        exit();
    }

    $meses = ["Janeiro", "Fevereiro", "Março", "Abril", "Maio", "Junho",
              "Julho", "Agosto", "Setembro", "Outubro", "Novembro", "Dezembro"];

    $mes = !empty($_GET['sel_mes']) ? (int) $_GET['sel_mes'] : (int) date("n");
    $ano = !empty($_GET['num_ano']) ? (int) $_GET['num_ano'] : (int) date("Y");

    $estatisticas = [];
    $relatos = [];
    $erro = "";

    $stmt = mysqli_prepare($con, "CALL proc_estatisticas_mensal(?, ?);");
    mysqli_stmt_bind_param($stmt, "ii", $mes, $ano);
    try {
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);
        $estatisticas = mysqli_fetch_all($resultado, MYSQLI_ASSOC);
        $estatisticas = $estatisticas[0];
    } catch (mysqli_sql_exception $e) {
        $erro = mysqli_stmt_error($stmt);
    }
    mysqli_stmt_close($stmt);

    if ($erro == "") {
        $stmt = mysqli_prepare($con, "CALL proc_relatorio_mensal(?, ?);");
        mysqli_stmt_bind_param($stmt, "ii", $mes, $ano);
        try {
            mysqli_stmt_execute($stmt);
            $resultado = mysqli_stmt_get_result($stmt);
            $relatos = mysqli_fetch_all($resultado, MYSQLI_ASSOC);
        } catch (mysqli_sql_exception $e) {
            $erro = mysqli_stmt_error($stmt);
        }
        mysqli_stmt_close($stmt);
    }

    // -----------------------------------------------------------------
    // PARÂMETROS DE ORDENAÇÃO (WHITELIST EXPLÍCITA)
    // -----------------------------------------------------------------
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

?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatórios - Argos</title>
    <link rel="stylesheet" href="../styles/argos.css">
</head>
<body>
    <?php cabecalho(1); ?>

    <main>
        <h1>Relatórios</h1>

        <form action="relatorio.php" method="get" class="filtros">
            <label>
                Mês
                <select name="sel_mes">
                    <?php
                        for ($i = 1; $i <= 12; $i++) {
                            $selected = ($i == $mes) ? "selected" : "";
                            echo "<option value='$i' $selected>{$meses[$i - 1]}</option>";
                        }
                    ?>
                </select>
            </label>

            <label>
                Ano
                <input type="number" name="num_ano" value="<?php echo $ano; ?>">
            </label>

            <div class="acoes">
                <input type="submit" value="Gerar relatório">
            </div>
        </form>

        <?php
            if ($erro != "") {
                echo "<p class='alerta alerta-erro'>" . htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') . "</p>";
            }
        ?>

        <?php if (!empty($estatisticas)): ?>
            <h2>Resumo de <?php echo $meses[$mes - 1] . " de " . $ano; ?></h2>
            <div class="indicadores">
                <div class="indicador">
                    <span class="numero"><?php echo $estatisticas['qtd_relatos']; ?></span>
                    <span class="legenda">Chamados no mês</span>
                </div>
                <div class="indicador">
                    <span class="numero"><?php echo $estatisticas['qtd_resolvidos']; ?></span>
                    <span class="legenda">Resolvidos</span>
                </div>
                <div class="indicador">
                    <span class="numero texto-medio"><?php echo htmlspecialchars($estatisticas['laboratorio_mais_relatos'] ?? "-", ENT_QUOTES, 'UTF-8'); ?></span>
                    <span class="legenda">Laboratório com mais chamados</span>
                </div>
                <div class="indicador">
                    <span class="numero texto-medio"><?php echo htmlspecialchars($estatisticas['categoria_mais_relatos'] ?? "-", ENT_QUOTES, 'UTF-8'); ?></span>
                    <span class="legenda">Categoria com mais chamados</span>
                </div>
            </div>
        <?php endif; ?>

        <h2>Chamados do mês</h2>
        <?php if (empty($relatos)): ?>
            <p class="vazio">Nenhum chamado neste mês.</p>
        <?php else: ?>
            <table class="tabela-chamados">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Chamado</th>
                        <th>Local</th>
                        <th>Aberto por</th>
                        <th>Status</th>
                        <th>Prioridade</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($relatos as $relato): ?>
                        <tr>
                            <td data-label="Chamado" class="numero">#<?php echo (int) $relato['id_relato']; ?></td>
                            <td data-label="Descrição" class="descricao">
                                <span class="linha-principal" title="<?php echo htmlspecialchars($relato['descricao'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($relato['descricao'], ENT_QUOTES, 'UTF-8'); ?></span>
                                <span class="linha-detalhe"><?php echo htmlspecialchars($relato['categoria'], ENT_QUOTES, 'UTF-8'); ?></span>
                            </td>
                            <td data-label="Local">
                                <span class="linha-principal"><?php echo htmlspecialchars($relato['laboratorio'], ENT_QUOTES, 'UTF-8'); ?></span>
                                <span class="linha-detalhe"><?php echo htmlspecialchars($relato['equipamento'] . " - " . $relato['identificacao'], ENT_QUOTES, 'UTF-8'); ?></span>
                            </td>
                            <td data-label="Aberto por">
                                <span class="linha-principal"><?php echo htmlspecialchars($relato['nome_relator'], ENT_QUOTES, 'UTF-8'); ?></span>
                                <span class="linha-detalhe"><?php echo htmlspecialchars($relato['curso_relator'], ENT_QUOTES, 'UTF-8'); ?> &middot; <?php echo date('d/m/Y H:i', strtotime($relato['data'])); ?></span>
                            </td>
                            <td data-label="Status"><?php echo etiqueta($relato['status']); ?></td>
                            <td data-label="Prioridade"><?php echo etiqueta($relato['urgencia']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <h2 id="gerais">Visão geral (todos os períodos)</h2>
        <div class="grade-relatorios">
            <section class="bloco-relatorio">
                <h3>Por Laboratório</h3>
                <div class="barra-ordenacao">
                    <a href="?sel_mes=<?php echo $mes; ?>&amp;num_ano=<?php echo $ano; ?>&amp;ord_lab=laboratorio&amp;dir_lab=ASC#gerais"><button>Nome (A-Z)</button></a>
                    <a href="?sel_mes=<?php echo $mes; ?>&amp;num_ano=<?php echo $ano; ?>&amp;ord_lab=dispositivos&amp;dir_lab=DESC#gerais"><button>Mais Dispositivos</button></a>
                    <a href="?sel_mes=<?php echo $mes; ?>&amp;num_ano=<?php echo $ano; ?>&amp;ord_lab=relatos&amp;dir_lab=DESC#gerais"><button>Mais Relatos</button></a>
                    <a href="?sel_mes=<?php echo $mes; ?>&amp;num_ano=<?php echo $ano; ?>&amp;ord_lab=relatos&amp;dir_lab=ASC#gerais"><button>Menos Relatos</button></a>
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
                    <a href="?sel_mes=<?php echo $mes; ?>&amp;num_ano=<?php echo $ano; ?>&amp;ord_cat=categoria&amp;dir_cat=ASC#gerais"><button>Nome (A-Z)</button></a>
                    <a href="?sel_mes=<?php echo $mes; ?>&amp;num_ano=<?php echo $ano; ?>&amp;ord_cat=relatos&amp;dir_cat=DESC#gerais"><button>Mais Relatos</button></a>
                    <a href="?sel_mes=<?php echo $mes; ?>&amp;num_ano=<?php echo $ano; ?>&amp;ord_cat=relatos&amp;dir_cat=ASC#gerais"><button>Menos Relatos</button></a>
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
                    <a href="?sel_mes=<?php echo $mes; ?>&amp;num_ano=<?php echo $ano; ?>&amp;ord_usr=usuario&amp;dir_usr=ASC#gerais"><button>Nome (A-Z)</button></a>
                    <a href="?sel_mes=<?php echo $mes; ?>&amp;num_ano=<?php echo $ano; ?>&amp;ord_usr=nivel&amp;dir_usr=ASC#gerais"><button>Nível (A-Z)</button></a>
                    <a href="?sel_mes=<?php echo $mes; ?>&amp;num_ano=<?php echo $ano; ?>&amp;ord_usr=relatos&amp;dir_usr=DESC#gerais"><button>Mais Relatos</button></a>
                    <a href="?sel_mes=<?php echo $mes; ?>&amp;num_ano=<?php echo $ano; ?>&amp;ord_usr=relatos&amp;dir_usr=ASC#gerais"><button>Menos Relatos</button></a>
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
