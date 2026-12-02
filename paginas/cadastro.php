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
    <link rel="stylesheet" href="../styles/argos.css">
</head>
<body>
    <?php cabecalho(2); ?>

    <main class="pagina-acesso">
        <section class="mito">
            <div class="mito-faixa"></div>
            <h1>ARGOS</h1>
            <p>Crie sua conta e passe a ser um dos cem olhos de Argos: viu algo quebrado, relate.</p>
            <p class="lema">Argos vê. O técnico resolve.</p>
        </section>

        <div class="acesso">
            <h2>Criar conta</h2>

            <?php
                $nome_anterior = "";
                $email_anterior = "";
                $curso_anterior = 0;
                if (isset($_SESSION['form_cadastro'])) {
                    $nome_anterior = $_SESSION['form_cadastro']['nome'];
                    $email_anterior = $_SESSION['form_cadastro']['email'];
                    $curso_anterior = (int) $_SESSION['form_cadastro']['curso'];
                    unset($_SESSION['form_cadastro']);
                }

                if (isset($_SESSION['falha'])) {
                    $mensagem_falha = "Falha ao cadastrar usuário!";
                    if (is_string($_SESSION['falha'])) {
                        $mensagem_falha = $_SESSION['falha'];
                    }
                    echo "<p class='alerta alerta-erro'>" . htmlspecialchars($mensagem_falha, ENT_QUOTES, 'UTF-8') . "</p>";
                    unset($_SESSION['falha']);
                }
            ?>

            <form method="post" action="../validacoes/valida_cadastro.php">
                <p>
                    <label for="txt_nome">Nome Completo:</label>
                    <input type="text" id="txt_nome" name="txt_nome" maxlength="100" value="<?php echo htmlspecialchars($nome_anterior, ENT_QUOTES, 'UTF-8'); ?>" required>
                </p>
                <p>
                    <label for="txt_email">Email:</label>
                    <input type="email" id="txt_email" name="txt_email" autocomplete="email" maxlength="150" value="<?php echo htmlspecialchars($email_anterior, ENT_QUOTES, 'UTF-8'); ?>" required>
                </p>
                <p>
                    <label for="pas_senha">Senha:</label>
                    <input type="password" id="pas_senha" name="pas_senha" autocomplete="new-password" minlength="8" pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{8,}" title="Pelo menos 8 caracteres, com letra maiúscula, minúscula, número e caractere especial." required>
                    <span class="dica-campo">Mínimo de 8 caracteres, com maiúscula, minúscula, número e caractere especial.</span>
                </p>

                <?php
                    if (isset($_SESSION['falha_senha'])) {
                        echo "<p class='alerta alerta-erro'>Senha fraca. Use pelo menos 8 caracteres, com letra maiúscula, minúscula, número e um caractere especial (ex.: @ # $ !).</p>";
                        unset($_SESSION['falha_senha']);
                    }
                ?>

                <div>
                    <p>Selecione um curso:</p>
                    <?php
                        foreach ($cursos as $curso) {
                            $id_curso = (int) $curso['id'];
                            $nome_curso = htmlspecialchars($curso['nome'], ENT_QUOTES, 'UTF-8');
                            $checked = ($id_curso === $curso_anterior) ? "checked" : "";
                            echo "<label><input type='radio' name='curso' value='" . $id_curso . "' " . $checked . " required> " . $nome_curso . "</label>";
                        }
                    ?>
                </div>

                <p><input type="submit" value="Criar conta"></p>
            </form>

            <p>Já possui conta? <a href="login.php">Entrar</a></p>
        </div>
    </main>

    <?php rodape(); ?>
</body>
</html>