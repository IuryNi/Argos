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

    $nivel_sessao = (int) $_SESSION['nivel'];
    if ($nivel_sessao === 3) {
        header("Location: principal.php");
        exit();
    }
    if ($nivel_sessao !== 1) {
        header("Location: principal_admin_tecnico.php");
        exit();
    }

    $mensagem_sucesso = "";
    $mensagem_erro = "";

    if (isset($_SESSION['sucesso_lab'])) {
        $mensagem_sucesso = (string) $_SESSION['sucesso_lab'];
        unset($_SESSION['sucesso_lab']);
    }
    if (isset($_SESSION['erro_lab'])) {
        $mensagem_erro = (string) $_SESSION['erro_lab'];
        unset($_SESSION['erro_lab']);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $acao = "";
        if (isset($_POST['acao'])) {
            $acao = trim((string) $_POST['acao']);
        } elseif (isset($_POST['descritivo'])) {
            $acao = "novo_lab";
        } elseif (isset($_POST['confirmar_exclusao'])) {
            $acao = "excluir_lab";
        }

        if ($acao === "novo_lab") {
            $descritivo_lab = "";
            if (isset($_POST['descritivo'])) {
                $descritivo_lab = trim((string) $_POST['descritivo']);
            }

            if ($descritivo_lab === "") {
                $_SESSION['erro_lab'] = "Informe o descritivo do laboratório.";
            } else {
                $stmt_lab = mysqli_prepare($con, "INSERT INTO tb_laboratorios (descritivo) VALUES (?)");
                if ($stmt_lab) {
                    mysqli_stmt_bind_param($stmt_lab, "s", $descritivo_lab);
                    try {
                        $ok_lab = mysqli_stmt_execute($stmt_lab);
                        mysqli_stmt_close($stmt_lab);
                        if ($ok_lab) {
                            $_SESSION['sucesso_lab'] = "Laboratório cadastrado com sucesso!";
                        } else {
                            $_SESSION['erro_lab'] = "Não foi possível cadastrar o laboratório.";
                        }
                    } catch (mysqli_sql_exception $e) {
                        if ($stmt_lab instanceof mysqli_stmt) {
                            mysqli_stmt_close($stmt_lab);
                        }
                        $_SESSION['erro_lab'] = "Falha ao cadastrar o laboratório.";
                    }
                } else {
                    $_SESSION['erro_lab'] = "Falha ao preparar cadastro do laboratório.";
                }
            }

            header("Location: gerencia_laboratorios.php");
            exit();
        } elseif ($acao === "excluir_lab") {
            $res_confirmacao = "";
            if (isset($_POST['confirmar_exclusao'])) {
                $res_confirmacao = (string) $_POST['confirmar_exclusao'];
            }

            $id_lab_excluir = 0;
            if (isset($_POST['id_lab'])) {
                $id_lab_excluir = (int) $_POST['id_lab'];
            }

            if ($res_confirmacao === "Sim" && $id_lab_excluir > 0) {
                $possui_equip = false;
                $stmt_chk_eq = mysqli_prepare(
                    $con,
                    "SELECT COUNT(*) FROM tb_equipamentos WHERE fk_id_laboratorio = ?"
                );
                if ($stmt_chk_eq) {
                    mysqli_stmt_bind_param($stmt_chk_eq, "i", $id_lab_excluir);
                    mysqli_stmt_execute($stmt_chk_eq);
                    $res_chk_eq = mysqli_stmt_get_result($stmt_chk_eq);
                    if ($res_chk_eq) {
                        while ($linha_eq = mysqli_fetch_array($res_chk_eq, MYSQLI_NUM)) {
                            if ((int) $linha_eq[0] > 0) {
                                $possui_equip = true;
                            }
                            break;
                        }
                        mysqli_free_result($res_chk_eq);
                    }
                    mysqli_stmt_close($stmt_chk_eq);
                }

                if ($possui_equip) {
                    $_SESSION['erro_lab'] = "Não é possível excluir laboratório que possui dispositivos cadastrados.";
                } else {
                    $stmt_del_lab = mysqli_prepare(
                        $con,
                        "DELETE FROM tb_laboratorios WHERE id_laboratorio = ?"
                    );
                    if ($stmt_del_lab) {
                        mysqli_stmt_bind_param($stmt_del_lab, "i", $id_lab_excluir);
                        try {
                            $ok_del_lab = mysqli_stmt_execute($stmt_del_lab);
                            mysqli_stmt_close($stmt_del_lab);
                            if ($ok_del_lab) {
                                $_SESSION['sucesso_lab'] = "Laboratório excluído com sucesso!";
                            } else {
                                $_SESSION['erro_lab'] = "Não foi possível excluir o laboratório.";
                            }
                        } catch (mysqli_sql_exception $e) {
                            if ($stmt_del_lab instanceof mysqli_stmt) {
                                mysqli_stmt_close($stmt_del_lab);
                            }
                            $_SESSION['erro_lab'] = "Falha ao excluir o laboratório.";
                        }
                    } else {
                        $_SESSION['erro_lab'] = "Falha ao preparar exclusão do laboratório.";
                    }
                }
            }

            header("Location: gerencia_laboratorios.php");
            exit();
        } elseif ($acao === "novo_dispositivo") {
            $id_lab_disp = 0;
            if (isset($_POST['id_lab'])) {
                $id_lab_disp = (int) $_POST['id_lab'];
            }

            $nome_lab_disp = "";
            if (isset($_POST['nome_lab'])) {
                $nome_lab_disp = trim((string) $_POST['nome_lab']);
            }

            $desc_disp = "";
            if (isset($_POST['descritivo_dispositivo'])) {
                $desc_disp = trim((string) $_POST['descritivo_dispositivo']);
            }

            $ident_disp = "";
            if (isset($_POST['identificacao_dispositivo'])) {
                $ident_disp = trim((string) $_POST['identificacao_dispositivo']);
            }

            if ($id_lab_disp <= 0 || $desc_disp === "" || $ident_disp === "") {
                $_SESSION['erro_lab'] = "Preencha o descritivo e a identificação do dispositivo.";
            } else {
                $stmt_ins_disp = mysqli_prepare(
                    $con,
                    "INSERT INTO tb_equipamentos (descritivo, identificacao, fk_id_laboratorio) VALUES (?, ?, ?)"
                );
                if ($stmt_ins_disp) {
                    mysqli_stmt_bind_param($stmt_ins_disp, "ssi", $desc_disp, $ident_disp, $id_lab_disp);
                    try {
                        $ok_ins_disp = mysqli_stmt_execute($stmt_ins_disp);
                        mysqli_stmt_close($stmt_ins_disp);
                        if ($ok_ins_disp) {
                            $_SESSION['sucesso_lab'] = "Dispositivo adicionado com sucesso!";
                        } else {
                            $_SESSION['erro_lab'] = "Não foi possível adicionar o dispositivo.";
                        }
                    } catch (mysqli_sql_exception $e) {
                        if ($stmt_ins_disp instanceof mysqli_stmt) {
                            mysqli_stmt_close($stmt_ins_disp);
                        }
                        $_SESSION['erro_lab'] = "Falha ao adicionar o dispositivo.";
                    }
                } else {
                    $_SESSION['erro_lab'] = "Falha ao preparar cadastro do dispositivo.";
                }
            }

            header("Location: gerencia_laboratorios.php?id_lab=" . $id_lab_disp . "&nome=" . urlencode($nome_lab_disp) . "#modal-dispositivos");
            exit();
        } elseif ($acao === "editar_dispositivo") {
            $id_lab_disp = 0;
            if (isset($_POST['id_lab'])) {
                $id_lab_disp = (int) $_POST['id_lab'];
            }

            $nome_lab_disp = "";
            if (isset($_POST['nome_lab'])) {
                $nome_lab_disp = trim((string) $_POST['nome_lab']);
            }

            $id_equip_editar = 0;
            if (isset($_POST['id_equipamento'])) {
                $id_equip_editar = (int) $_POST['id_equipamento'];
            }

            $desc_disp = "";
            if (isset($_POST['descritivo_dispositivo'])) {
                $desc_disp = trim((string) $_POST['descritivo_dispositivo']);
            }

            $ident_disp = "";
            if (isset($_POST['identificacao_dispositivo'])) {
                $ident_disp = trim((string) $_POST['identificacao_dispositivo']);
            }

            if ($id_equip_editar <= 0 || $id_lab_disp <= 0 || $desc_disp === "" || $ident_disp === "") {
                $_SESSION['erro_lab'] = "Dados inválidos para editar o dispositivo.";
            } else {
                $stmt_upd_disp = mysqli_prepare(
                    $con,
                    "UPDATE tb_equipamentos
                     SET descritivo = ?, identificacao = ?
                     WHERE id_equipamento = ? AND fk_id_laboratorio = ?"
                );
                if ($stmt_upd_disp) {
                    mysqli_stmt_bind_param(
                        $stmt_upd_disp,
                        "ssii",
                        $desc_disp,
                        $ident_disp,
                        $id_equip_editar,
                        $id_lab_disp
                    );
                    try {
                        $ok_upd_disp = mysqli_stmt_execute($stmt_upd_disp);
                        mysqli_stmt_close($stmt_upd_disp);
                        if ($ok_upd_disp) {
                            $_SESSION['sucesso_lab'] = "Dispositivo atualizado com sucesso!";
                        } else {
                            $_SESSION['erro_lab'] = "Não foi possível atualizar o dispositivo.";
                        }
                    } catch (mysqli_sql_exception $e) {
                        if ($stmt_upd_disp instanceof mysqli_stmt) {
                            mysqli_stmt_close($stmt_upd_disp);
                        }
                        $_SESSION['erro_lab'] = "Falha ao atualizar o dispositivo.";
                    }
                } else {
                    $_SESSION['erro_lab'] = "Falha ao preparar edição do dispositivo.";
                }
            }

            header("Location: gerencia_laboratorios.php?id_lab=" . $id_lab_disp . "&nome=" . urlencode($nome_lab_disp) . "#modal-dispositivos");
            exit();
        } elseif ($acao === "excluir_dispositivo") {
            $id_lab_disp = 0;
            if (isset($_POST['id_lab'])) {
                $id_lab_disp = (int) $_POST['id_lab'];
            }

            $nome_lab_disp = "";
            if (isset($_POST['nome_lab'])) {
                $nome_lab_disp = trim((string) $_POST['nome_lab']);
            }

            $id_equip_excluir = 0;
            if (isset($_POST['id_equipamento'])) {
                $id_equip_excluir = (int) $_POST['id_equipamento'];
            }

            if ($id_equip_excluir <= 0 || $id_lab_disp <= 0) {
                $_SESSION['erro_lab'] = "Dispositivo inválido para exclusão.";
            } else {
                $equip_em_uso = false;
                $stmt_chk_rel = mysqli_prepare(
                    $con,
                    "SELECT COUNT(*) FROM tb_relatos WHERE fk_id_equipamento = ?"
                );
                if ($stmt_chk_rel) {
                    mysqli_stmt_bind_param($stmt_chk_rel, "i", $id_equip_excluir);
                    mysqli_stmt_execute($stmt_chk_rel);
                    $res_chk_rel = mysqli_stmt_get_result($stmt_chk_rel);
                    if ($res_chk_rel) {
                        while ($linha_rel = mysqli_fetch_array($res_chk_rel, MYSQLI_NUM)) {
                            if ((int) $linha_rel[0] > 0) {
                                $equip_em_uso = true;
                            }
                            break;
                        }
                        mysqli_free_result($res_chk_rel);
                    }
                    mysqli_stmt_close($stmt_chk_rel);
                }

                if ($equip_em_uso) {
                    $_SESSION['erro_lab'] = "Não é possível excluir dispositivo já vinculado a relatos.";
                } else {
                    $stmt_del_disp = mysqli_prepare(
                        $con,
                        "DELETE FROM tb_equipamentos WHERE id_equipamento = ? AND fk_id_laboratorio = ?"
                    );
                    if ($stmt_del_disp) {
                        mysqli_stmt_bind_param($stmt_del_disp, "ii", $id_equip_excluir, $id_lab_disp);
                        try {
                            $ok_del_disp = mysqli_stmt_execute($stmt_del_disp);
                            mysqli_stmt_close($stmt_del_disp);
                            if ($ok_del_disp) {
                                $_SESSION['sucesso_lab'] = "Dispositivo excluído com sucesso!";
                            } else {
                                $_SESSION['erro_lab'] = "Não foi possível excluir o dispositivo.";
                            }
                        } catch (mysqli_sql_exception $e) {
                            if ($stmt_del_disp instanceof mysqli_stmt) {
                                mysqli_stmt_close($stmt_del_disp);
                            }
                            $_SESSION['erro_lab'] = "Falha ao excluir o dispositivo.";
                        }
                    } else {
                        $_SESSION['erro_lab'] = "Falha ao preparar exclusão do dispositivo.";
                    }
                }
            }

            header("Location: gerencia_laboratorios.php?id_lab=" . $id_lab_disp . "&nome=" . urlencode($nome_lab_disp) . "#modal-dispositivos");
            exit();
        }
    }

    $labs = array();
    $res_labs = mysqli_query($con, "SELECT id_laboratorio, descritivo FROM tb_laboratorios ORDER BY id_laboratorio ASC");
    if ($res_labs) {
        while ($linha_lab = mysqli_fetch_array($res_labs, MYSQLI_NUM)) {
            $labs[] = array(
                (int) $linha_lab[0],
                (string) $linha_lab[1]
            );
        }
        mysqli_free_result($res_labs);
    }

    $id_lab_selecionado = 0;
    if (isset($_GET['id_lab'])) {
        $id_lab_selecionado = (int) $_GET['id_lab'];
    }

    $nome_lab_selecionado = "";
    if (isset($_GET['nome'])) {
        $nome_lab_selecionado = trim((string) $_GET['nome']);
    }

    $dispositivos_lab = array();
    if ($id_lab_selecionado > 0) {
        $stmt_disp = mysqli_prepare(
            $con,
            "SELECT id_equipamento, descritivo, identificacao
             FROM tb_equipamentos
             WHERE fk_id_laboratorio = ?
             ORDER BY id_equipamento ASC"
        );
        if ($stmt_disp) {
            mysqli_stmt_bind_param($stmt_disp, "i", $id_lab_selecionado);
            mysqli_stmt_execute($stmt_disp);
            $res_disp = mysqli_stmt_get_result($stmt_disp);
            if ($res_disp) {
                while ($linha_d = mysqli_fetch_array($res_disp, MYSQLI_NUM)) {
                    $dispositivos_lab[] = array(
                        (int) $linha_d[0],
                        (string) $linha_d[1],
                        (string) $linha_d[2]
                    );
                }
                mysqli_free_result($res_disp);
            }
            mysqli_stmt_close($stmt_disp);
        }
    }
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerencia Laboratórios - Argos</title>
    <link rel="stylesheet" href="../styles/geral_temporario_style.css">
    <link rel="stylesheet" href="../styles/modal.css">
