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

    $dadosstatus = mysqli_query($con, "SELECT DISTINCT STATUS FROM tb_relatos_interacoes ORDER BY STATUS;");
    $lista_status = mysqli_fetch_all($dadosstatus);

    $dadosurg = mysqli_query($con, "SELECT DISTINCT urgencia FROM tb_relatos_interacoes ORDER BY urgencia;");
    $lista_urgencias = mysqli_fetch_all($dadosurg);

    $dadoslab = mysqli_query($con, "SELECT * FROM vw_laboratorios;");
    $labs = mysqli_fetch_all($dadoslab);

    $dadoscat = mysqli_query($con, "SELECT * FROM vw_categorias;");
    $cats = mysqli_fetch_all($dadoscat);

    $filtro_status    = !empty($_GET['sel_status']) ? $_GET['sel_status'] : null;
    $filtro_urgencia  = !empty($_GET['sel_urgencia']) ? $_GET['sel_urgencia'] : null;
    $filtro_data      = !empty($_GET['dat_data']) ? $_GET['dat_data'] : null;
    $filtro_lab       = !empty($_GET['sel_lab']) ? (int) $_GET['sel_lab'] : null;
    $filtro_categoria = !empty($_GET['sel_categoria']) ? (int) $_GET['sel_categoria'] : null;
    $filtro_ordem     = !empty($_GET['sel_ordem']) ? $_GET['sel_ordem'] : 'DESC';

    $relatos = [];
    $erro = "";
    $stmt = mysqli_prepare($con, "CALL proc_relatos_todos(?, ?, ?, ?, ?, ?);");
    mysqli_stmt_bind_param($stmt, "sssiis", $filtro_status, $filtro_urgencia, $filtro_data, $filtro_lab, $filtro_categoria, $filtro_ordem);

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
    <title>Todos os relatos - Argos</title>
    <link rel="stylesheet" href="../styles/geral_temporario_style.css">
</head>
<body>
    <?php cabecalho(1) ?>
    <h1>Todos os relatos:</h1>

    <p>
        <a href="gerencia_usuarios.php"><button>Gerenciar Usuarios</button></a>
        <a href="gerencia_laboratorios.php"><button>Gerenciar Laboratórios</button></a>
        <a href="relatorio.php"><button>Relatório mensal</button></a>
    </p>

    <form action="principal_admin_tecnico.php" method="get">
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

            Urgência:
            <select name="sel_urgencia">
                <option value="">Todas</option>
                <?php
                    foreach ($lista_urgencias as $urgencia) {
                        $selected = ($urgencia[0] == $filtro_urgencia) ? "selected" : "";
                        echo "<option value='{$urgencia[0]}' $selected>{$urgencia[0]}</option>";
                    }
                ?>
            </select>

            Laboratório:
            <select name="sel_lab">
                <option value="">Todos</option>
                <?php
                    foreach ($labs as $lab) {
                        $selected = ($lab[0] == $filtro_lab) ? "selected" : "";
                        echo "<option value='{$lab[0]}' $selected>{$lab[1]}</option>";
                    }
                ?>
            </select>

            Categoria:
            <select name="sel_categoria">
                <option value="">Todas</option>
                <?php
                    foreach ($cats as $cat) {
                        $selected = ($cat[0] == $filtro_categoria) ? "selected" : "";
                        echo "<option value='{$cat[0]}' $selected>{$cat[1]}</option>";
                    }
                ?>
            </select>
        </p>
        <p>
            Data:
            <input type="date" name="dat_data" value="<?php echo $filtro_data; ?>">

            Ordem:
            <select name="sel_ordem">
                <option value="DESC" <?php if ($filtro_ordem == 'DESC') echo "selected"; ?>>Mais recentes</option>
                <option value="ASC" <?php if ($filtro_ordem == 'ASC') echo "selected"; ?>>Mais antigos</option>
            </select>

            <input type="submit" value="Filtrar">
            <a href="principal_admin_tecnico.php">Limpar</a>
        </p>
    </form>

    <?php
        if ($erro != "") {
            echo "<p style='color: red;'>$erro</p>";
        }
    ?>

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
            <th></th>
        </tr>
        <?php if (empty($relatos)): ?>
            <tr>
                <td colspan="11">Nenhum relato encontrado.</td>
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
                    <td><a href="vizualizar_problema.php?id_relato=<?php echo $relato['id_relato']; ?>">Visualizar</a></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </table>

    <?php rodape() ?>
</body>
</html>
