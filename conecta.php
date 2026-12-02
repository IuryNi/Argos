<?php
    $comp = "localhost";
    $user = "root";
    $senha = "";
    $db = "bd_argos";
    $con = mysqli_connect($comp, $user, $senha, $db);

    // Conversa com o banco em UTF-8, para os acentos não quebrarem em servidores com padrão latin1.
    if ($con) {
        mysqli_set_charset($con, "utf8mb4");
    }
?>