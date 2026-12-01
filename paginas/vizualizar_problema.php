<?php
    session_start();
    require_once("cabecalho-rodape.php");
    require_once("../conecta.php");

    if (!isset($_SESSION['id_user'])) {
        header("Location: ../index.php");
        exit();
    }

    $relato = [];
    $id_relato = (int) $_GET['id_relato'];
    $query = " 
    SELECT r.id_relato,
        r.descricao,
        r.DATA,
        u.nome,
        ri.STATUS,
        c.descritivo,
        e.identificacao,
        i.caminho,
        u.email
    FROM tb_relatos AS r
    LEFT JOIN tb_users AS u
    ON fk_id_user=id_user
    LEFT JOIN tb_relatos_interacoes AS ri
    ON fk_id_relato_interacao=id_relato_interacao
    LEFT JOIN tb_categorias AS c
    ON fk_id_categoria=id_categoria
    LEFT JOIN tb_equipamentos AS e
    ON fk_id_equipamento=id_equipamento
    LEFT JOIN tb_imagens AS i
    ON fk_id_imagem = id_imagem
    WHERE id_relato = ?;";

    $stmt = mysqli_prepare($con, $query);
    mysqli_stmt_bind_param($stmt, "i", $id_relato);
    mysqli_stmt_execute($stmt);
    $resultado = mysqli_stmt_get_result($stmt);
    $relato = mysqli_fetch_all($resultado,2);
    $relato = $relato[0]
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vizualizar Problema - Argos</title>
    <link rel="stylesheet" href="../styles/geral_temporario_style.css">
</head>
<body>
    <?php cabecalho(2); ?>

    <main class="container-relato">
        <div class="topo-pagina">
            <h1>Visualizar Relato #<?php echo htmlspecialchars($relato[0]); ?></h1>
            <a href=<?php if($_SESSION['nivel'] != 3){echo "principal_admin_tecnico.php";}else{echo "principal.php";}?>
            ><button type="button">&lt; Voltar</button></a>
        </div>

        <section class="cartao-relato">
            <div class="grade-info">
                <div class="campo-info">
                    <span class="rotulo">Status:</span>
                    <span class="valor destaque-status"><?php echo htmlspecialchars($relato[4]); ?></span>
                </div>

                <div class="campo-info">
                    <span class="rotulo">Data do Registro:</span>
                    <span class="valor"><?php echo htmlspecialchars($relato[2]); ?></span>
                </div>

                <?php 
                if($_SESSION['nivel'] != 3){
                    echo "
                    <div class='campo-info'>
                        <span class='rotulo'>Registrado por:</span>
                        <span class='valor'>$relato[3]</span>
                    </div>";

                    echo "
                    <div class='campo-info'>
                        <span class='rotulo'>Email do Usuario:</span>
                        <span class='valor'>$relato[8]</span>
                    </div>";
                }
                ?>

                <div class="campo-info">
                    <span class="rotulo">Categoria:</span>
                    <span class="valor"><?php echo htmlspecialchars($relato[5]); ?></span>
                </div>

                <div class="campo-info">
                    <span class="rotulo">Identificação do Dispositivo:</span>
                    <span class="valor"><?php echo htmlspecialchars($relato[6]); ?></span>
                </div>
            </div>

            <hr class="divisor">

            <div class="bloco-descricao">
                <h2>Descrição do Problema</h2>
                <p><?php echo nl2br(htmlspecialchars($relato[1])); ?></p>
            </div>

            <?php if (!empty($relato[7])): ?>
                <hr class="divisor">
                <div class="bloco-imagem">
                    <h2>Imagem Anexada</h2>
                    <img src="<?php echo htmlspecialchars($relato[7]); ?>" alt="Imagem do problema relatado"  width="300" height="200">
                </div>
            <?php endif; ?>
        </section>
    </main>

    <?php rodape(); ?>
</body>

</html>
