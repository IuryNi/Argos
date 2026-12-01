<?php
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    require_once("../conecta.php");

    if (!isset($_SESSION['id_user'])) {
        header("Location: ../index.php");
        exit();
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $_SESSION['falha'] = 1;
        header("Location: ../paginas/problema.php");
        exit();
    }

    if (empty($_POST) && isset($_SERVER['CONTENT_LENGTH']) && (int) $_SERVER['CONTENT_LENGTH'] > 0) {
        $_SESSION['falha'] = "A imagem é grande demais. O limite é 2 MB.";
        header("Location: ../paginas/problema.php");
        exit();
    }

    $categoria   = isset($_POST['rad_categoria']) ? (int) $_POST['rad_categoria'] : 0;
    $equipamento = isset($_POST['sel_equipamento']) ? (int) $_POST['sel_equipamento'] : 0;
    $descricao   = isset($_POST['txt_descricao']) ? trim($_POST['txt_descricao']) : "";
    $usuario     = (int) $_SESSION['id_user'];

    $_SESSION['form_problema'] = array('descricao' => $descricao, 'categoria' => $categoria);

    $erro = "";
    if ($categoria <= 0) {
        $erro = "Escolha a categoria do problema.";
    } elseif ($equipamento <= 0) {
        $erro = "Escolha o equipamento com problema.";
    } elseif ($descricao === "") {
        $erro = "Descreva o problema.";
    } elseif (mb_strlen($descricao) > 1000) {
        $erro = "A descrição deve ter no máximo 1000 caracteres.";
    }

    if ($erro !== "") {
        $_SESSION['falha'] = $erro;
        header("Location: ../paginas/problema.php");
        exit();
    }

    $id_imagem = null;
    $caminhoCompleto = null;

    if (isset($_FILES['file_imagem']) && $_FILES['file_imagem']['error'] !== UPLOAD_ERR_NO_FILE) {
        $imagem = $_FILES['file_imagem'];
        $pastaDestino = '../imagens/imagens_relatos/';

        if ($imagem['error'] === UPLOAD_ERR_INI_SIZE || $imagem['error'] === UPLOAD_ERR_FORM_SIZE) {
            $_SESSION['falha'] = "A imagem deve ter no máximo 2 MB.";
            header("Location: ../paginas/problema.php");
            exit();
        }

        if ($imagem['error'] !== UPLOAD_ERR_OK) {
            $_SESSION['falha'] = "Não foi possível enviar a imagem. Tente novamente.";
            header("Location: ../paginas/problema.php");
            exit();
        }

        $extensao = strtolower(pathinfo($imagem['name'], PATHINFO_EXTENSION));
        $extensoesPermitidas = array('jpg', 'jpeg', 'png', 'gif', 'webp');

        if (!in_array($extensao, $extensoesPermitidas)) {
            $_SESSION['falha'] = "Formato de imagem não aceito. Use JPG, PNG ou WEBP.";
            header("Location: ../paginas/problema.php");
            exit();
        }

        $tipo_mime = mime_content_type($imagem['tmp_name']);
        $mimesPermitidos = array('image/jpeg', 'image/png', 'image/gif', 'image/webp');

        if (!in_array($tipo_mime, $mimesPermitidos)) {
            $_SESSION['falha'] = "O arquivo enviado não é uma imagem válida.";
            header("Location: ../paginas/problema.php");
            exit();
        }

        if (!is_dir($pastaDestino)) {
            mkdir($pastaDestino, 0755, true);
        }

        $novoNome = uniqid('img_') . '.' . $extensao;
        $caminhoCompleto = $pastaDestino . $novoNome;

        if (!move_uploaded_file($imagem['tmp_name'], $caminhoCompleto)) {
            $_SESSION['falha'] = "Não foi possível salvar a imagem. Tente novamente.";
            header("Location: ../paginas/problema.php");
            exit();
        }

        $stmti = mysqli_prepare($con, "INSERT INTO tb_imagens (caminho) VALUES (?)");
        if (!$stmti) {
            if (file_exists($caminhoCompleto)) {
                unlink($caminhoCompleto);
            }
            $_SESSION['falha'] = 1;
            header("Location: ../paginas/problema.php");
            exit();
        }

        mysqli_stmt_bind_param($stmti, "s", $caminhoCompleto);

        try {
            mysqli_stmt_execute($stmti);
            $id_imagem = mysqli_stmt_insert_id($stmti);
            mysqli_stmt_close($stmti);
        } catch (mysqli_sql_exception $e) {
            mysqli_stmt_close($stmti);
            if (file_exists($caminhoCompleto)) {
                unlink($caminhoCompleto);
            }
            $_SESSION['falha'] = "Não foi possível salvar a imagem. Tente novamente.";
            header("Location: ../paginas/problema.php");
            exit();
        }
    }

    date_default_timezone_set('America/Sao_Paulo');
    $data = date("Y-m-d H:i:s");

    $stmt = mysqli_prepare(
        $con,
        "INSERT INTO tb_relatos (descricao, DATA, fk_id_user, fk_id_equipamento, fk_id_categoria, fk_id_imagem) VALUES (?, ?, ?, ?, ?, ?)"
    );
    mysqli_stmt_bind_param($stmt, "ssiiii", $descricao, $data, $usuario, $equipamento, $categoria, $id_imagem);

    try {
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        unset($_SESSION['form_problema']);
        $_SESSION["sucesso"] = 1;
        header("Location: ../paginas/principal.php");
        exit();
    } catch (mysqli_sql_exception $e) {
        if ($stmt instanceof mysqli_stmt) {
            mysqli_stmt_close($stmt);
        }
        if ($caminhoCompleto !== null && file_exists($caminhoCompleto)) {
            unlink($caminhoCompleto);
        }
        $_SESSION['falha'] = "Não foi possível registrar o chamado. Tente novamente.";
        header("Location: ../paginas/problema.php");
        exit();
    }
?>