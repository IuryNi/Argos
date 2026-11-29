<?php
    session_start();
    require_once("cabecalho-rodape.php");
    require_once("../conecta.php");

    $dadoslab = mysqli_query($con, "SELECT id_laboratorio, descritivo FROM tb_laboratorios;");
    $labs = mysqli_fetch_all($dadoslab, 2);

    $dadoscat = mysqli_query($con, "SELECT id_categoria, descritivo FROM tb_categorias;");
    $cats = mysqli_fetch_all($dadoscat, 2);

    if (isset($_POST['visualizar'])) {
        if (isset($_FILES['file_imagem']) && $_FILES['file_imagem']['error'] == 0) {

            $tipo = mime_content_type($_FILES['file_imagem']['tmp_name']);

            $tipos_permitidos = ['image/jpeg', 'image/png', 'image/webp'];

            if (in_array($tipo, $tipos_permitidos)) {
                $_SESSION['imagem_temp'] = base64_encode(
                    file_get_contents($_FILES['file_imagem']['tmp_name'])
                );

                $_SESSION['tipo_imagem'] = $tipo;
            }
        }
    }

    if (isset($_POST['remover_imagem'])) {
        unset($_SESSION['imagem_temp']);
        unset($_SESSION['tipo_imagem']);
    }

    if (isset($_GET['sel_lab']) && (int)$_GET['sel_lab'] > 0) {
        $id_lab = (int) $_GET['sel_lab'];
    } else {
        $id_lab = !empty($labs) ? (int)$labs[0][0] : 0;
    }

    $dispositivos = [];

    if ($id_lab > 0) {
        $stmt = mysqli_prepare($con, "SELECT id_equipamento, identificacao FROM tb_equipamentos WHERE fk_id_laboratorio = ?");
        mysqli_stmt_bind_param($stmt, "i", $id_lab);
        mysqli_stmt_execute($stmt);

        $dadosdisp = mysqli_stmt_get_result($stmt);
        $dispositivos = mysqli_fetch_all($dadosdisp, MYSQLI_NUM);

        mysqli_stmt_close($stmt);
    }
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Registrar Problema - Argos</title>

    <link rel="stylesheet" href="../styles/geral_temporario_style.css">
</head>

<body>

    <?php cabecalho(2); ?>

    <?php
        if (isset($_SESSION['falha'])) {
            echo "<p style='color: red;'>Falha ao cadastrar Problema!!</p>";
            unset($_SESSION['falha']);
        }
    ?>

    <p>
        <a href="principal.php">
            <button type="button">< Voltar</button>
        </a>
    </p>

    <form action="problema.php" method="get">
        <p>
            Selecione o laboratório: <br>
            <select name="sel_lab">
                <?php
                    foreach ($labs as $lab) {
                        $selected = ($lab[0] == $id_lab) ? "selected" : "";
                        echo "<option value='{$lab[0]}' $selected>{$lab[1]}</option>";
                    }
                ?>
            </select>

            <input type="submit" value="Pesquisar">
        </p>
    </form>

    <form action="../validacoes/valida_problema.php" method="post" enctype="multipart/form-data">
        <p>
            Selecione a categoria do problema:<br>
            <?php
                foreach ($cats as $cat) {
                    echo "<label><input type='radio' name='rad_categoria' value='{$cat[0]}' required> {$cat[1]}</label> ";
                }
            ?>
        </p>

        <p>
            Selecione o equipamento: <br>
            <select name="sel_equipamento" required>
                <option value="-1">Outro</option>
                <?php
                    if (empty($dispositivos)) {
                        echo "<option value=''>Nenhum equipamento neste laboratório</option>";
                    } else {
                        foreach ($dispositivos as $dispositivo) {
                            echo "<option value='{$dispositivo[0]}'>{$dispositivo[1]}</option>";
                        }
                    }
                ?>
            </select>
        </p>

        <p>
            Descrição:<br>
            <input type="text" name="txt_descricao" placeholder="Descreva o problema" required>
        </p>

        <p>Selecione uma imagem do Problema (opcional):</p>
        <input type="file" name="file_imagem" accept="image/jpeg,image/png,image/webp">

        <input type="hidden" name="id_usuario" value="<?php echo $_SESSION['id_user'] ?? 0; ?>">
        <input type="hidden" name="id_laboratorio" value="<?php echo $id_lab; ?>">

        <p>
            <input type="submit" value="Registrar problema">
        </p>
    </form>

    <p><?php rodape(); ?></p>
    
</body>
</html>