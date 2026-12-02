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

    $nome  = isset($_POST['txt_nome']) ? trim($_POST['txt_nome']) : "";
    $email = isset($_POST['txt_email']) ? strtolower(trim($_POST['txt_email'])) : "";
    $curso = isset($_POST['curso']) ? (int) $_POST['curso'] : 0;
    $nivel = 3;

    $_SESSION['form_cadastro'] = array('nome' => $nome, 'email' => $email, 'curso' => $curso);

    $erro = "";
    if ($nome === "" || $email === "" || empty($_POST['pas_senha']) || $curso <= 0) {
        $erro = "Preencha todos os campos e escolha um curso.";
    } elseif (mb_strlen($nome) > 100) {
        $erro = "O nome deve ter no máximo 100 caracteres.";
    } elseif (mb_strlen($email) > 150) {
        $erro = "O e-mail deve ter no máximo 150 caracteres.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erro = "Informe um e-mail válido.";
    }

    if ($erro === "") {
        $stmt_existe = mysqli_prepare($con, "SELECT COUNT(*) FROM tb_users WHERE email = ?");
        mysqli_stmt_bind_param($stmt_existe, "s", $email);
        mysqli_stmt_execute($stmt_existe);
        $existe = mysqli_fetch_all(mysqli_stmt_get_result($stmt_existe));
        mysqli_stmt_close($stmt_existe);

        if ((int) $existe[0][0] > 0) {
            $erro = "Este e-mail já está cadastrado. Tente entrar ou use outro e-mail.";
        }
    }

    if ($erro !== "") {
        $_SESSION['falha'] = $erro;
        header("location: ../paginas/cadastro.php");
        exit();
    }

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

        unset($_SESSION['form_cadastro']);
        $_SESSION['id_user'] = mysqli_stmt_insert_id($stmt);
        $_SESSION['nome']    = $nome;
        $_SESSION['nivel']   = $nivel;

        header("Location: ../paginas/principal.php");
        exit();
        
    } catch (mysqli_sql_exception $e) {
        $_SESSION['falha'] = "Não foi possível criar a conta. Tente novamente.";
        header("location: ../paginas/cadastro.php");
        exit();
    }
?>