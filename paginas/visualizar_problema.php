<?php
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    require_once("cabecalho-rodape.php");
    require_once("../conecta.php");

    if (!isset($_SESSION['id_user']) || !isset($_SESSION['nivel'])) {
        header("Location: login.php");
        exit();
    }

    $nivel = (int) $_SESSION['nivel'];
    if ($nivel !== 1 && $nivel !== 2 && $nivel !== 3) {
        header("Location: login.php");
        exit();
    }

    $id_relato = 0;
    if (isset($_GET['id_relato'])) {
        $id_relato = (int) $_GET['id_relato'];
    }

    if ($id_relato <= 0) {
        if ($nivel === 3) {
            header("Location: principal.php");
        } else {
            header("Location: principal_admin_tecnico.php");
        }
        exit();
    }

    $relato = null;
    $query = "SELECT r.id_relato,
                     r.descricao,
                     r.DATA,
                     u.nome,
                     ri.STATUS,
                     c.descritivo,
                     e.identificacao,
                     i.caminho,
                     u.email,
                     ri.urgencia,
                     r.fk_id_imagem
              FROM tb_relatos AS r
              LEFT JOIN tb_users AS u
                  ON r.fk_id_user = u.id_user
              LEFT JOIN tb_categorias AS c
                  ON r.fk_id_categoria = c.id_categoria
              LEFT JOIN tb_equipamentos AS e
                  ON r.fk_id_equipamento = e.id_equipamento
              LEFT JOIN tb_imagens AS i
                  ON r.fk_id_imagem = i.id_imagem
              LEFT JOIN tb_relatos_interacoes AS ri
                  ON r.fk_id_relato_interacao = ri.id_relato_interacao
              WHERE r.id_relato = ?";

    // Aluno (nível 3) só pode ver os chamados que ele mesmo abriu.
    $id_usuario_sessao = (int) $_SESSION['id_user'];
    if ($nivel === 3) {
        $query .= " AND r.fk_id_user = ?";
    }
    $query .= " LIMIT 1";

    $stmt = mysqli_prepare($con, $query);
    if ($stmt) {
        if ($nivel === 3) {
            mysqli_stmt_bind_param($stmt, "ii", $id_relato, $id_usuario_sessao);
        } else {
            mysqli_stmt_bind_param($stmt, "i", $id_relato);
        }
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);

        if ($resultado) {
            while ($linha = mysqli_fetch_array($resultado, MYSQLI_NUM)) {
                $relato = $linha;
                break;
            }
            mysqli_free_result($resultado);
        }
        mysqli_stmt_close($stmt);
    }

    if ($relato === null) {
        if ($nivel === 3) {
            header("Location: principal.php");
        } else {
            header("Location: principal_admin_tecnico.php");
        }
        exit();
    }

    $opcoes_status = array();
    $opcoes_urgencia = array();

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
                    $opcoes_status = $valores_extraidos;
                } elseif ($nome_col === 'urgencia') {
                    $opcoes_urgencia = $valores_extraidos;
                }
            }
            mysqli_free_result($res_enum);
        }
        mysqli_stmt_close($stmt_enum);
    }

    if (count($opcoes_status) === 0) {
        $opcoes_status = array('Aberto', 'Em andamento', 'Aguardando peça', 'Resolvido', 'Cancelado');
    }

    if (count($opcoes_urgencia) === 0) {
        $opcoes_urgencia = array('Baixa', 'Média', 'Alta');
    }

    $link_voltar = "principal_admin_tecnico.php";
    if ($nivel === 3) {
        $link_voltar = "principal.php";
    }

    $status_exibicao = $opcoes_status[0];
    if ($relato[4] !== null && trim((string) $relato[4]) !== "") {
        $status_exibicao = (string) $relato[4];
    }

    $urgencia_exibicao = $opcoes_urgencia[0];
    if ($relato[9] !== null && trim((string) $relato[9]) !== "") {
        $urgencia_exibicao = (string) $relato[9];
    }

    // Imagem: administrador e o autor do chamado podem enviar, trocar ou remover. Técnico só vê.
    $pode_gerenciar_imagem = ($nivel === 1 || $nivel === 3);
    $tem_imagem = ((int) $relato[10] > 0 && !empty($relato[7]) && file_exists(__DIR__ . "/" . $relato[7]));
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Visualizar Problema - Argos</title>
    <link rel="stylesheet" href="../styles/argos.css">
