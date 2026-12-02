<?php
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    require_once("../conecta.php");
    require_once("funcoes_imagem.php");

    if (!isset($_SESSION['id_user'])) {
        header("Location: ../index.php");
        exit();
    }

    $voltar = "../paginas/problema.php";
    if (isset($_POST['id_laboratorio']) && (int) $_POST['id_laboratorio'] > 0) {
        $voltar .= "?sel_lab=" . (int) $_POST['id_laboratorio'];
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $_SESSION['falha'] = 1;
        header("Location: " . $voltar);
        exit();
    }

    if (empty($_POST) && isset($_SERVER['CONTENT_LENGTH']) && (int) $_SERVER['CONTENT_LENGTH'] > 0) {
        $_SESSION['falha'] = "A imagem é grande demais. O limite é 2 MB.";
        header("Location: " . $voltar);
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
        header("Location: " . $voltar);
        exit();
    }

    $id_imagem = null;
    $caminhoCompleto = null;

    if (isset($_FILES['file_imagem']) && $_FILES['file_imagem']['error'] !== UPLOAD_ERR_NO_FILE) {
        $envio = salvar_imagem_enviada($_FILES['file_imagem']);
        if ($envio['erro'] !== "") {
            $_SESSION['falha'] = $envio['erro'];
            header("Location: " . $voltar);
            exit();
        }

        $caminhoCompleto = $envio['caminho'];
        $id_imagem = registrar_imagem($con, $caminhoCompleto);
        if ($id_imagem <= 0) {
            apagar_arquivo_imagem($caminhoCompleto);
            $_SESSION['falha'] = "Não foi possível salvar a imagem. Tente novamente.";
            header("Location: " . $voltar);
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
        if ($caminhoCompleto !== null) {
            apagar_imagem($con, $id_imagem, $caminhoCompleto);
        }
        $_SESSION['falha'] = "Não foi possível registrar o chamado. Tente novamente.";
        header("Location: " . $voltar);
        exit();
    }
?>