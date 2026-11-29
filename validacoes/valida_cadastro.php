<?php
    require_once("../conecta.php");

    session_start();
    $nome  = $_POST['txt_nome'];
    $email = $_POST['txt_email'];
    $curso = $_POST['curso'];
    $nivel = 3;
    
    // valida senha maior que 8 char
    $padrao = '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{8,}$/';
    $senha = $_POST['pas_senha'];
    if (!preg_match($padrao, $senha)) {
        $_SESSION['falha_senha'] = 1;
        header("location: ../paginas/cadastro.php");
        exit();
    }
    
    // tranforma senha em hash
    $hash = hash('sha256', $_POST['pas_senha'] . $_POST['txt_email']);

    // prepared statmant
    $stmt = mysqli_prepare($con, "INSERT INTO `tb_users` (`nome`, `email`, `senha`, `fk_id_curso`, `fk_id_nivel_user`) VALUES (?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "sssii", $nome, $email, $hash, $curso, $nivel);

    try {
        mysqli_stmt_execute($stmt);

        $_SESSION['id_user'] = mysqli_stmt_insert_id($stmt);
        $_SESSION['nome'] = $nome;
        $_SESSION['nivel'] = $nivel;
        header("Location: ../paginas/principal.php");
        exit();

    } catch (mysqli_sql_exception $e) {
        $_SESSION['falha'] = 1;
        header("location: ../paginas/cadastro.php");
    }
?>