</head>
<body>
    <?php cabecalho(2); ?>

    <main class="container-relato">
        <?php
            if (isset($_SESSION['sucesso_edicao'])) {
                echo "<p class='alerta alerta-sucesso'>Status e prioridade atualizados com sucesso!</p>";
                unset($_SESSION['sucesso_edicao']);
            }
            if (isset($_SESSION['falha_edicao'])) {
                echo "<p class='alerta alerta-erro'>Falha ao atualizar status e prioridade!</p>";
                unset($_SESSION['falha_edicao']);
            }
            if (isset($_SESSION['sucesso_imagem'])) {
                echo "<p class='alerta alerta-sucesso'>" . htmlspecialchars((string) $_SESSION['sucesso_imagem'], ENT_QUOTES, 'UTF-8') . "</p>";
                unset($_SESSION['sucesso_imagem']);
            }
            if (isset($_SESSION['falha_imagem'])) {
                echo "<p class='alerta alerta-erro'>" . htmlspecialchars((string) $_SESSION['falha_imagem'], ENT_QUOTES, 'UTF-8') . "</p>";
                unset($_SESSION['falha_imagem']);
            }
        ?>

        <div class="topo-pagina">
            <h1>Chamado #<?php echo (int) $relato[0]; ?></h1>
            <a href="<?php echo htmlspecialchars($link_voltar, ENT_QUOTES, 'UTF-8'); ?>">
                <button type="button">&lt; Voltar</button>
            </a>
        </div>

        <section class="cartao-relato">
            <div class="grade-info">
                <div class="campo-info">
                    <span class="rotulo">Status:</span>
                    <span class="valor"><?php echo etiqueta($status_exibicao); ?></span>
                </div>

                <div class="campo-info">
                    <span class="rotulo">Data do Registro:</span>
                    <span class="valor"><?php echo date('d/m/Y H:i', strtotime((string) $relato[2])); ?></span>
                </div>

                <?php if ($nivel !== 3): ?>
                    <?php
                        $nome_usuario_seguro = htmlspecialchars((string) $relato[3], ENT_QUOTES, 'UTF-8');
                        $email_usuario_seguro = htmlspecialchars((string) $relato[8], ENT_QUOTES, 'UTF-8');
                    ?>
                    <div class="campo-info">
                        <span class="rotulo">Registrado por:</span>
                        <span class="valor"><?php echo $nome_usuario_seguro; ?></span>
                    </div>

                    <div class="campo-info">
                        <span class="rotulo">Email do Usuário:</span>
                        <span class="valor"><?php echo $email_usuario_seguro; ?></span>
                    </div>

                    <div class="campo-info">
                        <span class="rotulo">Prioridade:</span>
                        <span class="valor"><?php echo etiqueta($urgencia_exibicao); ?></span>
                    </div>
                <?php endif; ?>

                <div class="campo-info">
                    <span class="rotulo">Categoria:</span>
                    <span class="valor"><?php echo htmlspecialchars((string) $relato[5], ENT_QUOTES, 'UTF-8'); ?></span>
                </div>

                <div class="campo-info">
                    <span class="rotulo">Identificação do Dispositivo:</span>
                    <span class="valor"><?php echo htmlspecialchars((string) $relato[6], ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
            </div>

            <hr class="divisor">

            <div class="bloco-descricao">
                <h2>Descrição do Problema</h2>
                <p><?php echo nl2br(htmlspecialchars((string) $relato[1], ENT_QUOTES, 'UTF-8')); ?></p>
            </div>

            <hr class="divisor">
            <div class="bloco-imagem">
                <h2>Imagem Anexada</h2>
                <?php if ($tem_imagem): ?>
                    <img src="<?php echo htmlspecialchars((string) $relato[7], ENT_QUOTES, 'UTF-8'); ?>" alt="Imagem do problema relatado" width="300" height="200">
                <?php else: ?>
                    <p class="sem-imagem">Imagem não cadastrada.</p>
                <?php endif; ?>

                <?php if ($pode_gerenciar_imagem): ?>
                    <form method="post" action="../validacoes/valida_imagem.php?id_relato=<?php echo (int) $relato[0]; ?>" enctype="multipart/form-data" class="gerenciar-imagem">
                        <input type="hidden" name="acao" value="trocar">
                        <label for="file_imagem">
                            <?php echo $tem_imagem ? "Trocar imagem:" : "Adicionar imagem:"; ?>
                            <span class="dica-campo">JPG, PNG ou WEBP, até 2 MB</span>
                        </label>
                        <input type="file" id="file_imagem" name="file_imagem" accept="image/jpeg,image/png,image/webp" required>
                        <div class="acoes-imagem">
                            <input type="submit" value="<?php echo $tem_imagem ? "Trocar imagem" : "Enviar imagem"; ?>">
                            <?php if ($tem_imagem) { echo link_excluir("imagem", (int) $relato[0], "Remover imagem"); } ?>
                        </div>
                    </form>
                <?php endif; ?>
            </div>

            <?php if ($nivel === 1 || $nivel === 2): ?>
                <hr class="divisor">
                <div class="bloco-edicao">
                    <h2>Editar Status e Prioridade</h2>
                    <form method="post" action="../validacoes/valida_interacao.php">
                        <input type="hidden" name="id_relato" value="<?php echo (int) $relato[0]; ?>">

                        <p>
                            <label for="status_relato">Status:</label>
                            <select name="status_relato" id="status_relato" required>
                                <?php
                                    foreach ($opcoes_status as $opcao_st) {
                                        $selected_st = "";
                                        if ($opcao_st === $status_exibicao) {
                                            $selected_st = "selected";
                                        }
                                        $opcao_st_segura = htmlspecialchars($opcao_st, ENT_QUOTES, 'UTF-8');
                                        echo "<option value='" . $opcao_st_segura . "' " . $selected_st . ">" . $opcao_st_segura . "</option>";
                                    }
                                ?>
                            </select>
                        </p>

                        <p>
                            <label for="prioridade_relato">Prioridade:</label>
                            <select name="prioridade_relato" id="prioridade_relato" required>
                                <?php
                                    foreach ($opcoes_urgencia as $opcao_ur) {
                                        $selected_ur = "";
                                        if ($opcao_ur === $urgencia_exibicao) {
                                            $selected_ur = "selected";
                                        }
                                        $opcao_ur_segura = htmlspecialchars($opcao_ur, ENT_QUOTES, 'UTF-8');
                                        echo "<option value='" . $opcao_ur_segura . "' " . $selected_ur . ">" . $opcao_ur_segura . "</option>";
                                    }
                                ?>
                            </select>
                        </p>

                        <p>
                            <input type="submit" value="Salvar alterações">
                        </p>
                    </form>
                </div>
            <?php endif; ?>
        </section>

        <?php
            if ($pode_gerenciar_imagem && $tem_imagem && pedido_exclusao("imagem") === (int) $relato[0]) {
                modal_confirmacao(
                    "../validacoes/valida_imagem.php?id_relato=" . (int) $relato[0],
                    "Remover a imagem do chamado #" . (int) $relato[0] . "?",
                    array("acao" => "remover")
                );
            }
        ?>
    </main>

    <?php rodape(); ?>
</body>
</html>