</head>
<body>
    <?php cabecalho(1); ?>

    <main>
        <h1>Gerenciar Laboratórios</h1>
        <p><a href="principal_admin_tecnico.php"><button type="button">&lt; Voltar</button></a></p>

        <?php if ($mensagem_sucesso !== ""): ?>
            <p style="color: green;"><?php echo htmlspecialchars($mensagem_sucesso, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>

        <?php if ($mensagem_erro !== ""): ?>
            <p style="color: red;"><?php echo htmlspecialchars($mensagem_erro, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>

        <h2>Todos os laboratórios:</h2>
        <table border="1">
            <thead>
                <tr>
                    <th>ID Laboratório</th>
                    <th>Descritivo</th>
                    <th>Gerenciar Dispositivos</th>
                    <th>Excluir</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($labs) === 0): ?>
                    <tr>
                        <td colspan="4">Nenhum laboratório cadastrado.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($labs as $lab): ?>
                        <?php
                            $id_l_seguro = (int) $lab[0];
                            $desc_l_seguro = htmlspecialchars($lab[1], ENT_QUOTES, 'UTF-8');
                            $nome_l_url = urlencode($lab[1]);
                        ?>
                        <tr>
                            <td><?php echo $id_l_seguro; ?></td>
                            <td><?php echo $desc_l_seguro; ?></td>
                            <td>
                                <a href="?id_lab=<?php echo $id_l_seguro; ?>&amp;nome=<?php echo $nome_l_url; ?>#modal-dispositivos">
                                    Gerenciar dispositivos
                                </a>
                            </td>
                            <td>
                                <a href="?id_lab=<?php echo $id_l_seguro; ?>&amp;nome=<?php echo $nome_l_url; ?>#modal-excluir-lab">
                                    Excluir
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <p><a href="#modal-novo-lab"><button type="button">Adicionar novo laboratório</button></a></p>

        <div id="modal-novo-lab" class="modal-fundo">
            <div class="modal-janela">
                <h3>Novo Laboratório</h3>

                <form method="post" action="gerencia_laboratorios.php">
                    <input type="hidden" name="acao" value="novo_lab">
                    <div class="modal-campo">
                        <label for="descritivo">Descritivo do Laboratório:</label>
                        <input type="text" id="descritivo" name="descritivo" placeholder="Ex: Laboratório de Informática 1" required>
                    </div>

                    <button type="submit">Salvar</button>
                    <a href="gerencia_laboratorios.php"><button type="button">Cancelar</button></a>
                </form>
            </div>
        </div>

        <div id="modal-excluir-lab" class="modal-fundo">
            <div class="modal-janela">
                <h3>Excluir laboratório</h3>

                <form method="post" action="gerencia_laboratorios.php">
                    <input type="hidden" name="acao" value="excluir_lab">
                    <div class="modal-campo">
                        <p>Deseja realmente excluir o laboratório <strong><?php echo htmlspecialchars($nome_lab_selecionado, ENT_QUOTES, 'UTF-8'); ?></strong>?</p>

                        <input type="hidden" name="id_lab" value="<?php echo $id_lab_selecionado; ?>">

                        <input type="submit" name="confirmar_exclusao" value="Sim">
                        <input type="submit" name="confirmar_exclusao" value="Não">
                    </div>
                </form>
            </div>
        </div>

        <div id="modal-dispositivos" class="modal-fundo">
            <div class="modal-janela">
                <h3>Dispositivos - <?php echo htmlspecialchars($nome_lab_selecionado, ENT_QUOTES, 'UTF-8'); ?></h3>

                <?php if ($id_lab_selecionado > 0): ?>
                    <h4>Adicionar novo dispositivo</h4>
                    <form method="post" action="gerencia_laboratorios.php">
                        <input type="hidden" name="acao" value="novo_dispositivo">
                        <input type="hidden" name="id_lab" value="<?php echo $id_lab_selecionado; ?>">
                        <input type="hidden" name="nome_lab" value="<?php echo htmlspecialchars($nome_lab_selecionado, ENT_QUOTES, 'UTF-8'); ?>">

                        <p>
                            <label for="descritivo_dispositivo">Tipo / Descritivo:</label>
                            <input type="text" id="descritivo_dispositivo" name="descritivo_dispositivo" placeholder="Ex: Computador" maxlength="100" required>
                        </p>
                        <p>
                            <label for="identificacao_dispositivo">Identificação / Patrimônio:</label>
                            <input type="text" id="identificacao_dispositivo" name="identificacao_dispositivo" placeholder="Ex: PC 01" maxlength="50" required>
                        </p>
                        <button type="submit">Adicionar dispositivo</button>
                    </form>

                    <hr>

                    <h4>Dispositivos cadastrados</h4>
                    <?php if (count($dispositivos_lab) === 0): ?>
                        <p>Nenhum dispositivo cadastrado neste laboratório.</p>
                    <?php else: ?>
                        <table border="1">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Descritivo</th>
                                    <th>Identificação</th>
                                    <th>Editar</th>
                                    <th>Excluir</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($dispositivos_lab as $disp): ?>
                                    <?php
                                        $id_d_seguro = (int) $disp[0];
                                        $desc_d_seguro = htmlspecialchars($disp[1], ENT_QUOTES, 'UTF-8');
                                        $ident_d_seguro = htmlspecialchars($disp[2], ENT_QUOTES, 'UTF-8');
                                        $nome_lab_attr = htmlspecialchars($nome_lab_selecionado, ENT_QUOTES, 'UTF-8');
                                    ?>
                                    <tr>
                                        <td><?php echo $id_d_seguro; ?></td>
                                        <td><?php echo $desc_d_seguro; ?></td>
                                        <td><?php echo $ident_d_seguro; ?></td>
                                        <td>
                                            <form method="post" action="gerencia_laboratorios.php">
                                                <input type="hidden" name="acao" value="editar_dispositivo">
                                                <input type="hidden" name="id_lab" value="<?php echo $id_lab_selecionado; ?>">
                                                <input type="hidden" name="nome_lab" value="<?php echo $nome_lab_attr; ?>">
                                                <input type="hidden" name="id_equipamento" value="<?php echo $id_d_seguro; ?>">

                                                <input type="text" name="descritivo_dispositivo" value="<?php echo $desc_d_seguro; ?>" maxlength="100" required>
                                                <input type="text" name="identificacao_dispositivo" value="<?php echo $ident_d_seguro; ?>" maxlength="50" required>
                                                <button type="submit">Salvar</button>
                                            </form>
                                        </td>
                                        <td>
                                            <form method="post" action="gerencia_laboratorios.php">
                                                <input type="hidden" name="acao" value="excluir_dispositivo">
                                                <input type="hidden" name="id_lab" value="<?php echo $id_lab_selecionado; ?>">
                                                <input type="hidden" name="nome_lab" value="<?php echo $nome_lab_attr; ?>">
                                                <input type="hidden" name="id_equipamento" value="<?php echo $id_d_seguro; ?>">
                                                <button type="submit">Excluir</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                <?php else: ?>
                    <p>Selecione um laboratório na tabela para gerenciar seus dispositivos.</p>
                <?php endif; ?>

                <br>
                <a href="gerencia_laboratorios.php"><button type="button">Fechar</button></a>
            </div>
        </div>
    </main>

    <?php rodape(); ?>
</body>
</html>
