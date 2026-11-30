# API de jogos

A API fornece informações de jogos da RAWG e consultas de preços. Cadastro,
login e favoritos são tratados pelo PHP principal, usando sessão e as tabelas
`usuario` e `favoritos`.

## Preparação

1. Para uma instalação nova, execute
   [`database/001_users_favorites.sql`](../database/001_users_favorites.sql).
2. Para uma instalação que já usa as tabelas da API antiga, faça backup e
   execute [`database/002_migrate_api_data.sql`](../database/002_migrate_api_data.sql).
   Confira os usuários e favoritos migrados antes de executar
   [`database/003_drop_legacy_api_tables.sql`](../database/003_drop_legacy_api_tables.sql).
   O preflight de e-mails duplicados comentado no início da migração precisa
   retornar vazio. Contas antigas existentes apenas em `usuario` não possuem
   senha migrável; um administrador precisa definir uma senha para essas contas
   antes que possam entrar.
3. Configure `RAWG_API_KEY` como variável de ambiente do Apache e reinicie o
   Apache. A chave permanece no servidor.
4. Configure `ITAD_API_KEY` para consultar lojas pela IsThereAnyDeal. Sem essa
   chave, a consulta usa os preços regionais da Steam.
5. Confira se `Model/DAO/conexao.php` aponta para o banco correto.

As rotas amigáveis dependem de `mod_rewrite` e do `.htaccess permitido no
Apache`. Como alternativa, use `api/index.php?route=games` e ajuste `route`
para o caminho desejado.

## Rotas

| Método | Caminho | Descrição |
|---|---|---|
| GET | `/api/games?search=zelda&page=1&page_size=20` | Pesquisa jogos na RAWG |
| GET | `/api/games/{rawg_id}` | Busca detalhes de um jogo na RAWG |
| POST | `/api/games/prices` | Consulta preços atuais por título |

O catálogo aceita `search`, `genres`, `parent_platforms`, `ordering` e `page`.
Cada resposta traz até 20 jogos e informa `pagination.has_more`.

A comparação de preços recebe `{"games":[{"title":"Portal 2","steam_app_id":620}]}`.
Com `ITAD_API_KEY`, consulta várias lojas no país `BR`; sem ela, consulta preços
regionais da Steam. As ofertas incluem loja, moeda e link. Sem correspondência,
`matched` será `false`; sem oferta atual, `price` será `null`.
