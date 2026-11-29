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
    $stmt = mysqli_prepare($con, "SELECT id_relato,DATA, descricao FROM tb_relatos WHERE fk_id_user = ?;");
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

    <h2>Seus Relatos de problemas:</h2>
    <table border="1">
        <tr>
            <th>Id_Relato</th>
            <th>Data</th>
            <th>Descritivo</th>
            <th>Status?</th>
        </tr>
        <?php if (empty($relatos)): ?>
            <tr>
                <td colspan="4">Nenhum relato cadastrado até o momento.</td>
            </tr>
        <?php else: ?>
            <?php foreach ($relatos as $relato): ?>
                <?php 
                    $dataFormatada = date('d/m/Y', strtotime($relato['DATA']));
                ?>
                <tr>
                    <td><?php echo $relato['id_relato']; ?></td>
                    <td><?php echo $dataFormatada; ?></td>
                    <td><?php echo $relato['descricao']?></td>
                    <td>status</td>
                    <td>
                        <a href="vizualizar_problema.php?id_relato=<?php echo $relato['id_relato']; ?>">
                            Visualizar
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </table>

    <p><a href="problema.php"><button type="button">Relatar Problema</button></a></p>

    <?php rodape(); ?>
</body>
</html>