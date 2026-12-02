<?php
    session_start();

    // Quem já está logado vai direto para a sua página.
    if (isset($_SESSION['id_user'], $_SESSION['nivel'])) {
        if ((int) $_SESSION['nivel'] === 3) {
            header("Location: paginas/principal.php");
        } else {
            header("Location: paginas/principal_admin_tecnico.php");
        }
        exit();
    }

    require_once("paginas/cabecalho-rodape.php");
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- O cabeçalho e o rodapé usam links relativos à pasta paginas/. -->
    <base href="paginas/">
    <title>Argos - Relato de problemas nos laboratórios</title>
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

        <section class="inicio">
            <h2>Como funciona</h2>
            <ol class="inicio-passos">
                <li><strong>O aluno relata.</strong> Escolhe o laboratório e o equipamento, descreve o problema e pode anexar uma foto.</li>
                <li><strong>O técnico resolve.</strong> Acompanha os chamados, define a prioridade e atualiza o status até a solução.</li>
                <li><strong>O administrador acompanha.</strong> Gerencia usuários, laboratórios e cadastros, e consulta os relatórios mensais.</li>
            </ol>
            <div class="inicio-acoes">
                <a href="login.php" class="botao">Entrar</a>
                <a href="cadastro.php" class="botao botao-secundario">Criar conta</a>
            </div>
        </section>
    </main>

    <?php rodape(); ?>
</body>
</html>
