<?php
    if(session_status() != 2){
      session_start();
    }

    function link_menu($arquivo, $texto){
      $classe = (basename($_SERVER['PHP_SELF']) == $arquivo) ? "ativo" : "";
      return "<a href='$arquivo' class='$classe'>$texto</a>";
    }

    function cabecalho(int $tipo){
      echo "<header class='cabecalho'><div class='cabecalho-conteudo'>";
      echo "<a href='../index.php' class='marca'><span class='marca-olho'></span>ARGOS</a>";

      if(isset($_SESSION['id_user'])){
        $nivel = (int) $_SESSION['nivel'];
        $nomes = explode(' ', trim($_SESSION['nome']));
        $primeiro_nome = htmlspecialchars(ucfirst(strtolower($nomes[0])), ENT_QUOTES, 'UTF-8');
        $inicial = strtoupper(substr($primeiro_nome, 0, 1));

        echo "<button type='button' class='botao-menu' onclick='alternarMenu(this)' aria-label='Abrir menu' aria-expanded='false'>&#9776;</button>";
        echo "<div class='menu-area'>";
        echo "<nav class='menu'>";
        if($nivel == 3){
          echo link_menu("principal.php", "Meus chamados");
          echo link_menu("problema.php", "Relatar problema");
        } else {
          echo link_menu("principal_admin_tecnico.php", "Chamados");
          echo link_menu("relatorio.php", "Relatórios");
        }
        if($nivel == 1){
          echo link_menu("gerencia_usuarios.php", "Usuários");
          echo link_menu("gerencia_laboratorios.php", "Laboratórios");
          echo link_menu("cadastros_auxiliares.php", "Cadastros");
        }
        echo "</nav>";

        echo "<div class='usuario'>
                <span class='avatar'>$inicial</span>
                <span>$primeiro_nome</span>
                <a href='../validacoes/logout.php' class='botao-sair'>Sair</a>
              </div>";
        echo "</div>";
      }

      echo "</div></header>";
    }

    function etiqueta($texto){
      $classes = array(
        "Aberto" => "aberto",
        "Em andamento" => "andamento",
        "Aguardando peça" => "aguardando",
        "Resolvido" => "resolvido",
        "Cancelado" => "cancelado",
        "Baixa" => "baixa",
        "Média" => "media",
        "Alta" => "alta"
      );
      $classe = isset($classes[$texto]) ? $classes[$texto] : "neutra";
      return "<span class='etiqueta etiqueta-$classe'>" . htmlspecialchars($texto, ENT_QUOTES, 'UTF-8') . "</span>";
    }

    function rodape(){
      echo "
      <footer class='rodape'>
          <p>&copy; 2026 Argos &middot; Argos vê. O técnico resolve.</p>
      </footer>

      <div id='modal-confirmacao' class='modal-fundo'>
          <div class='modal-janela'>
              <div class='modal-topo'>
                  <h3>Confirmar exclusão</h3>
                  <button type='button' class='modal-fechar' onclick='fecharConfirmacao()' aria-label='Fechar'>&times;</button>
              </div>
              <p id='confirmacao-texto'></p>
              <div class='modal-acoes'>
                  <button type='button' onclick='fecharConfirmacao()'>Cancelar</button>
                  <button type='button' class='confirmar-exclusao' onclick='confirmarSim()'>Excluir</button>
              </div>
          </div>
      </div>
      <script src='../scripts/argos.js'></script>";
    }
?>
