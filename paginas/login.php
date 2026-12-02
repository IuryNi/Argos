<?php
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    require_once("cabecalho-rodape.php");

    if (isset($_SESSION['id_user'])) {
        header("Location: ../index.php");
        exit();
    }
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Argos</title>
    <link rel="stylesheet" href="../styles/geral_temporario_style.css">
</head>
<body>
    <?php cabecalho(2); ?>

    <main>
        <form method="post" action="../validacoes/valida_login.php">
            <p>
                <label for="txt_email">Email:</label>
                <input type="email" id="txt_email" name="txt_email" autocomplete="email" required>
            </p>
            <p>
                <label for="pas_senha">Senha:</label>
                <input type="password" id="pas_senha" name="pas_senha" autocomplete="current-password" required>
            </p>
            <p><input type="submit" value="Entrar"></p>
        </form>

        <?php
            if (isset($_SESSION['falha'])) {
                echo "<p>Usuário ou senha inválidos!</p>";
                unset($_SESSION['falha']);
            }
        ?>

        <p>Não possui conta? <a href="cadastro.php">Clique aqui</a></p>
    </main>

    <?php rodape(); ?>
</body>
</html>