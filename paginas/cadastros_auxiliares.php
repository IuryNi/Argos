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
    if ($nivel_sessao === 2) {
        header("Location: principal_admin_tecnico.php");
        exit();
    }
    if ($nivel_sessao !== 1) {
        header("Location: login.php");
        exit();
    }

    $mensagem_sucesso = "";
    $mensagem_erro = "";

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $acao = "";
        if (isset($_POST['acao'])) {
            $acao = trim((string) $_POST['acao']);
        }

        if ($acao === "cadastrar_categoria") {
            $descritivo_cat = "";
            if (isset($_POST['txt_categoria'])) {
                $descritivo_cat = trim((string) $_POST['txt_categoria']);
            }

            if ($descritivo_cat === "") {
                $mensagem_erro = "Informe o nome da categoria.";
            } else {
                $stmt_cat = mysqli_prepare($con, "INSERT INTO tb_categorias (descritivo) VALUES (?)");
                if ($stmt_cat) {
                    mysqli_stmt_bind_param($stmt_cat, "s", $descritivo_cat);
                    try {
                        $ok_cat = mysqli_stmt_execute($stmt_cat);
                        mysqli_stmt_close($stmt_cat);
                        if ($ok_cat) {
                            $mensagem_sucesso = "Categoria cadastrada com sucesso!";
                        } else {
                            $mensagem_erro = "Não foi possível cadastrar a categoria.";
                        }
                    } catch (mysqli_sql_exception $e) {
                        if ($stmt_cat instanceof mysqli_stmt) {
                            mysqli_stmt_close($stmt_cat);
                        }
                        $mensagem_erro = "Falha ao cadastrar categoria (verifique se já existe).";
                    }
                } else {
                    $mensagem_erro = "Falha ao preparar cadastro de categoria.";
                }
            }
        } elseif ($acao === "excluir_categoria") {
            $id_categoria = 0;
            if (isset($_POST['id_categoria'])) {
                $id_categoria = (int) $_POST['id_categoria'];
            }

            if ($id_categoria <= 0) {
                $mensagem_erro = "Categoria inválida para exclusão.";
            } else {
                $em_uso = false;
                $stmt_check_cat = mysqli_prepare(
                    $con,
                    "SELECT COUNT(*) FROM tb_relatos WHERE fk_id_categoria = ?"
                );
                if ($stmt_check_cat) {
                    mysqli_stmt_bind_param($stmt_check_cat, "i", $id_categoria);
                    mysqli_stmt_execute($stmt_check_cat);
                    $res_check_cat = mysqli_stmt_get_result($stmt_check_cat);
                    if ($res_check_cat) {
                        while ($linha_chk = mysqli_fetch_array($res_check_cat, MYSQLI_NUM)) {
                            if ((int) $linha_chk[0] > 0) {
                                $em_uso = true;
                            }
                            break;
                        }
                        mysqli_free_result($res_check_cat);
                    }
                    mysqli_stmt_close($stmt_check_cat);
                }

                if ($em_uso) {
                    $mensagem_erro = "Não é possível excluir categoria já utilizada em relatos.";
                } else {
                    $stmt_del_cat = mysqli_prepare($con, "DELETE FROM tb_categorias WHERE id_categoria = ?");
                    if ($stmt_del_cat) {
                        mysqli_stmt_bind_param($stmt_del_cat, "i", $id_categoria);
                        try {
                            $ok_del_cat = mysqli_stmt_execute($stmt_del_cat);
                            mysqli_stmt_close($stmt_del_cat);
                            if ($ok_del_cat) {
                                $mensagem_sucesso = "Categoria removida com sucesso!";
                            } else {
                                $mensagem_erro = "Não foi possível remover a categoria.";
                            }
                        } catch (mysqli_sql_exception $e) {
                            if ($stmt_del_cat instanceof mysqli_stmt) {
                                mysqli_stmt_close($stmt_del_cat);
                            }
                            $mensagem_erro = "Falha ao excluir categoria.";
                        }
                    } else {
                        $mensagem_erro = "Falha ao preparar exclusão de categoria.";
                    }
                }
            }
        } elseif ($acao === "cadastrar_curso") {
            $descritivo_curso = "";
            if (isset($_POST['txt_curso'])) {
                $descritivo_curso = trim((string) $_POST['txt_curso']);
            }

            if ($descritivo_curso === "") {
                $mensagem_erro = "Informe o nome do curso.";
            } else {
                $stmt_curso = mysqli_prepare($con, "INSERT INTO tb_cursos (descritivo) VALUES (?)");
                if ($stmt_curso) {
                    mysqli_stmt_bind_param($stmt_curso, "s", $descritivo_curso);
                    try {
                        $ok_curso = mysqli_stmt_execute($stmt_curso);
                        mysqli_stmt_close($stmt_curso);
                        if ($ok_curso) {
                            $mensagem_sucesso = "Curso cadastrado com sucesso!";
                        } else {
                            $mensagem_erro = "Não foi possível cadastrar o curso.";
                        }
                    } catch (mysqli_sql_exception $e) {
                        if ($stmt_curso instanceof mysqli_stmt) {
                            mysqli_stmt_close($stmt_curso);
                        }
                        $mensagem_erro = "Falha ao cadastrar curso.";
                    }
                } else {
                    $mensagem_erro = "Falha ao preparar cadastro de curso.";
                }
            }
        } elseif ($acao === "excluir_curso") {
            $id_curso = 0;
            if (isset($_POST['id_curso'])) {
                $id_curso = (int) $_POST['id_curso'];
            }

            if ($id_curso <= 0) {
                $mensagem_erro = "Curso inválido para exclusão.";
            } else {
                $curso_em_uso = false;
                $stmt_check_curso = mysqli_prepare(
                    $con,
                    "SELECT COUNT(*) FROM tb_users WHERE fk_id_curso = ?"
                );
                if ($stmt_check_curso) {
                    mysqli_stmt_bind_param($stmt_check_curso, "i", $id_curso);
                    mysqli_stmt_execute($stmt_check_curso);
                    $res_check_curso = mysqli_stmt_get_result($stmt_check_curso);
                    if ($res_check_curso) {
                        while ($linha_curso = mysqli_fetch_array($res_check_curso, MYSQLI_NUM)) {
                            if ((int) $linha_curso[0] > 0) {
                                $curso_em_uso = true;
                            }
                            break;
                        }
                        mysqli_free_result($res_check_curso);
                    }
                    mysqli_stmt_close($stmt_check_curso);
                }

                if ($curso_em_uso) {
                    $mensagem_erro = "Não é possível excluir curso já vinculado a usuários.";
                } else {
                    $stmt_del_curso = mysqli_prepare($con, "DELETE FROM tb_cursos WHERE id_curso = ?");
                    if ($stmt_del_curso) {
                        mysqli_stmt_bind_param($stmt_del_curso, "i", $id_curso);
                        try {
                            $ok_del_curso = mysqli_stmt_execute($stmt_del_curso);
                            mysqli_stmt_close($stmt_del_curso);
                            if ($ok_del_curso) {
                                $mensagem_sucesso = "Curso removido com sucesso!";
                            } else {
                                $mensagem_erro = "Não foi possível remover o curso.";
                            }
                        } catch (mysqli_sql_exception $e) {
                            if ($stmt_del_curso instanceof mysqli_stmt) {
                                mysqli_stmt_close($stmt_del_curso);
                            }
                            $mensagem_erro = "Falha ao excluir curso.";
                        }
                    } else {
                        $mensagem_erro = "Falha ao preparar exclusão de curso.";
                    }
                }
            }
        }
    }

    $categorias = array();
    $res_categorias = mysqli_query($con, "SELECT id_categoria, descritivo FROM tb_categorias ORDER BY descritivo ASC");
    if ($res_categorias) {
        while ($row_cat = mysqli_fetch_array($res_categorias, MYSQLI_NUM)) {
            $categorias[] = array(
                'id_categoria' => (int) $row_cat[0],
                'descritivo'   => (string) $row_cat[1]
            );
        }
        mysqli_free_result($res_categorias);
    }

    $cursos = array();
    $res_cursos = mysqli_query($con, "SELECT id_curso, descritivo FROM tb_cursos ORDER BY descritivo ASC");
    if ($res_cursos) {
        while ($row_curso = mysqli_fetch_array($res_cursos, MYSQLI_NUM)) {
            $cursos[] = array(
                'id_curso'   => (int) $row_curso[0],
                'descritivo' => (string) $row_curso[1]
            );
        }
        mysqli_free_result($res_cursos);
    }
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastros Auxiliares - Argos</title>
    <link rel="stylesheet" href="../styles/geral_temporario_style.css">
