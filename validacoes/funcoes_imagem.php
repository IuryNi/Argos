<?php
    /*
     * Funções de imagem dos chamados (upload, cadastro e remoção).
     * Usadas por valida_problema.php (novo chamado) e valida_imagem.php (trocar/remover foto).
     *
     * O caminho salvo no banco é relativo às pastas paginas/ e validacoes/
     * (ex.: ../imagens/imagens_relatos/img_123.jpg), por isso o arquivo é
     * acessado no disco com __DIR__ . "/" . $caminho.
     */

    define("IMAGEM_TAMANHO_MAXIMO", 2 * 1024 * 1024);
    define("IMAGEM_PASTA", "../imagens/imagens_relatos/");

    /*
     * Confere o arquivo enviado e salva na pasta de imagens.
     * Retorna array('caminho' => string, 'erro' => string). Se 'erro' vier preenchido, nada foi salvo.
     */
    function salvar_imagem_enviada(array $arquivo){
        $resultado = array("caminho" => "", "erro" => "");

        if ($arquivo['error'] === UPLOAD_ERR_INI_SIZE || $arquivo['error'] === UPLOAD_ERR_FORM_SIZE
            || ($arquivo['error'] === UPLOAD_ERR_OK && $arquivo['size'] > IMAGEM_TAMANHO_MAXIMO)) {
            $resultado['erro'] = "A imagem deve ter no máximo 2 MB.";
            return $resultado;
        }

        if ($arquivo['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($arquivo['tmp_name'])) {
            $resultado['erro'] = "Não foi possível enviar a imagem. Tente novamente.";
            return $resultado;
        }

        // A extensão vem do conteúdo real do arquivo, não do nome que o usuário mandou.
        $extensoes_por_tipo = array(
            "image/jpeg" => "jpg",
            "image/png"  => "png",
            "image/webp" => "webp"
        );
        $tipo = mime_content_type($arquivo['tmp_name']);
        if (!isset($extensoes_por_tipo[$tipo])) {
            $resultado['erro'] = "Formato de imagem não aceito. Use JPG, PNG ou WEBP.";
            return $resultado;
        }

        $pasta_disco = __DIR__ . "/" . IMAGEM_PASTA;
        if (!is_dir($pasta_disco)) {
            mkdir($pasta_disco, 0755, true);
        }

        $nome_arquivo = uniqid("img_") . "." . $extensoes_por_tipo[$tipo];
        if (!move_uploaded_file($arquivo['tmp_name'], $pasta_disco . $nome_arquivo)) {
            $resultado['erro'] = "Não foi possível salvar a imagem. Tente novamente.";
            return $resultado;
        }

        $resultado['caminho'] = IMAGEM_PASTA . $nome_arquivo;
        return $resultado;
    }

    /* Grava o caminho em tb_imagens. Retorna o id da imagem, ou 0 se falhar. */
    function registrar_imagem($con, $caminho){
        $stmt = mysqli_prepare($con, "INSERT INTO tb_imagens (caminho) VALUES (?)");
        if (!$stmt) {
            return 0;
        }
        mysqli_stmt_bind_param($stmt, "s", $caminho);
        $ok = mysqli_stmt_execute($stmt);
        $id_imagem = $ok ? (int) mysqli_stmt_insert_id($stmt) : 0;
        mysqli_stmt_close($stmt);
        return $id_imagem;
    }

    /* Apaga o arquivo do disco (só se estiver na pasta de imagens dos relatos). */
    function apagar_arquivo_imagem($caminho){
        if ($caminho === "" || strpos($caminho, IMAGEM_PASTA) !== 0 || strpos($caminho, "..", strlen(IMAGEM_PASTA)) !== false) {
            return;
        }
        $arquivo_disco = __DIR__ . "/" . $caminho;
        if (is_file($arquivo_disco)) {
            unlink($arquivo_disco);
        }
    }

    /*
     * Remove a imagem do banco e do disco, desde que nenhum relato ainda aponte para ela.
     * Chamar depois de desvincular a imagem do relato.
     */
    function apagar_imagem($con, $id_imagem, $caminho){
        $id_imagem = (int) $id_imagem;
        if ($id_imagem <= 0) {
            return;
        }

        $em_uso = 1;
        $stmt_uso = mysqli_prepare($con, "SELECT COUNT(*) FROM tb_relatos WHERE fk_id_imagem = ?");
        if ($stmt_uso) {
            mysqli_stmt_bind_param($stmt_uso, "i", $id_imagem);
            if (mysqli_stmt_execute($stmt_uso)) {
                mysqli_stmt_bind_result($stmt_uso, $em_uso);
                mysqli_stmt_fetch($stmt_uso);
            }
            mysqli_stmt_close($stmt_uso);
        }
        if ((int) $em_uso > 0) {
            return;
        }

        $stmt_del = mysqli_prepare($con, "DELETE FROM tb_imagens WHERE id_imagem = ?");
        if ($stmt_del) {
            mysqli_stmt_bind_param($stmt_del, "i", $id_imagem);
            mysqli_stmt_execute($stmt_del);
            mysqli_stmt_close($stmt_del);
        }
        apagar_arquivo_imagem($caminho);
    }
?>
