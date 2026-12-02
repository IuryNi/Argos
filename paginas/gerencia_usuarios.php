<?php
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    require_once("../conecta.php");
    require_once("cabecalho-rodape.php");

    if (!isset($_SESSION['id_user']) || !isset($_SESSION['nivel'])) {
        header("Location: login.php");
        exit();
    }

    $id_usuario_sessao = (int) $_SESSION['id_user'];
    $nivel_sessao = (int) $_SESSION['nivel'];

    if ($nivel_sessao === 3) {
        header("Location: principal.php");
        exit();
    }
    if ($nivel_sessao !== 1) {
        header("Location: principal_admin_tecnico.php");
        exit();
    }

    $senha_padrao = "Argos@123";

    $mensagem_sucesso = "";
    $mensagem_erro = "";

    if (isset($_SESSION['sucesso_usuario'])) {
        $mensagem_sucesso = (string) $_SESSION['sucesso_usuario'];
        unset($_SESSION['sucesso_usuario']);
    }
    if (isset($_SESSION['erro_usuario'])) {
        $mensagem_erro = (string) $_SESSION['erro_usuario'];
        unset($_SESSION['erro_usuario']);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $acao = "editar_nivel";
        if (isset($_POST['acao'])) {
            $acao = trim((string) $_POST['acao']);
        }

        if ($acao === "editar_nivel") {
            $novo_nivel = 0;
            if (isset($_POST['rad_nivel'])) {
                $novo_nivel = (int) $_POST['rad_nivel'];
            }

            $id_user_alvo = 0;
            if (isset($_POST['id_user'])) {
                $id_user_alvo = (int) $_POST['id_user'];
            }

            $nivel_valido = false;
            if ($novo_nivel === 1 || $novo_nivel === 2 || $novo_nivel === 3) {
                $nivel_valido = true;
            }

            if ($id_user_alvo > 0 && $nivel_valido) {
                $stmt = mysqli_prepare($con, "UPDATE tb_users SET fk_id_nivel_user = ? WHERE id_user = ?");
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, "ii", $novo_nivel, $id_user_alvo);
                    try {
                        $ok = mysqli_stmt_execute($stmt);
                        mysqli_stmt_close($stmt);
                        if ($ok) {
                            $_SESSION['sucesso_usuario'] = "Nível de usuário atualizado com sucesso!";
                        } else {
                            $_SESSION['erro_usuario'] = "Falha ao atualizar o nível de usuário.";
                        }
                    } catch (mysqli_sql_exception $e) {
                        if ($stmt instanceof mysqli_stmt) {
                            mysqli_stmt_close($stmt);
                        }
                        $_SESSION['erro_usuario'] = "Falha ao atualizar o nível de usuário.";
                    }
                } else {
                    $_SESSION['erro_usuario'] = "Falha ao preparar atualização de nível.";
                }
            } else {
                $_SESSION['erro_usuario'] = "Dados inválidos para alterar o nível.";
            }

            header("Location: gerencia_usuarios.php");
            exit();
        } elseif ($acao === "resetar_senha") {
            $id_user_alvo = 0;
            if (isset($_POST['id_user'])) {
                $id_user_alvo = (int) $_POST['id_user'];
            }

            if ($id_user_alvo <= 0) {
                $_SESSION['erro_usuario'] = "Usuário inválido para resetar a senha.";
                header("Location: gerencia_usuarios.php");
                exit();
            }

            $email_alvo = "";
            $usuario_encontrado = false;

            $stmt_busca = mysqli_prepare($con, "SELECT email FROM tb_users WHERE id_user = ? LIMIT 1");
            if ($stmt_busca) {
                mysqli_stmt_bind_param($stmt_busca, "i", $id_user_alvo);
                mysqli_stmt_execute($stmt_busca);
                $res_busca = mysqli_stmt_get_result($stmt_busca);
                if ($res_busca) {
                    while ($linha_u = mysqli_fetch_array($res_busca, MYSQLI_NUM)) {
                        $email_alvo = strtolower(trim((string) $linha_u[0]));
                        $usuario_encontrado = true;
                        break;
                    }
                    mysqli_free_result($res_busca);
                }
                mysqli_stmt_close($stmt_busca);
            }

            if (!$usuario_encontrado || $email_alvo === "") {
                $_SESSION['erro_usuario'] = "Usuário não encontrado para resetar a senha.";
                header("Location: gerencia_usuarios.php");
                exit();
            }

            $novo_hash = hash('sha256', $senha_padrao . $email_alvo);

            $stmt_reset = mysqli_prepare($con, "UPDATE tb_users SET senha = ? WHERE id_user = ?");
            if ($stmt_reset) {
                mysqli_stmt_bind_param($stmt_reset, "si", $novo_hash, $id_user_alvo);
                try {
                    $ok_reset = mysqli_stmt_execute($stmt_reset);
                    mysqli_stmt_close($stmt_reset);
                    if ($ok_reset) {
                        $_SESSION['sucesso_usuario'] = "Senha resetada com sucesso! Senha padrão: " . $senha_padrao;
                    } else {
                        $_SESSION['erro_usuario'] = "Não foi possível resetar a senha.";
                    }
                } catch (mysqli_sql_exception $e) {
                    if ($stmt_reset instanceof mysqli_stmt) {
                        mysqli_stmt_close($stmt_reset);
                    }
                    $_SESSION['erro_usuario'] = "Falha ao resetar a senha do usuário.";
                }
            } else {
                $_SESSION['erro_usuario'] = "Falha ao preparar o reset de senha.";
            }

            header("Location: gerencia_usuarios.php");
            exit();
        } elseif ($acao === "excluir_usuario") {
            $id_user_alvo = 0;
            if (isset($_POST['id_user'])) {
                $id_user_alvo = (int) $_POST['id_user'];
            }

            if ($id_user_alvo <= 0) {
                $_SESSION['erro_usuario'] = "Usuário inválido para exclusão.";
                header("Location: gerencia_usuarios.php");
                exit();
            }

            if ($id_user_alvo === $id_usuario_sessao) {
                $_SESSION['erro_usuario'] = "Você não pode excluir o próprio usuário logado.";
                header("Location: gerencia_usuarios.php");
                exit();
            }

            $possui_relatos = false;
            $stmt_check = mysqli_prepare($con, "SELECT COUNT(*) FROM tb_relatos WHERE fk_id_user = ?");
            if ($stmt_check) {
                mysqli_stmt_bind_param($stmt_check, "i", $id_user_alvo);
                mysqli_stmt_execute($stmt_check);
                $res_check = mysqli_stmt_get_result($stmt_check);
                if ($res_check) {
                    while ($linha_chk = mysqli_fetch_array($res_check, MYSQLI_NUM)) {
                        if ((int) $linha_chk[0] > 0) {
                            $possui_relatos = true;
                        }
                        break;
                    }
                    mysqli_free_result($res_check);
                }
                mysqli_stmt_close($stmt_check);
            }

            if ($possui_relatos) {
                $_SESSION['erro_usuario'] = "Não é possível excluir usuário que já possui relatos registrados.";
                header("Location: gerencia_usuarios.php");
                exit();
            }

            $stmt_del = mysqli_prepare($con, "DELETE FROM tb_users WHERE id_user = ?");
            if ($stmt_del) {
                mysqli_stmt_bind_param($stmt_del, "i", $id_user_alvo);
                try {
                    $ok_del = mysqli_stmt_execute($stmt_del);
                    mysqli_stmt_close($stmt_del);
                    if ($ok_del) {
                        $_SESSION['sucesso_usuario'] = "Usuário excluído com sucesso!";
                    } else {
                        $_SESSION['erro_usuario'] = "Não foi possível excluir o usuário.";
                    }
                } catch (mysqli_sql_exception $e) {
                    if ($stmt_del instanceof mysqli_stmt) {
                        mysqli_stmt_close($stmt_del);
                    }
                    $_SESSION['erro_usuario'] = "Falha ao excluir o usuário.";
                }
            } else {
                $_SESSION['erro_usuario'] = "Falha ao preparar a exclusão do usuário.";
            }

            header("Location: gerencia_usuarios.php");
            exit();
        }
    }

    $users = array();
    $stmt_users = mysqli_prepare($con, "CALL proc_usuarios(?);");
    if ($stmt_users) {
        mysqli_stmt_bind_param($stmt_users, "i", $id_usuario_sessao);
        mysqli_stmt_execute($stmt_users);
        $resultado_users = mysqli_stmt_get_result($stmt_users);
        if ($resultado_users) {
            while ($linha = mysqli_fetch_array($resultado_users, MYSQLI_NUM)) {
                $users[] = array(
                    (int) $linha[0],
                    (string) $linha[1],
                    (string) $linha[3],
                    (string) $linha[2],
                    (string) $linha[4]
                );
            }
            mysqli_free_result($resultado_users);
        }
        mysqli_stmt_close($stmt_users);
    }

    $id_user_modal = 0;
    if (isset($_GET['id_user'])) {
        $id_user_modal = (int) $_GET['id_user'];
    }

    $nome_user_modal = "";
    if (isset($_GET['nome'])) {
        $nome_user_modal = trim((string) $_GET['nome']);
    }
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerencia Usuários - Argos</title>
    <link rel="stylesheet" href="../styles/argos.css">
