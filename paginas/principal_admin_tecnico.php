<?php
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    require_once("../conecta.php");
    require_once("cabecalho-rodape.php");

    $relatos = mysqli_query($con,"SELECT r.id_relato,
        r.descricao,
        r.DATA,
        u.nome,
        r.fk_id_imagem,
        r.fk_id_relato_interacao,
        c.descritivo,
        e.descritivo
    FROM tb_relatos AS r
    LEFT JOIN tb_users AS u
    ON fk_id_user=id_user
    LEFT JOIN tb_categorias AS c
    ON fk_id_categoria=id_categoria
    LEFT JOIN tb_equipamentos AS e
    ON fk_id_equipamento=id_equipamento;");
    $relatos = mysqli_fetch_all($relatos);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Argos</title>
    <link rel="stylesheet" href="../styles/geral_temporario_style.css">
</head>
<body>
    <?php cabecalho(1) ?>
    <h1>Todos os relatos:</h1>

    <p>
        <a href="gerencia_usuarios.php"><button>Gerenciar Usuarios</button></a>
        <a href="gerencia_laboratorios.php"><button>Gerenciar Laboratórios</button></a>
    </p>

    <table border="1">
        <tr>
            <th>ID_relato</th>
            <th>Descrição</th>
            <th>Data</th>
            <th>Nome</th>
            <th>fk_id_imagem</th>
            <th>id_relato</th>
            <th>Dipositivo</th>
            <th>Categoria</th>
        </tr>
        <?php
            
            foreach ($relatos as $relato) {
                echo "<tr>";
                echo "<td>$relato[0]</td>";
                echo "<td>$relato[1]</td>";
                echo "<td>$relato[2]</td>";
                echo "<td>$relato[3]</td>";
                echo "<td>$relato[4]</td>";
                echo "<td>$relato[5]</td>";
                echo "<td>$relato[6]</td>";
                echo "<td>$relato[7]</td>";
                echo "<td>
                        <a href='vizualizar_problema.php?id_relato=$relato[0]?>'>
                            Visualizar
                        </a>
                    </td>";
                echo "</tr>";
            }
        ?>
    </table>
    </p>

    <div border="2">Dashboard</div>
    relatório
    quantidade de relatos em aberto
    
    <?php rodape() ?>
</body>
</html>