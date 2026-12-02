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

        echo "<input type='checkbox' id='menu-alternar' class='menu-alternar'>";
        echo "<label for='menu-alternar' class='botao-menu' aria-label='Abrir ou fechar menu'>
                <span class='icone-abrir'>&#9776;</span><span class='icone-fechar'>&times;</span>
              </label>";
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

    /*
     * Confirmação de exclusão feita só com PHP + CSS (:target), sem JavaScript.
     *
     * 1. O botão "Excluir" é um link GET para a própria página com
     *    ?excluir=<tipo>&id_excluir=<id>#modal-confirmacao (os filtros atuais da URL são mantidos).
     * 2. A página confere o pedido com pedido_exclusao('<tipo>') e, se houver,
     *    chama modal_confirmacao(), que monta o formulário POST que realmente exclui.
     */
    function url_pagina(array $adicionar = array(), array $remover = array()){
      $parametros = $_GET;
      foreach ($remover as $chave) {
        unset($parametros[$chave]);
      }
      $parametros = array_merge($parametros, $adicionar);
      return basename($_SERVER['PHP_SELF']) . (count($parametros) > 0 ? "?" . http_build_query($parametros) : "");
    }

    function link_excluir($tipo, $id, $texto = "Excluir"){
      $url = url_pagina(array("excluir" => $tipo, "id_excluir" => (int) $id)) . "#modal-confirmacao";
      return "<a href='" . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . "' class='botao perigo'>" . $texto . "</a>";
    }

    function pedido_exclusao($tipo){
      if (isset($_GET['excluir'], $_GET['id_excluir']) && $_GET['excluir'] === $tipo) {
        return max(0, (int) $_GET['id_excluir']);
      }
      return 0;
    }

    function modal_confirmacao($action, $mensagem, array $campos, $ancora_cancelar = ""){
      $url_cancelar = url_pagina(array(), array("excluir", "id_excluir")) . $ancora_cancelar;

      echo "<div id='modal-confirmacao' class='modal-fundo'>
              <div class='modal-janela'>
                  <div class='modal-topo'>
                      <h3>Confirmar exclusão</h3>
                      <a href='" . htmlspecialchars($url_cancelar, ENT_QUOTES, 'UTF-8') . "' class='modal-fechar' aria-label='Fechar'>&times;</a>
                  </div>
                  <p>" . htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8') . "</p>
                  <form method='post' action='" . htmlspecialchars($action, ENT_QUOTES, 'UTF-8') . "'>";
      foreach ($campos as $nome => $valor) {
        echo "<input type='hidden' name='" . htmlspecialchars($nome, ENT_QUOTES, 'UTF-8') . "' value='" . htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8') . "'>";
      }
      echo "      <div class='modal-acoes'>
                      <a href='" . htmlspecialchars($url_cancelar, ENT_QUOTES, 'UTF-8') . "' class='botao botao-secundario'>Cancelar</a>
                      <button type='submit' class='confirmar-exclusao'>Excluir</button>
                  </div>
                  </form>
              </div>
            </div>";
    }

    function rodape(){
      echo "
      <footer class='rodape'>
          <p>&copy; 2026 Argos &middot; Argos vê. O técnico resolve.</p>
      </footer>
      <script src='../scripts/argos.js'></script>";
    }
?>