</head>
<body>
    <?php cabecalho(2); ?>

    <main>
        <h1>Cadastros Auxiliares</h1>

        <p>
            <a href="principal_admin_tecnico.php">
                <button type="button">&lt; Voltar ao Painel</button>
            </a>
        </p>

        <?php if ($mensagem_sucesso !== ""): ?>
            <p style="color: green;"><?php echo htmlspecialchars($mensagem_sucesso, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>

        <?php if ($mensagem_erro !== ""): ?>
            <p style="color: red;"><?php echo htmlspecialchars($mensagem_erro, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>

        <section>
            <h2>Categorias de Problemas</h2>

            <form method="post" action="cadastros_auxiliares.php">
                <input type="hidden" name="acao" value="cadastrar_categoria">
                <p>
                    <label for="txt_categoria">Nova categoria:</label>
                    <input type="text" id="txt_categoria" name="txt_categoria" maxlength="50" required>
                    <input type="submit" value="Adicionar Categoria">
                </p>
            </form>

            <?php if (count($categorias) > 0): ?>
                <table border="1">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Categoria</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categorias as $categoria): ?>
                            <?php
                                $id_cat_seguro = (int) $categoria['id_categoria'];
                                $nome_cat_seguro = htmlspecialchars($categoria['descritivo'], ENT_QUOTES, 'UTF-8');
                            ?>
                            <tr>
                                <td><?php echo $id_cat_seguro; ?></td>
                                <td><?php echo $nome_cat_seguro; ?></td>
                                <td>
                                    <form method="post" action="cadastros_auxiliares.php">
                                        <input type="hidden" name="acao" value="excluir_categoria">
                                        <input type="hidden" name="id_categoria" value="<?php echo $id_cat_seguro; ?>">
                                        <input type="submit" value="Excluir">
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>Nenhuma categoria cadastrada.</p>
            <?php endif; ?>
        </section>

        <hr>

        <section>
            <h2>Cursos</h2>

            <form method="post" action="cadastros_auxiliares.php">
                <input type="hidden" name="acao" value="cadastrar_curso">
                <p>
                    <label for="txt_curso">Novo curso:</label>
                    <input type="text" id="txt_curso" name="txt_curso" maxlength="100" required>
                    <input type="submit" value="Adicionar Curso">
                </p>
            </form>

            <?php if (count($cursos) > 0): ?>
                <table border="1">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Curso</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cursos as $curso): ?>
                            <?php
                                $id_curso_seguro = (int) $curso['id_curso'];
                                $nome_curso_seguro = htmlspecialchars($curso['descritivo'], ENT_QUOTES, 'UTF-8');
                            ?>
                            <tr>
                                <td><?php echo $id_curso_seguro; ?></td>
                                <td><?php echo $nome_curso_seguro; ?></td>
                                <td>
                                    <form method="post" action="cadastros_auxiliares.php">
                                        <input type="hidden" name="acao" value="excluir_curso">
                                        <input type="hidden" name="id_curso" value="<?php echo $id_curso_seguro; ?>">
                                        <input type="submit" value="Excluir">
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>Nenhum curso cadastrado.</p>
            <?php endif; ?>
        </section>
    </main>

    <?php rodape(); ?>
</body>
</html>