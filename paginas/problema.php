<?php
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    require_once("cabecalho-rodape.php");
    require_once("../conecta.php");

    if (!isset($_SESSION['id_user'])) {
        header("Location: ../index.php");
        exit();
    }

    if (!isset($_SESSION['nivel'])) {
        header("Location: login.php");
        exit();
    }

    $nivel_sessao = (int) $_SESSION['nivel'];
    if ($nivel_sessao === 1 || $nivel_sessao === 2) {
        header("Location: principal_admin_tecnico.php");
        exit();
    }
    if ($nivel_sessao !== 3) {
        header("Location: login.php");
        exit();
    }

    $labs = array();
    $sql_labs = "SELECT * FROM vw_laboratorios";
    $dadoslab = mysqli_query($con, $sql_labs);
    if ($dadoslab) {
        while ($linha_lab = mysqli_fetch_array($dadoslab, MYSQLI_NUM)) {
            $labs[] = array($linha_lab[0], $linha_lab[1]);
        }
        mysqli_free_result($dadoslab);
    }

    $cats = array();
    $sql_cats = "SELECT * FROM vw_categorias";
    $dadoscat = mysqli_query($con, $sql_cats);
    if ($dadoscat) {
        while ($linha_cat = mysqli_fetch_array($dadoscat, MYSQLI_NUM)) {
            $cats[] = array($linha_cat[0], $linha_cat[1]);
        }
        mysqli_free_result($dadoscat);
    }

    $id_lab = 0;
    if (isset($_GET['sel_lab']) && (int) $_GET['sel_lab'] > 0) {
        $id_lab = (int) $_GET['sel_lab'];
    } else {
        if (count($labs) > 0) {
            $id_lab = (int) $labs[0][0];
        }
    }

    $dispositivos = array();
    if ($id_lab > 0) {
        $stmt = mysqli_prepare($con, "CALL proc_equipamentos_laboratorio(?);");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "i", $id_lab);
            mysqli_stmt_execute($stmt);
            $dadosdisp = mysqli_stmt_get_result($stmt);

            if ($dadosdisp) {
                while ($linha_disp = mysqli_fetch_array($dadosdisp, MYSQLI_NUM)) {
                    $dispositivos[] = array($linha_disp[0], $linha_disp[1] . " - " . $linha_disp[2]);
                }
                mysqli_free_result($dadosdisp);
            }
            mysqli_stmt_close($stmt);
        }
    }

    $id_usuario_sessao = (int) $_SESSION['id_user'];
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Registrar Problema - Argos</title>

    <link rel="stylesheet" href="../styles/argos.css">
</head>

<body>

    <?php cabecalho(2); ?>

    <main>
        <div class="topo-pagina">
            <h1>Relatar problema</h1>
            <a href="principal.php"><button type="button">&lt; Voltar</button></a>
        </div>

        <?php
            $descricao_anterior = "";
            $categoria_anterior = 0;
            if (isset($_SESSION['form_problema'])) {
                $descricao_anterior = $_SESSION['form_problema']['descricao'];
                $categoria_anterior = (int) $_SESSION['form_problema']['categoria'];
                unset($_SESSION['form_problema']);
            }

            if (isset($_SESSION['falha'])) {
                $mensagem_falha = "Falha ao registrar problema. Confira os campos e tente novamente.";
                if (is_string($_SESSION['falha'])) {
                    $mensagem_falha = $_SESSION['falha'];
                }
                echo "<p class='alerta alerta-erro'>" . htmlspecialchars($mensagem_falha, ENT_QUOTES, 'UTF-8') . "</p>";
                unset($_SESSION['falha']);
            }
        ?>

        <form action="problema.php" method="get">
            <h2>1. Onde está o problema?</h2>
            <p>
                <label for="sel_lab">Laboratório:</label><br>
                <select name="sel_lab" id="sel_lab" onchange="this.form.submit()">
                    <?php
                        foreach ($labs as $lab) {
                            $lab_id_seguro = (int) $lab[0];
                            $lab_nome_seguro = htmlspecialchars($lab[1], ENT_QUOTES, 'UTF-8');
                            $selected = "";
                            if ($lab_id_seguro === $id_lab) {
                                $selected = "selected";
                            }
                            echo "<option value='" . $lab_id_seguro . "' " . $selected . ">" . $lab_nome_seguro . "</option>";
                        }
                    ?>
                </select>
            </p>
        </form>

        <form action="../validacoes/valida_problema.php" method="post" enctype="multipart/form-data">
            <h2>2. O que aconteceu?</h2>
            <p>
                <label>Categoria:</label><br>
                <?php
                    foreach ($cats as $cat) {
                        $cat_id_seguro = (int) $cat[0];
                        $cat_nome_seguro = htmlspecialchars($cat[1], ENT_QUOTES, 'UTF-8');
                        $checked = ($cat_id_seguro === $categoria_anterior) ? "checked" : "";
                        echo "<label><input type='radio' name='rad_categoria' value='" . $cat_id_seguro . "' " . $checked . " required> " . $cat_nome_seguro . "</label> ";
                    }
                ?>
            </p>

            <p>
                <label for="sel_equipamento">Equipamento:</label><br>
                <select name="sel_equipamento" id="sel_equipamento" required>
                    <?php
                        if (count($dispositivos) === 0) {
                            echo "<option value=''>Nenhum equipamento neste laboratório</option>";
                        } else {
                            foreach ($dispositivos as $dispositivo) {
                                $disp_id_seguro = (int) $dispositivo[0];
                                $disp_nome_seguro = htmlspecialchars($dispositivo[1], ENT_QUOTES, 'UTF-8');
                                echo "<option value='" . $disp_id_seguro . "'>" . $disp_nome_seguro . "</option>";
                            }
                        }
                    ?>
                </select>
            </p>

            <p>
                <label for="txt_descricao">Descrição: <span class="dica-campo">até 1000 caracteres</span></label>
                <textarea id="txt_descricao" name="txt_descricao" maxlength="1000" placeholder="Ex.: o computador liga, mas a tela fica preta." required><?php echo htmlspecialchars($descricao_anterior, ENT_QUOTES, 'UTF-8'); ?></textarea>
            </p>

            <p>
                <label for="file_imagem">Foto do problema (opcional): <span class="dica-campo">JPG, PNG ou WEBP, até 2 MB</span></label>
                <input type="file" id="file_imagem" name="file_imagem" accept="image/jpeg,image/png,image/webp" onchange="previaImagem(this)">
                <span id="aviso-imagem" class="aviso-campo"></span>
                <img id="previa-imagem" class="previa-imagem" alt="Prévia da imagem escolhida" hidden>
                <button type="button" id="remover-imagem" onclick="removerImagem()" hidden>Remover imagem</button>
            </p>

            <input type="hidden" name="id_usuario" value="<?php echo $id_usuario_sessao; ?>">
            <input type="hidden" name="id_laboratorio" value="<?php echo $id_lab; ?>">

            <p>
                <input type="submit" value="Enviar chamado">
            </p>
        </form>
    </main>

    <?php rodape(); ?>

</body>
</html>