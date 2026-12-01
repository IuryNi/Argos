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

    $id_usuario = (int) $_SESSION['id_user'];
    $primeiro_nome = "Visitante";


    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['descritivo'])) {
        $descritivo = trim($_POST['descritivo']);
        
        if (!empty($descritivo)) {
            $stmt = mysqli_prepare($con, "INSERT INTO tb_laboratorios (descritivo) VALUES (?)");
            mysqli_stmt_bind_param($stmt, "s", $descritivo);
            mysqli_stmt_execute($stmt);

            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        }
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirmar_exclusao'])) {
        $res = $_POST['confirmar_exclusao'];

        if ($res === "Sim" && isset($_POST['id_lab'])) {
            $id_lab = (int) $_POST['id_lab'];
            
            $stmt = mysqli_prepare($con, "DELETE FROM tb_laboratorios WHERE id_laboratorio = ?");
            mysqli_stmt_bind_param($stmt, "i", $id_lab);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }

        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }

    $labs = mysqli_query($con,"SELECT * FROM vw_laboratorios;");
    $labs = mysqli_fetch_all($labs);

    $equipamentos = [];
    $ver_lab = isset($_GET['ver_lab']) ? (int) $_GET['ver_lab'] : 0;

    if ($ver_lab > 0) {
        $stmt = mysqli_prepare($con, "CALL proc_equipamentos_laboratorio(?);");
        mysqli_stmt_bind_param($stmt, "i", $ver_lab);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);
        $equipamentos = mysqli_fetch_all($resultado);
        mysqli_stmt_close($stmt);
    }
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerencia Laboratórios - Argos</title>
    <link rel="stylesheet" href="../styles/geral_temporario_style.css">
    <link rel="stylesheet" href="../styles/modal.css">
</head>
<body>
    <?php cabecalho(1);?>

    <h1>Gerenciar Laboratórios</h1>
    <p><a href="principal_admin_tecnico.php"><button type="button">< Voltar</button></a></p>

    <h2>Todos os laboratórios: </h2>
    <table border="1">
        <tr>
            <th>id_laboratorio</th>
            <th>Descritivo</th>
            <th>Gerenciar Dispositivos</th>
            <th>Excluir</th>
        </tr>
        <?php if (empty($labs)): ?>
            <tr>
                <td colspan="4">Nenhum laboratório cadastrado.</td>
            </tr>
        <?php else: ?>
            <?php foreach ($labs as $lab): ?>
                <tr>
                    <td><?php echo $lab[0]; ?></td>
                    <td><?php echo $lab[1]; ?></td>
                    <td>
                        <a href="?ver_lab=<?php echo $lab[0]; ?>">Visualizar dispositivos</a>
                    </td>
                    <td><a href="?id_lab=<?php echo $lab[0]; ?>&nome=<?php echo $lab[1]; ?>#modal-excluir-lab">Excluir</a></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </table>

    <p><a href="#modal-novo-lab"><button type="button">Adicionar novo laboratório</button></a></p>

    <?php if ($ver_lab > 0): ?>
        <h2>Dispositivos do laboratório #<?php echo $ver_lab; ?>:</h2>
        <table border="1">
            <tr>
                <th>id_equipamento</th>
                <th>Descritivo</th>
                <th>Identificação</th>
            </tr>
            <?php if (empty($equipamentos)): ?>
                <tr>
                    <td colspan="3">Nenhum dispositivo neste laboratório.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($equipamentos as $equipamento): ?>
                    <tr>
                        <td><?php echo $equipamento[0]; ?></td>
                        <td><?php echo $equipamento[1]; ?></td>
                        <td><?php echo $equipamento[2]; ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </table>
    <?php endif; ?>

    <div id="modal-novo-lab" class="modal-fundo">
        <div class="modal-janela">
            <h3>Novo Laboratório</h3>
            
            <form method="POST" action="">
                <div class="modal-campo">
                    <label for="descritivo">Descritivo do Laboratório:</label>
                    <input type="text" id="descritivo" name="descritivo" placeholder="Ex: Laboratório de Informática 1" required>
                </div>

                <button type="submit">Salvar</button>
                <a href="#"><button type="button">Cancelar</button></a>
            </form>
        </div>
    </div>

    <div id="modal-excluir-lab" class="modal-fundo">
        <div class="modal-janela">
            <h3>Excluir laboratório</h3>
            
            <form method="POST" action="<?php echo $_SERVER['PHP_SELF']; ?>">
                <div class="modal-campo">
                    <p>Deseja realmente excluir o laboratório <strong><?php echo htmlspecialchars($_GET['nome'] ?? ''); ?></strong>?</p>
                    
                    <input type="hidden" name="id_lab" value="<?php echo (int) ($_GET['id_lab'] ?? 0); ?>">                    
                    
                    <input type="submit" name="confirmar_exclusao" value="Sim">
                    <input type="submit" name="confirmar_exclusao" value="Não">
                </div>
            </form>
        </div>
    </div>

    <?php rodape(); ?>
</body>
</html>
