<?php
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    require_once("../conecta.php");
    require_once("cabecalho-rodape.php");

    if (!isset($_SESSION['id_user']) || $_SESSION['nivel'] == 3) {
        header("Location: ../index.php");
        exit();
    }

    $meses = ["Janeiro", "Fevereiro", "Março", "Abril", "Maio", "Junho",
              "Julho", "Agosto", "Setembro", "Outubro", "Novembro", "Dezembro"];

    $mes = !empty($_GET['sel_mes']) ? (int) $_GET['sel_mes'] : (int) date("n");
    $ano = !empty($_GET['num_ano']) ? (int) $_GET['num_ano'] : (int) date("Y");

    $estatisticas = [];
    $relatos = [];
    $erro = "";

    $stmt = mysqli_prepare($con, "CALL proc_estatisticas_mensal(?, ?);");
    mysqli_stmt_bind_param($stmt, "ii", $mes, $ano);
    try {
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);
        $estatisticas = mysqli_fetch_all($resultado, MYSQLI_ASSOC);
        $estatisticas = $estatisticas[0];
    } catch (mysqli_sql_exception $e) {
        $erro = mysqli_stmt_error($stmt);
    }
    mysqli_stmt_close($stmt);

    if ($erro == "") {
        $stmt = mysqli_prepare($con, "CALL proc_relatorio_mensal(?, ?);");
        mysqli_stmt_bind_param($stmt, "ii", $mes, $ano);
        try {
            mysqli_stmt_execute($stmt);
            $resultado = mysqli_stmt_get_result($stmt);
            $relatos = mysqli_fetch_all($resultado, MYSQLI_ASSOC);
        } catch (mysqli_sql_exception $e) {
            $erro = mysqli_stmt_error($stmt);
        }
        mysqli_stmt_close($stmt);
    }
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatório mensal - Argos</title>
    <link rel="stylesheet" href="../styles/geral_temporario_style.css">
</head>
<body>
    <?php cabecalho(1) ?>
    <h1>Relatório mensal</h1>
    <p><a href="principal_admin_tecnico.php"><button type="button">< Voltar</button></a></p>

    <form action="relatorio.php" method="get">
        <p>
            Mês:
            <select name="sel_mes">
                <?php
                    for ($i = 1; $i <= 12; $i++) {
                        $selected = ($i == $mes) ? "selected" : "";
                        echo "<option value='$i' $selected>{$meses[$i - 1]}</option>";
                    }
                ?>
            </select>

            Ano:
            <input type="number" name="num_ano" value="<?php echo $ano; ?>">

            <input type="submit" value="Gerar">
        </p>
    </form>

    <?php
        if ($erro != "") {
            echo "<p style='color: red;'>$erro</p>";
        }
    ?>

    <?php if (!empty($estatisticas)): ?>
        <h2>Resumo de <?php echo $meses[$mes - 1] . "/" . $ano; ?></h2>
        <p><strong>Quantidade de relatos:</strong> <?php echo $estatisticas['qtd_relatos']; ?></p>
        <p><strong>Relatos resolvidos:</strong> <?php echo $estatisticas['qtd_resolvidos']; ?></p>
        <p><strong>Laboratório com mais relatos:</strong> <?php echo $estatisticas['laboratorio_mais_relatos'] ?? "-"; ?></p>
        <p><strong>Categoria com mais relatos:</strong> <?php echo $estatisticas['categoria_mais_relatos'] ?? "-"; ?></p>
    <?php endif; ?>

    <h2>Relatos do mês</h2>
    <table border="1">
        <tr>
            <th>ID</th>
            <th>Data</th>
            <th>Descrição</th>
            <th>Status</th>
            <th>Urgência</th>
            <th>Laboratório</th>
            <th>Equipamento</th>
            <th>Categoria</th>
            <th>Relator</th>
            <th>Curso</th>
        </tr>
        <?php if (empty($relatos)): ?>
            <tr>
                <td colspan="10">Nenhum relato neste mês.</td>
            </tr>
        <?php else: ?>
            <?php foreach ($relatos as $relato): ?>
                <tr>
                    <td><?php echo $relato['id_relato']; ?></td>
                    <td><?php echo $relato['data']; ?></td>
                    <td><?php echo $relato['descricao']; ?></td>
                    <td><?php echo $relato['status']; ?></td>
                    <td><?php echo $relato['urgencia']; ?></td>
                    <td><?php echo $relato['laboratorio']; ?></td>
                    <td><?php echo $relato['equipamento'] . " - " . $relato['identificacao']; ?></td>
                    <td><?php echo $relato['categoria']; ?></td>
                    <td><?php echo $relato['nome_relator']; ?></td>
                    <td><?php echo $relato['curso_relator']; ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </table>

    <?php rodape() ?>
</body>
</html>
