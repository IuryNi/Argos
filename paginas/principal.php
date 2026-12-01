<?php
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    require_once("../conecta.php");
    require_once("cabecalho-rodape.php");

    if (!isset($_SESSION['id_user'])) {
        header("Location: ../index.php");
        exit();
    }

    if (isset($_SESSION['nivel'])) {
        $nivel_sessao = (int) $_SESSION['nivel'];
        if ($nivel_sessao === 1 || $nivel_sessao === 2) {
            header("Location: principal_admin_tecnico.php");
            exit();
        }
        if ($nivel_sessao !== 3) {
            header("Location: login.php");
            exit();
        }
    } else {
        header("Location: login.php");
        exit();
    }

    $id_usuario = (int) $_SESSION['id_user'];
    $primeiro_nome = "Visitante";

    if (isset($_SESSION['nome']) && trim($_SESSION['nome']) !== "") {
        $nomes = explode(' ', trim($_SESSION['nome']));
        $primeiro_nome = ucfirst(strtolower($nomes[0]));
    }

    $dadosstatus = mysqli_query($con, "SELECT DISTINCT STATUS FROM tb_relatos_interacoes ORDER BY STATUS;");
    $lista_status = mysqli_fetch_all($dadosstatus);

    $filtro_status = !empty($_GET['sel_status']) ? $_GET['sel_status'] : null;
    $filtro_data   = !empty($_GET['dat_data']) ? $_GET['dat_data'] : null;
    $filtro_ordem  = !empty($_GET['sel_ordem']) ? $_GET['sel_ordem'] : 'DESC';

    $relatos = array();
    $erro = "";
    $stmt = mysqli_prepare($con, "CALL proc_relatos_relator(?, ?, ?, ?);");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "isss", $id_usuario, $filtro_status, $filtro_data, $filtro_ordem);

        try {
            mysqli_stmt_execute($stmt);
            $resultado = mysqli_stmt_get_result($stmt);

            if ($resultado) {
                while ($linha = mysqli_fetch_assoc($resultado)) {
                    $status_texto = "Sem status";
                    if (isset($linha['status']) && $linha['status'] !== null && trim($linha['status']) !== "") {
                        $status_texto = $linha['status'];
                    }

                    $item_relato = array(
                        'id_relato'   => (int) $linha['id_relato'],
                        'DATA'        => $linha['data'],
                        'descricao'   => $linha['descricao'],
                        'STATUS'      => $status_texto,
                        'laboratorio' => $linha['laboratorio'],
                        'equipamento' => $linha['equipamento'] . " - " . $linha['identificacao'],
                        'categoria'   => $linha['categoria']
                    );
                    $relatos[] = $item_relato;
                }
                mysqli_free_result($resultado);
            }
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
    <title>Principal - Argos</title>
    <link rel="stylesheet" href="../styles/argos.css">
</head>
<body>
    <?php cabecalho(1); ?>

    <main>
        <div class="topo-pagina">
            <div>
                <h1>Olá, <?php echo htmlspecialchars($primeiro_nome, ENT_QUOTES, 'UTF-8'); ?></h1>
                <p class="texto-suave">Cada problema que você relata é um dos olhos de Argos.</p>
            </div>
            <a href="problema.php" class="botao">Relatar problema</a>
        </div>

        <?php
            if (isset($_SESSION['sucesso'])) {
                echo "<p class='alerta alerta-sucesso'>Problema cadastrado com sucesso!</p>";
                unset($_SESSION['sucesso']);
            }
        ?>

        <form action="principal.php" method="get" class="filtros">
            <label>
                Status
                <select name="sel_status">
                    <option value="">Todos</option>
                    <?php
                        foreach ($lista_status as $status) {
                            $selected = ($status[0] == $filtro_status) ? "selected" : "";
                            echo "<option value='{$status[0]}' $selected>{$status[0]}</option>";
                        }
                    ?>
                </select>
            </label>

            <label>
                Data
                <input type="date" name="dat_data" value="<?php echo htmlspecialchars((string) $filtro_data, ENT_QUOTES, 'UTF-8'); ?>">
            </label>

            <label>
                Ordem
                <select name="sel_ordem">
                    <option value="DESC" <?php if ($filtro_ordem == 'DESC') echo "selected"; ?>>Mais recentes</option>
                    <option value="ASC" <?php if ($filtro_ordem == 'ASC') echo "selected"; ?>>Mais antigos</option>
                </select>
            </label>

            <div class="acoes">
                <input type="submit" value="Filtrar">
                <a href="principal.php" class="botao botao-secundario">Limpar</a>
            </div>
        </form>

        <?php
            if ($erro != "") {
                echo "<p class='alerta alerta-erro'>" . htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') . "</p>";
            }
        ?>

        <?php if (count($relatos) > 0): ?>
            <h2>Meus chamados</h2>

            <ul class="registro">
                <?php foreach ($relatos as $relato): ?>
                    <?php
                        $id_relato_seguro  = (int) $relato['id_relato'];
                        $data_segura       = date('d/m/Y H:i', strtotime($relato['DATA']));
                        $descricao_segura  = htmlspecialchars($relato['descricao'], ENT_QUOTES, 'UTF-8');
                    ?>
                    <li>
                        <div>
                            <span class="numero-chamado">Nº <?php echo $id_relato_seguro; ?></span>
                            <?php echo etiqueta($relato['STATUS']); ?>
                        </div>
                        <div>
                            <p class="descricao-chamado"><?php echo $descricao_segura; ?></p>
                            <p class="meta">
                                <?php echo htmlspecialchars($relato['laboratorio'], ENT_QUOTES, 'UTF-8'); ?>
                                &middot; <?php echo htmlspecialchars($relato['equipamento'], ENT_QUOTES, 'UTF-8'); ?>
                                &middot; <?php echo htmlspecialchars($relato['categoria'], ENT_QUOTES, 'UTF-8'); ?>
                                &middot; <?php echo $data_segura; ?>
                            </p>
                        </div>
                        <a href="visualizar_problema.php?id_relato=<?php echo $id_relato_seguro; ?>" class="botao botao-secundario">Ver chamado</a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <div class="vazio">
                <p>Nenhum chamado por aqui. Viu algo quebrado no laboratório?</p>
                <a href="problema.php" class="botao">Relatar problema</a>
            </div>
        <?php endif; ?>
    </main>

    <?php rodape(); ?>
</body>
</html>