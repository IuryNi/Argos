<?php
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    require_once("../conecta.php");
    require_once("cabecalho-rodape.php");

    if (!isset($_SESSION['id_user']) || $_SESSION['nivel'] != 3) {
        header("Location: ../index.php");
        exit();
    }

    $id_usuario = (int) $_SESSION['id_user'];
    $primeiro_nome = "Visitante";

    if (isset($_SESSION['nome'])) {
        $nomes = explode(' ', trim($_SESSION['nome']));
        $primeiro_nome = ucfirst($nomes[0]);
    }

    $dadosstatus = mysqli_query($con, "SELECT DISTINCT STATUS FROM tb_relatos_interacoes ORDER BY STATUS;");
    $lista_status = mysqli_fetch_all($dadosstatus);

    $filtro_status = !empty($_GET['sel_status']) ? $_GET['sel_status'] : null;
    $filtro_data   = !empty($_GET['dat_data']) ? $_GET['dat_data'] : null;
    $filtro_ordem  = !empty($_GET['sel_ordem']) ? $_GET['sel_ordem'] : 'DESC';

    $relatos = [];
    $erro = "";
    $stmt = mysqli_prepare($con, "CALL proc_relatos_relator(?, ?, ?, ?);");
    mysqli_stmt_bind_param($stmt, "isss", $id_usuario, $filtro_status, $filtro_data, $filtro_ordem);

    try {
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);
        $relatos = mysqli_fetch_all($resultado, MYSQLI_ASSOC);
    } catch (mysqli_sql_exception $e) {
        $erro = mysqli_stmt_error($stmt);
    }
    mysqli_stmt_close($stmt);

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

    <form action="principal.php" method="get">
        <p>
            Status:
            <select name="sel_status">
                <option value="">Todos</option>
                <?php
                    foreach ($lista_status as $status) {
                        $selected = ($status[0] == $filtro_status) ? "selected" : "";
                        echo "<option value='{$status[0]}' $selected>{$status[0]}</option>";
                    }
                ?>
            </select>

            Data:
            <input type="date" name="dat_data" value="<?php echo $filtro_data; ?>">

            Ordem:
            <select name="sel_ordem">
                <option value="DESC" <?php if ($filtro_ordem == 'DESC') echo "selected"; ?>>Mais recentes</option>
                <option value="ASC" <?php if ($filtro_ordem == 'ASC') echo "selected"; ?>>Mais antigos</option>
            </select>

            <input type="submit" value="Filtrar">
            <a href="principal.php">Limpar</a>
        </p>
    </form>

    <?php
        if ($erro != "") {
            echo "<p style='color: red;'>$erro</p>";
        }
    ?>

    <?php if (count($relatos) > 0):?>
    <h2>Seus Relatos de problemas:</h2>

    <?php foreach ($relatos as $relato): ?>
        <div class="card-problema" style="border: 1px solid">

            <div class="card-topo">
                <h3>Problema #<?php echo $relato['id_relato']?> </h3>
                <span class="status"><?php echo $relato['status']?></span>
            </div>

            <div class="card-conteudo">
                <p><strong>Data de registro:</strong> <?php echo $relato['data']?></p>
                <p><strong>Laboratório:</strong> <?php echo $relato['laboratorio']?></p>
                <p><strong>Equipamento:</strong> <?php echo $relato['equipamento'] . " - " . $relato['identificacao']?></p>
                <p><strong>Categoria:</strong> <?php echo $relato['categoria']?></p>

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
    else: echo "<h2>Nenhum relato encontrado</h2>";
    endif;
    ?>

    <p><a href="problema.php"><button type="button">Relatar Problema</button></a></p>

    <?php rodape(); ?>
</body>
</html>