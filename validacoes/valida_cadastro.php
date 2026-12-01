<?php
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    require_once("../conecta.php");

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $_SESSION['falha'] = 1;
        header("location: ../paginas/cadastro.php");
        exit();
    }

    if (
        empty($_POST['txt_nome']) ||
        empty($_POST['txt_email']) ||
        empty($_POST['pas_senha']) ||
        empty($_POST['curso'])
    ) {
        $_SESSION['falha'] = 1;
        header("location: ../paginas/cadastro.php");
        exit();
    }

    $nome  = trim($_POST['txt_nome']);
    $email = strtolower(trim($_POST['txt_email']));
    $curso = (int) $_POST['curso'];
    $nivel = 3;

    $padrao = '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{8,}$/';
    $senha  = $_POST['pas_senha'];
    if (!preg_match($padrao, $senha)) {
        $_SESSION['falha_senha'] = 1;
        header("location: ../paginas/cadastro.php");
        exit();
    }

    $hash = hash('sha256', $senha . $email);

    $stmt = mysqli_prepare(
        $con,
        "INSERT INTO `tb_users` (`nome`, `email`, `senha`, `fk_id_curso`, `fk_id_nivel_user`) VALUES (?, ?, ?, ?, ?)"
    );
    mysqli_stmt_bind_param($stmt, "sssii", $nome, $email, $hash, $curso, $nivel);

    try {
        mysqli_stmt_execute($stmt);
        session_regenerate_id(true);

        $_SESSION['id_user'] = mysqli_stmt_insert_id($stmt);
        $_SESSION['nome']    = $nome;
        $_SESSION['nivel']   = $nivel;

        header("Location: ../paginas/principal.php");
        exit();
        
    } catch (mysqli_sql_exception $e) {
        $_SESSION['falha'] = 1;
        header("location: ../paginas/cadastro.php");
        exit();
    }
?>