<?php
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    require_once("../conecta.php");
    require_once("funcoes_imagem.php");

    if (!isset($_SESSION['id_user']) || !isset($_SESSION['nivel'])) {
        header("Location: ../paginas/login.php");
        exit();
    }

    $nivel = (int) $_SESSION['nivel'];
    $id_usuario = (int) $_SESSION['id_user'];

    // Só o administrador e o próprio autor do chamado (nível 3) gerenciam a imagem.
    if ($nivel !== 1 && $nivel !== 3) {
        header("Location: ../paginas/principal_admin_tecnico.php");
        exit();
    }

    $pagina_lista = ($nivel === 3) ? "../paginas/principal.php" : "../paginas/principal_admin_tecnico.php";

    // O id vem na URL do formulário para não se perder se o upload passar do limite do servidor.
    $id_relato = isset($_GET['id_relato']) ? (int) $_GET['id_relato'] : 0;
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $id_relato <= 0) {
        header("Location: " . $pagina_lista);
        exit();
    }

    $voltar = "../paginas/visualizar_problema.php?id_relato=" . $id_relato;

    if (empty($_POST) && isset($_SERVER['CONTENT_LENGTH']) && (int) $_SERVER['CONTENT_LENGTH'] > 0) {
        $_SESSION['falha_imagem'] = "A imagem é grande demais. O limite é 2 MB.";
        header("Location: " . $voltar);
        exit();
    }

    // Busca o chamado e a imagem atual. Aluno só encontra chamado que ele mesmo abriu.
    $sql = "SELECT r.fk_id_user, r.fk_id_imagem, i.caminho
            FROM tb_relatos AS r
            LEFT JOIN tb_imagens AS i ON r.fk_id_imagem = i.id_imagem
            WHERE r.id_relato = ?";
    if ($nivel === 3) {
        $sql .= " AND r.fk_id_user = ?";
    }

    $encontrou = false;
    $id_imagem_atual = 0;
    $caminho_atual = "";

    $stmt = mysqli_prepare($con, $sql);
    if ($stmt) {
        if ($nivel === 3) {
            mysqli_stmt_bind_param($stmt, "ii", $id_relato, $id_usuario);
        } else {
            mysqli_stmt_bind_param($stmt, "i", $id_relato);
        }
        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_bind_result($stmt, $dono, $id_img, $caminho_img);
            if (mysqli_stmt_fetch($stmt)) {
                $encontrou = true;
                $id_imagem_atual = (int) $id_img;
                $caminho_atual = (string) $caminho_img;
            }
        }
        mysqli_stmt_close($stmt);
    }

    if (!$encontrou) {
        header("Location: " . $pagina_lista);
        exit();
    }

    $acao = isset($_POST['acao']) ? (string) $_POST['acao'] : "";

    if ($acao === "trocar") {
        if (!isset($_FILES['file_imagem']) || $_FILES['file_imagem']['error'] === UPLOAD_ERR_NO_FILE) {
            $_SESSION['falha_imagem'] = "Escolha uma imagem para enviar.";
            header("Location: " . $voltar);
            exit();
        }

        $envio = salvar_imagem_enviada($_FILES['file_imagem']);
        if ($envio['erro'] !== "") {
            $_SESSION['falha_imagem'] = $envio['erro'];
            header("Location: " . $voltar);
            exit();
        }

        $id_imagem_nova = registrar_imagem($con, $envio['caminho']);
        if ($id_imagem_nova <= 0) {
            apagar_arquivo_imagem($envio['caminho']);
            $_SESSION['falha_imagem'] = "Não foi possível salvar a imagem. Tente novamente.";
            header("Location: " . $voltar);
            exit();
        }

        $atualizou = false;
        $stmt_up = mysqli_prepare($con, "UPDATE tb_relatos SET fk_id_imagem = ? WHERE id_relato = ?");
        if ($stmt_up) {
            mysqli_stmt_bind_param($stmt_up, "ii", $id_imagem_nova, $id_relato);
            $atualizou = mysqli_stmt_execute($stmt_up);
            mysqli_stmt_close($stmt_up);
        }

        if (!$atualizou) {
            apagar_imagem($con, $id_imagem_nova, $envio['caminho']);
            $_SESSION['falha_imagem'] = "Não foi possível vincular a imagem ao chamado.";
            header("Location: " . $voltar);
            exit();
        }

        apagar_imagem($con, $id_imagem_atual, $caminho_atual);
        $_SESSION['sucesso_imagem'] = ($id_imagem_atual > 0) ? "Imagem trocada com sucesso." : "Imagem adicionada com sucesso.";
        header("Location: " . $voltar);
        exit();
    }

    if ($acao === "remover") {
        if ($id_imagem_atual <= 0) {
            header("Location: " . $voltar);
            exit();
        }

        $removeu = false;
        $stmt_null = mysqli_prepare($con, "UPDATE tb_relatos SET fk_id_imagem = NULL WHERE id_relato = ?");
        if ($stmt_null) {
            mysqli_stmt_bind_param($stmt_null, "i", $id_relato);
            $removeu = mysqli_stmt_execute($stmt_null);
            mysqli_stmt_close($stmt_null);
        }

        if (!$removeu) {
            $_SESSION['falha_imagem'] = "Não foi possível remover a imagem.";
            header("Location: " . $voltar);
            exit();
        }

        apagar_imagem($con, $id_imagem_atual, $caminho_atual);
        $_SESSION['sucesso_imagem'] = "Imagem removida.";
        header("Location: " . $voltar);
        exit();
    }

    header("Location: " . $voltar);
    exit();
?>
