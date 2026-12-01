<?php
    session_start();

    if (!isset($_SESSION['id_user'])) {
        header("Location: paginas/login.php");
    } else if ($_SESSION['nivel'] == 3) {
        header("Location: paginas/principal.php");
    } else {
        header("Location: paginas/principal_admin_tecnico.php");
    }
    exit();
?>
