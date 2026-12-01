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

    $relatos = array();
    $sql_relatos = "SELECT r.id_relato, r.DATA, r.descricao, ri.STATUS
                    FROM tb_relatos AS r
                    LEFT JOIN tb_relatos_interacoes AS ri
                        ON r.fk_id_relato_interacao = ri.id_relato_interacao
                    WHERE r.fk_id_user = ?";

    $stmt = mysqli_prepare($con, $sql_relatos);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $id_usuario);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);

        if ($resultado) {
            while ($linha = mysqli_fetch_assoc($resultado)) {
                $status_texto = "Sem status";
                if (isset($linha['STATUS']) && $linha['STATUS'] !== null && trim($linha['STATUS']) !== "") {
                    $status_texto = $linha['STATUS'];
                }

                $item_relato = array(
                    'id_relato' => (int) $linha['id_relato'],
                    'DATA'      => $linha['DATA'],
                    'descricao' => $linha['descricao'],
                    'STATUS'    => $status_texto
                );
                $relatos[] = $item_relato;
            }
            mysqli_free_result($resultado);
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
    <link rel="stylesheet" href="../styles/geral_temporario_style.css">
</head>
<body>
    <?php
        cabecalho(1);

        if (isset($_SESSION['sucesso'])) {
            echo "<p style='color: green;'>Problema cadastrado com sucesso!</p>";
            unset($_SESSION['sucesso']);
        }
    ?>

    <main>
        <h1>Bem-vindo, <?php echo htmlspecialchars($primeiro_nome, ENT_QUOTES, 'UTF-8'); ?></h1>

        <?php if (count($relatos) > 0): ?>
            <h2>Seus relatos de problemas:</h2>

            <?php foreach ($relatos as $relato): ?>
                <?php
                    $id_relato_seguro  = (int) $relato['id_relato'];
                    $data_segura       = htmlspecialchars($relato['DATA'], ENT_QUOTES, 'UTF-8');
                    $descricao_segura  = nl2br(htmlspecialchars($relato['descricao'], ENT_QUOTES, 'UTF-8'));
                    $status_seguro     = htmlspecialchars($relato['STATUS'], ENT_QUOTES, 'UTF-8');
                ?>
                <div class="card-problema" style="border: 1px solid">
                    <div class="card-topo">
                        <h3>Problema #<?php echo $id_relato_seguro; ?></h3>
                        <span class="status"><?php echo $status_seguro; ?></span>
                    </div>

                    <div class="card-conteudo">
                        <p><strong>Data de registro:</strong> <?php echo $data_segura; ?></p>
                        <p><strong>Descrição:</strong></p>
                        <p><?php echo $descricao_segura; ?></p>
                    </div>

                    <div class="card-rodape">
                        <a href="visualizar_problema.php?id_relato=<?php echo $id_relato_seguro; ?>">
                            <button>Visualizar</button>
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <h2>Você não possui relatos</h2>
        <?php endif; ?>

        <p><a href="problema.php"><button type="button">Relatar Problema</button></a></p>
    </main>

    <?php rodape(); ?>
</body>
</html>