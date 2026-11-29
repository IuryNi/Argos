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

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['rad_nivel'])) {
        $novo_nivel = (int) $_POST['rad_nivel'];
        $id_user = (int) $_POST['id_user'];
        
        if (!empty($novo_nivel)) {
            $stmt = mysqli_prepare($con, "UPDATE tb_users SET fk_id_nivel_user = ? WHERE id_user = ?;");
            mysqli_stmt_bind_param($stmt, "ii", $novo_nivel,$id_user);
            mysqli_stmt_execute($stmt);

            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        }
    }

    // temporario
    $query = "
    SELECT u.id_user,
        u.nome,
        u.email,
        c.descritivo,
        n.descritivo
    FROM tb_users AS u
    INNER JOIN tb_cursos AS c
    ON fk_id_curso=id_curso
    INNER JOIN tb_nivel_users AS n
    ON fk_id_nivel_user=id_nivel_user;
    ";
    $users = mysqli_query($con, $query);
    $users = mysqli_fetch_all($users);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerencia Usuários - Argos</title>
    <link rel="stylesheet" href="../styles/geral_temporario_style.css">
    <link rel="stylesheet" href="../styles/modal.css">
</head>
<body>
    <?php cabecalho(1);?>

    <h1>Gerenciar Usuários</h1>
    <p><a href="principal_admin_tecnico.php"><button type="button">< Voltar</button></a></p>

    <h2>Todos os usuários: </h2>
    <table border="1">
        <tr>
            <th>id_usuario</th>
            <th>Nome</th>
            <th>Email</th>
            <th>Curso</th>
            <th>Nivel de usuario</th>
        </tr>
        <?php if (empty($users)): ?>
            <tr>
                <td colspan="5">Nenhum Usuário cadastrado.</td>
            </tr>
        <?php else: ?>
            <?php foreach ($users as $user):?>
                <tr>
                    <td><?php echo $user[0]; ?></td>
                    <td><?php echo $user[1]; ?></td>
                    <td><?php echo $user[2]; ?></td>
                    <td><?php echo $user[3]; ?></td>

                    <td><a href="?id_user=<?php echo $user[0]; ?>&nome=<?php echo urlencode($user[1]); ?>#modal-editar-nivel-user"><?php echo $user[4]; ?></a></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </table>

    <div id="modal-editar-nivel-user" class="modal-fundo">
        <div class="modal-janela">
            <h3>Editar nível de usuário</h3>
            
            <form method="POST" action="<?php echo $_SERVER['PHP_SELF']; ?>">
                <div class="modal-campo">
                    <p>Selecione o nível do usuário <strong><?php echo htmlspecialchars($_GET['nome'] ?? ''); ?></strong>:</p>
                    
                    <label><input type="radio" name="rad_nivel" value="1" required> Administrador</label>
                    <label><input type="radio" name="rad_nivel" value="2"> Técnico</label>
                    <label><input type="radio" name="rad_nivel" value="3"> Solicitante</label>
                    
                    <input type="hidden" name="id_user" value="<?php echo (int) ($_GET['id_user'] ?? 0); ?>">

                    <br>
                    <button type="submit">Salvar</button>
                    <a href="<?php echo $_SERVER['PHP_SELF']; ?>"><button type="button">Cancelar</button></a>
                </div>
            </form>
        </div>
    </div>

    <?php rodape(); ?>
</body>
</html>