</head>
<body>
    <?php cabecalho(1); ?>

    <main>
        <h1>Usuários</h1>

        <?php if ($mensagem_sucesso !== ""): ?>
            <p class="alerta alerta-sucesso"><?php echo htmlspecialchars($mensagem_sucesso, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>

        <?php if ($mensagem_erro !== ""): ?>
            <p class="alerta alerta-erro"><?php echo htmlspecialchars($mensagem_erro, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>

        <table class="tabela-gestao">
            <thead>
                <tr>
                    <th>Usuário</th>
                    <th>Curso</th>
                    <th>Nível</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($users) === 0): ?>
                    <tr>
                        <td colspan="4">Nenhum usuário cadastrado.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($users as $user): ?>
                        <?php
                            $id_u_seguro = (int) $user[0];
                            $nome_u_seguro = htmlspecialchars($user[1], ENT_QUOTES, 'UTF-8');
                            $email_u_seguro = htmlspecialchars($user[2], ENT_QUOTES, 'UTF-8');
                            $curso_u_seguro = htmlspecialchars($user[3], ENT_QUOTES, 'UTF-8');
                            $nivel_u_seguro = htmlspecialchars($user[4], ENT_QUOTES, 'UTF-8');
                            $nome_url_seguro = urlencode($user[1]);
                        ?>
                        <tr>
                            <td>
                                <span class="linha-principal"><?php echo $nome_u_seguro; ?></span>
                                <span class="linha-detalhe"><?php echo $email_u_seguro; ?></span>
                            </td>
                            <td><?php echo $curso_u_seguro; ?></td>
                            <td><?php echo $nivel_u_seguro; ?></td>
                            <td class="acoes-linha">
                                <a href="?id_user=<?php echo $id_u_seguro; ?>&amp;nome=<?php echo $nome_url_seguro; ?>#modal-editar-nivel-user" class="botao botao-secundario">Alterar nível</a>
                                <a href="?id_user=<?php echo $id_u_seguro; ?>&amp;nome=<?php echo $nome_url_seguro; ?>#modal-resetar-senha" class="botao botao-secundario">Resetar senha</a>

                                <?php if ($id_u_seguro !== $id_usuario_sessao): ?>
                                    <?php echo link_excluir("usuario", $id_u_seguro); ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <?php
            $id_confirmar = pedido_exclusao("usuario");
            foreach ($users as $user) {
                if ($id_confirmar > 0 && $user[0] === $id_confirmar && $id_confirmar !== $id_usuario_sessao) {
                    modal_confirmacao(
                        "gerencia_usuarios.php",
                        "Excluir o usuário " . $user[1] . "?",
                        array("acao" => "excluir_usuario", "id_user" => $id_confirmar)
                    );
                }
            }
        ?>

        <div id="modal-editar-nivel-user" class="modal-fundo">
            <div class="modal-janela">
                <div class="modal-topo">
                    <h3>Editar nível de usuário</h3>
                    <a href="#" class="modal-fechar" aria-label="Fechar">&times;</a>
                </div>

                <form method="post" action="gerencia_usuarios.php">
                    <div class="modal-campo">
                        <input type="hidden" name="acao" value="editar_nivel">
                        <p>Selecione o nível do usuário <strong><?php echo htmlspecialchars($nome_user_modal, ENT_QUOTES, 'UTF-8'); ?></strong>:</p>

                        <label><input type="radio" name="rad_nivel" value="1" required> Administrador</label>
                        <label><input type="radio" name="rad_nivel" value="2"> Técnico</label>
                        <label><input type="radio" name="rad_nivel" value="3"> Solicitante</label>

                        <input type="hidden" name="id_user" value="<?php echo $id_user_modal; ?>">

                        <br>
                        <button type="submit">Salvar</button>
                        <a href="gerencia_usuarios.php"><button type="button">Cancelar</button></a>
                    </div>
                </form>
            </div>
        </div>

        <div id="modal-resetar-senha" class="modal-fundo">
            <div class="modal-janela">
                <div class="modal-topo">
                    <h3>Resetar senha do usuário</h3>
                    <a href="#" class="modal-fechar" aria-label="Fechar">&times;</a>
                </div>

                <form method="post" action="gerencia_usuarios.php">
                    <div class="modal-campo">
                        <input type="hidden" name="acao" value="resetar_senha">
                        <input type="hidden" name="id_user" value="<?php echo $id_user_modal; ?>">

                        <p>
                            Deseja redefinir a senha de <strong><?php echo htmlspecialchars($nome_user_modal, ENT_QUOTES, 'UTF-8'); ?></strong>
                            para a senha padrão (<strong><?php echo htmlspecialchars($senha_padrao, ENT_QUOTES, 'UTF-8'); ?></strong>)?
                        </p>

                        <button type="submit">Confirmar reset</button>
                        <a href="gerencia_usuarios.php"><button type="button">Cancelar</button></a>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <?php rodape(); ?>
</body>
</html>