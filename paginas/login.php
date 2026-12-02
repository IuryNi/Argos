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
    <link rel="stylesheet" href="../styles/argos.css">
</head>
<body>
    <?php cabecalho(2); ?>

    <main class="pagina-acesso">
        <section class="mito">
            <div class="mito-faixa"></div>
            <h1>ARGOS</h1>
            <p>Na mitologia grega, Argos Panoptes tinha cem olhos. Enquanto alguns dormiam, outros vigiavam, e nada escapava a ele.</p>
            <p>Aqui, cada aluno que relata um problema no laboratório se torna um desses olhos.</p>
            <p class="lema">Argos vê. O técnico resolve.</p>
        </section>

        <div class="acesso">
            <h2>Entrar</h2>

            <?php
                if (isset($_SESSION['falha'])) {
                    echo "<p class='alerta alerta-erro'>Usuário ou senha inválidos!</p>";
                    unset($_SESSION['falha']);
                }
            ?>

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

            <p>Não possui conta? <a href="cadastro.php">Cadastre-se</a></p>
        </div>
    </main>

    <?php rodape(); ?>
</body>
</html>