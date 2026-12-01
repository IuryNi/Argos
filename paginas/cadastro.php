<?php
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    require_once("cabecalho-rodape.php");
    require_once("../conecta.php");

    if (isset($_SESSION['id_user'])) {
        header("Location: ../index.php");
        exit();
    }

    $cursos = array();
    $sql_cursos = "SELECT * FROM vw_cursos";
    $resultado_cursos = mysqli_query($con, $sql_cursos);

    if ($resultado_cursos) {
        while ($linha_curso = mysqli_fetch_array($resultado_cursos, MYSQLI_NUM)) {
            $curso_item = array(
                'id'   => $linha_curso[0],
                'nome' => $linha_curso[1]
            );
            $cursos[] = $curso_item;
        }
        mysqli_free_result($resultado_cursos);
    }
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro - Argos</title>
    <link rel="stylesheet" href="../styles/geral_temporario_style.css">
</head>
<body>
    <?php cabecalho(2); ?>

    <main>
        <form method="post" action="../validacoes/valida_cadastro.php">
            <p>
                <label for="txt_nome">Nome Completo:</label>
                <input type="text" id="txt_nome" name="txt_nome" required>
            </p>
            <p>
                <label for="txt_email">Email:</label>
                <input type="email" id="txt_email" name="txt_email" autocomplete="email" required>
            </p>
            <p>
                <label for="pas_senha">Senha:</label>
                <input type="password" id="pas_senha" name="pas_senha" autocomplete="new-password" required>
            </p>

            <?php
                if (isset($_SESSION['falha_senha'])) {
                    echo "<p>Padrão de senha inválido. Deve conter:<br>MAIUSCULA, minúscula, char especial @#$ e 8 chars</p>";
                    unset($_SESSION['falha_senha']);
                }
            ?>

            <div>
                <p>Selecione um curso:</p>
                <?php
                    foreach ($cursos as $curso) {
                        $id_curso = (int) $curso['id'];
                        $nome_curso = htmlspecialchars($curso['nome'], ENT_QUOTES, 'UTF-8');
                        echo "<div>";
                        echo "<input type='radio' name='curso' id='curso_" . $id_curso . "' value='" . $id_curso . "' required>";
                        echo "<label for='curso_" . $id_curso . "'>" . $nome_curso . "</label>";
                        echo "</div>";
                    }
                ?>
            </div>

            <p><input type="submit" value="Registrar"></p>
        </form>

        <?php
            if (isset($_SESSION['falha'])) {
                echo "<p>Falha ao cadastrar usuário!</p>";
                unset($_SESSION['falha']);
            }
        ?>

        <p>Já possui conta? <a href="login.php">Clique aqui</a></p>
    </main>

    <?php rodape(); ?>
</body>
</html>