<?php
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    require_once("../conecta.php");
    require_once("cabecalho-rodape.php");

    if (!isset($_SESSION['id_user'])) {
        header("Location: ../index.php");
        exit();
    }

    $id_usuario = (int) $_SESSION['id_user'];
    $primeiro_nome = "Visitante";

    if (isset($_SESSION['nome'])) {
        $nomes = explode(' ', trim($_SESSION['nome']));
        $primeiro_nome = ucfirst($nomes[0]);
    }

    // temporario
    $relatos = [];
    $stmt = mysqli_prepare($con, "SELECT r.id_relato,r.DATA, r.descricao,ri.STATUS FROM tb_relatos AS r LEFT JOIN tb_relatos_interacoes AS ri ON r.fk_id_relato_interacao=ri.id_relato_interacao WHERE fk_id_user = ?;");
    mysqli_stmt_bind_param($stmt, "i", $id_usuario);
    mysqli_stmt_execute($stmt);
    $resultado = mysqli_stmt_get_result($stmt);
    $relatos = mysqli_fetch_all($resultado, MYSQLI_ASSOC); 

?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Principal - Argos</title>
    <link rel="stylesheet" href="../styles/geral_temporario_style.css">
</head>
<body>
    <?php cabecalho(1);
        if (isset($_SESSION['sucesso'])) {
            echo "<p style='color: green;'>Problema cadastrado com sucesso!</p>";
            unset($_SESSION['sucesso']);
        }
    ?>
    
    <h1>Bem Vindo, <?php echo $primeiro_nome; ?></h1>

    <?php if (count($relatos) > 0):?>
    <h2>Seus Relatos de problemas:</h2>

    <?php foreach ($relatos as $relato): ?>
        <div class="card-problema" style="border: 1px solid">

            <div class="card-topo">
                <h3>Problema #<?php echo $relato['id_relato']?> </h3>
                <span class="status"><?php echo $relato['STATUS']?></span>
            </div>

            <div class="card-conteudo">
                <p><strong>Data de registro:</strong> <?php echo $relato['DATA']?></p>

                <p><strong>Descrição:</strong></p>
                <p><?php echo $relato['descricao']?></p>

            </div>
            <div class="card-rodape">
                <a href="vizualizar_problema.php?id_relato=<?php echo $relato['id_relato']; ?>">
                    Visualizar
                </a>
            </div>

        </div>
        
    <?php 
    endforeach; 
    else: echo "<h1>Você não possui relatos</h1>";
    endif;
    ?>

    <p><a href="problema.php"><button type="button">Relatar Problema</button></a></p>

    <?php rodape(); ?>
</body>
</html>