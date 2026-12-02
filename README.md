# Argos

Sistema web para relatar e acompanhar problemas nos laboratórios da instituição.
O aluno registra o problema (com foto, se quiser), o técnico define a prioridade e
acompanha até a solução, e o administrador gerencia os cadastros e consulta relatórios.

Projeto de Curricularização da Extensão: 4º semestre de ADS, Programação Web (PHP) e
Banco de Dados (MySQL).

## Sobre o nome

**Argos** é inspirado em Argos Panoptes ("o que tudo vê"), o gigante da mitologia grega
que tinha cem olhos. Segundo o mito, enquanto alguns olhos dormiam, outros permaneciam
abertos, e por isso nada escapava à sua vigilância.

O nome combina com o objetivo do sistema: dar à instituição olhos em todos os cantos.
Cada aluno que enxerga um problema em um laboratório, sala de aula ou banheiro e o
registra se torna um dos olhos de Argos. O técnico recebe o aviso e resolve, e o
administrador acompanha tudo por relatórios.

> Argos vê. O técnico resolve.

## O que cada nível de usuário faz

| Nível | Pode fazer |
|---|---|
| **Solicitante** (aluno ou professor) | Relatar problema, anexar, trocar e remover a foto do chamado, acompanhar os próprios chamados |
| **Técnico** | Ver todos os chamados, filtrar, alterar status e prioridade, consultar relatórios |
| **Administrador** | Tudo o que o técnico faz, mais: excluir chamados, gerenciar a foto de qualquer chamado, gerenciar usuários (nível e reset de senha), laboratórios, dispositivos, categorias e cursos |

Quem cria a conta pela tela de cadastro entra como **Solicitante**. O administrador
promove a Técnico ou Administrador em **Usuários → Alterar nível**.

## Requisitos

- PHP 8.1 ou superior, com as extensões `mysqli`, `mbstring` e `fileinfo` (o XAMPP já traz)
- MySQL 8 ou MariaDB 10.4 ou superior
- Servidor web com PHP (Apache do XAMPP, por exemplo)

## Instalação (XAMPP)

1. **Copie o projeto** para a pasta `htdocs` do XAMPP, com o nome `Argos`:
   ```bash
   cd C:\xampp\htdocs
   git clone https://github.com/IuryNi/Argos.git
   ```
2. **Inicie** o Apache e o MySQL no painel do XAMPP.
3. **Crie o banco.** No phpMyAdmin (`http://localhost/phpmyadmin`), abra a aba **Importar**
   e envie o arquivo `docs/Banco de Dados/Script completo - bd_argos.sql`.
   Ele cria o banco `bd_argos` com tabelas, views, procedures, trigger e o administrador.
   > Atenção: o script apaga o banco `bd_argos` se ele já existir.
4. **Dados de teste (opcional).** Para ter laboratórios, usuários e chamados de exemplo,
   importe em seguida `docs/Banco de Dados/Inserts de teste - bd_argos.sql`.
5. **Confira a conexão** em `conecta.php`. O padrão é o do XAMPP (usuário `root`, sem senha):
   ```php
   $comp  = "localhost";
   $user  = "root";
   $senha = "";
   $db    = "bd_argos";
   ```
6. **Acesse** `http://localhost/Argos/`.

Pela linha de comando, os passos 3 e 4 ficam assim:
```bash
mysql -u root < "docs/Banco de Dados/Script completo - bd_argos.sql"
mysql -u root < "docs/Banco de Dados/Inserts de teste - bd_argos.sql"
```

> No Linux, a pasta `imagens/imagens_relatos/` precisa ter permissão de escrita para o
> servidor web, para que o upload de fotos funcione.

## Primeiro acesso

| Usuário | E-mail | Senha |
|---|---|---|
| Administrador | `admin@argos.com` | `admin123` |

Com os **dados de teste** importados, também existem estes usuários, todos com a senha `123456`:

| Nível | E-mails |
|---|---|
| Técnico | `carlos.tecnico@argos.com`, `fernanda.tecnica@argos.com` |
| Solicitante | `ricardo.alves@argos.com`, `ana.souza@argos.com`, `bruno.lima@argos.com`, `juliana.costa@argos.com`, `pedro.santos@argos.com`, `mariana.oliveira@argos.com` |

Quando o administrador usa **Resetar senha**, a senha do usuário volta a ser `Argos@123`.

## Manual e vídeo

- **Manual de utilização:** [`docs/Manual/Manual_Argos.pdf`](docs/Manual/Manual_Argos.pdf), com o
  passo a passo de cada operação, com capturas de tela, separado por nível de usuário
- **Vídeo do sistema funcionando:** https://youtu.be/Dxd4YJBu6qM

## Estrutura de pastas

```
Argos/
├── index.php              página inicial
├── conecta.php            conexão com o banco
├── paginas/               telas do sistema (cabeçalho e rodapé em cabecalho-rodape.php)
├── validacoes/            processamento dos formulários (login, cadastro, chamado, imagem...)
├── styles/argos.css       estilo do sistema
├── scripts/argos.js       JavaScript só de apresentação (o sistema funciona sem ele)
├── imagens/
│   ├── imagens_relatos/   fotos enviadas pelos usuários (fora do Git)
│   └── exemplos/          fotos ilustrativas usadas pelos dados de teste
└── docs/
    ├── Banco de Dados/    scripts SQL, modelos conceitual e lógico, documentação das procedures
    └── Manual/            manual de utilização (PDF)
```

## Banco de dados

Arquivos em `docs/Banco de Dados/`:

| Arquivo | Para que serve |
|---|---|
| `Script completo - bd_argos.sql` | **Use este para instalar.** Cria tudo de uma vez |
| `Inserts de teste - bd_argos.sql` | Dados de exemplo (opcional) |
| `DUMP - bd_argos.sql` | Parte 1 do script completo: tabelas e dados iniciais |
| `Procedures e Views - bd_argos.sql` | Parte 2 do script completo: views, procedures e trigger |
| `Procedures e Views.md` | Explicação de cada view, procedure e do trigger |
| `Modelo Conceitual/Lógico Argos - v1` | Diagramas do banco (`.brM3` e `.png`) |

## Segurança

- Senhas guardadas com SHA-256, usando o e-mail (login) como salt
- Todas as consultas com dados do usuário usam prepared statements (`mysqli_prepare`)
- Saídas escapadas com `htmlspecialchars` contra XSS
- Cada página confere o nível do usuário; o solicitante só vê os próprios chamados
- Upload de imagem validado no servidor: até 2 MB e só JPG, PNG ou WEBP, conferidos pelo conteúdo do arquivo

## Regras do projeto

- PHP **procedural**: não usar `class`, `new`, `->` nem `PDO`
- Banco de dados MySQL ou MariaDB, com funções `mysqli_*`
- CSS próprio, sem framework
- JavaScript só para apresentação: validações e regras ficam no PHP
- Todo dado entra pela interface de cadastro
