<?php
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    require_once("../conecta.php");

    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['txt_email']) || empty($_POST['pas_senha'])) {
        $_SESSION['falha'] = 1;
        header('Location: ../paginas/login.php');
        exit;
    }

    $email = strtolower(trim($_POST['txt_email']));
    $senha = $_POST['pas_senha'];
    $hash  = hash('sha256', $senha . $email);

    $stmt = mysqli_prepare($con, "SELECT id_user, nome, senha, fk_id_nivel_user FROM tb_users WHERE email = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = $result ? mysqli_fetch_assoc($result) : null;

    if ($user && hash_equals($user['senha'], $hash)) {
        session_regenerate_id(true);
        $_SESSION['id_user'] = $user['id_user'];
        $_SESSION['nome']    = $user['nome'];
        $_SESSION['nivel']   = (int) $user['fk_id_nivel_user'];

        if ($_SESSION['nivel'] === 1 || $_SESSION['nivel'] === 2) {
            header('Location: ../paginas/principal_admin_tecnico.php');
        } else {
            header('Location: ../paginas/principal.php');
        }
        exit;
    }

    $_SESSION['falha'] = 1;
    header('Location: ../paginas/login.php');
    exit;
?>