# GameHub

O GameHub é uma aplicação web para descobrir jogos, consultar informações e preços e organizar uma lista pessoal de favoritos. O projeto utiliza PHP para as páginas e operações do servidor, JavaScript para as interações da interface e MySQL para contas e favoritos.

## Funcionalidades

- Pesquisa e navegação por jogos e informações fornecidas pela RAWG.
- Consulta de preços: IsThereAnyDeal quando configurado ou Steam como alternativa.
- Cadastro e login com senha armazenada como hash e sessão PHP.
- Favoritos persistidos no banco e separados por usuário.
- Comparação de jogos no navegador.
- Painel administrativo para gerenciar usuários, disponível somente para a conta de ID `1`.

O painel administrativo não exibe senhas nem favoritos e não gerencia o catálogo de jogos. A exclusão de uma conta remove também os favoritos associados por causa da relação em cascata no banco.

## Tecnologias

- PHP 7.3 ou superior
- MySQL ou MariaDB com InnoDB
- Apache com `mod_rewrite`
- PDO MySQL e cURL habilitados no PHP
- JavaScript e CSS sem dependências de build
- RAWG API para dados de jogos
- IsThereAnyDeal API e Steam para consulta de preços

## Instalação local

### 1. Obter o projeto

```bash
git clone https://github.com/BrenoNevess/GameHub.git
cd GameHub
```

No XAMPP para Windows, o projeto pode ficar em `C:\xampp\htdocs\GameHub`. Depois de iniciar o Apache, acesse `http://localhost/GameHub/`.

### 2. Criar e preparar o banco

Crie um banco MySQL/MariaDB chamado `gamehub`, com codificação `utf8mb4`. Por exemplo:

```sql
CREATE DATABASE gamehub
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
```

Selecione esse banco no phpMyAdmin e importe [`database/001_users_favorites.sql`](database/001_users_favorites.sql). Esse script cria as tabelas `usuario` e `favoritos`; ele não cria o banco de dados.

O script fornecido é para uma instalação nova. Se você já tem dados ou tabelas antigas, faça backup e planeje a migração antes de aplicar alterações ao banco.

### 3. Configurar a conexão com o banco

O projeto lê estas variáveis de ambiente:

| Variável | Padrão | Descrição |
|---|---|---|
| `GAMEHUB_DB_HOST` | `127.0.0.1` | Endereço do servidor MySQL/MariaDB |
| `GAMEHUB_DB_NAME` | `gamehub` | Nome do banco |
| `GAMEHUB_DB_PORT` | `3307` | Porta do banco |
| `GAMEHUB_DB_USER` | `root` | Usuário do banco |
| `GAMEHUB_DB_PASSWORD` | vazio | Senha do banco |

Configure as variáveis no ambiente usado pelo Apache e reinicie o serviço. Confira especialmente a porta: instalações XAMPP podem usar uma porta diferente de `3307`. Em produção, configure credenciais próprias e uma senha para o usuário do banco.

A conexão é definida em [`Model/DAO/conexao.php`](Model/DAO/conexao.php).

### 4. Configurar as APIs de jogos e preços

Configure as variáveis no ambiente do Apache:

- `RAWG_API_KEY` — necessária para pesquisar jogos e consultar detalhes na RAWG.
- `ITAD_API_KEY` — opcional; permite consultar preços em várias lojas pela IsThereAnyDeal. Sem ela, o sistema usa a consulta de preços da Steam.

Mantenha essas chaves no servidor; não as coloque em JavaScript, HTML ou no controle de versão. Reinicie o Apache após configurar as variáveis.

## Conta administrativa

O usuário com ID `1` é reconhecido como administrador. Em um banco novo, crie deliberadamente a primeira conta para que ela receba esse ID; ela terá acesso ao painel em `View/painel-adm.php`. Em uma instalação existente, confirme que a conta de ID `1` é a conta correta antes de disponibilizar o site.

O painel permite cadastrar, pesquisar, editar e excluir contas. O acesso é validado no servidor e as operações de alteração usam proteção CSRF.

## API

A API do projeto fornece dados de jogos e consulta de preços:

| Método | Rota | Descrição |
|---|---|---|
| `GET` | `/api/games` | Pesquisa jogos na RAWG |
| `GET` | `/api/games/{rawg_id}` | Consulta detalhes de um jogo |
| `POST` | `/api/games/prices` | Consulta preços por título |

As rotas amigáveis usam o arquivo [`api/.htaccess`](api/.htaccess) e exigem `mod_rewrite` habilitado no Apache. A documentação da API está em [`api/README.md`](api/README.md).

Cadastro, login e favoritos são tratados pelo PHP principal, não pela API de jogos. O endpoint de favoritos é `Control/favoritos.php`; ele exige uma sessão autenticada para listar, adicionar ou remover jogos.

## Estrutura do projeto

```text
Control/       Regras de negócio e endpoint de favoritos
Model/         Sessões, entidades e acesso ao banco
View/          Páginas do site, autenticação e painel administrativo
Scripts/       Interações e carregamento de jogos no navegador
Styles/        Estilos das páginas
api/           API de jogos e preços
database/      Esquema SQL para instalação nova
```

## Segurança

- Senhas são armazenadas com `password_hash()` e verificadas com `password_verify()`.
- A sessão guarda o identificador do usuário e dados básicos, não a senha.
- Formulários e operações que alteram dados validam tokens CSRF.
- Favoritos são associados ao ID da sessão; o cliente não escolhe o usuário dono do registro.
- Configure as chaves de API e credenciais do banco somente no ambiente do servidor.
