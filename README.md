# Lists App API

API REST para gerenciamento colaborativo de listas, construída com Laravel 12. Permite criar, compartilhar e gerenciar listas com controle de concorrência via optimistic locking e sistema de convites com expiração.

## Stack

- **PHP 8.4+** / **Laravel 12**
- **PostgreSQL** (UUIDs como chave primária)
- **Laravel Sanctum** (autenticação via token)
- **PEST PHP** (testes)

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

## Autenticação

Registro anônimo via token. Todas as rotas protegidas exigem o header `Authorization: Bearer {token}`.

```
POST /api/v1/identities
```

```json
// Body opcional
{ "display_name": "Mae" }
// Response 200
{ "token": "1|abc123..." }
```

Uma identidade pode ter varios tokens, um por aparelho. Para usar a mesma identidade em outro aparelho, use o [pareamento de aparelhos](#parear-aparelhos).

Todas as rotas de recurso abaixo vivem sob o prefixo `/api/v1`.

## Endpoints

### Identidade

| Metodo | Rota | Descricao | Auth |
|--------|------|-----------|------|
| POST | `/api/v1/identities` | Criar usuario | Nao |
| GET | `/api/user` | Ver usuario autenticado | Sim |
| PATCH | `/api/v1/me` | Definir, trocar ou remover o apelido | Sim |
| POST | `/api/v1/identities/pairing-codes` | Gerar codigo para parear outro aparelho | Sim |
| POST | `/api/v1/identities/pair` | Trocar o codigo por um token da mesma identidade | Nao |

### Apelido

Cada identidade pode ter um apelido (`display_name`) opcional, de 1 a 40 caracteres, que aparece na lista de membros. Ele nao precisa ser unico. Pode ser informado no cadastro e alterado depois:

```json
// PATCH /api/v1/me
{ "display_name": "Pai" }
// Response 200
{ "user": { "uuid": "019c...", "display_name": "Pai" } }
```

O campo `display_name` e obrigatorio no body. Envie `null` (ou uma string vazia) para remover o apelido. Espacos nas pontas sao removidos, e mais de 40 caracteres retorna `422`. `GET /api/user` tambem retorna o `display_name`.

### Parear aparelhos

Como a identidade e anonima, o token e a unica forma de acesso. Para usar a mesma identidade em outro aparelho (trocar de celular, usar no celular e no computador), gere um codigo no aparelho que ja esta logado e informe esse codigo no aparelho novo.

```json
// POST /api/v1/identities/pairing-codes  (aparelho logado)
// Response 201
{ "pairing_code": { "code": "K7MQ2XPA", "expires_at": "2026-12-12T12:05:00Z" } }
```

```json
// POST /api/v1/identities/pair  (aparelho novo, sem token)
{ "code": "k7mq-2xpa" }
// Response 200
{ "token": "2|def456..." }
```

- O codigo tem 8 caracteres de um alfabeto sem simbolos ambiguos (sem `0/O` e `1/I`), vale 5 minutos e so pode ser usado uma vez. Gerar um codigo novo invalida o anterior. O front pode mostrar o codigo tambem como QR.
- Na troca, letras minusculas, espacos e hifens sao aceitos.
- Codigo errado, expirado ou ja usado retorna sempre `422` com a mesma mensagem, para nao revelar qual foi o caso.
- O banco guarda apenas o hash do codigo.
- O pareamento nao recupera uma identidade cujo unico aparelho ja foi perdido: e preciso ter um aparelho logado para gerar o codigo.

### Listas

| Metodo | Rota | Descricao | Auth |
|--------|------|-----------|------|
| GET | `/api/v1/lists` | Listar listas (`?filter=owned\|shared` opcional) | Sim |
| POST | `/api/v1/lists` | Criar lista | Sim |
| GET | `/api/v1/lists/{uuid}` | Ver lista com itens | Sim |
| PATCH | `/api/v1/lists/{uuid}` | Atualizar titulo | Sim |
| DELETE | `/api/v1/lists/{uuid}` | Deletar lista | Sim |

**Body (POST/PATCH):**
```json
{ "title": "Minha lista" }
```

No index, cada lista traz `role` (`owner` ou `editor`) com o papel do usuario autenticado. `filter=owned` retorna so as listas do usuario, `filter=shared` so as compartilhadas com ele. Valor invalido retorna `422`.

### Membros

| Metodo | Rota | Descricao | Auth |
|--------|------|-----------|------|
| GET | `/api/v1/lists/{list}/members` | Listar membros da lista | Sim |
| DELETE | `/api/v1/lists/{list}/members/{user}` | Remover membro (somente dono) | Sim |
| POST | `/api/v1/lists/{list}/leave` | Sair de uma lista compartilhada | Sim |

```json
// GET /api/v1/lists/{list}/members
// Response 200
{
    "members": [
        { "uuid": "019c...", "display_name": "Mae", "role": "owner", "is_owner": true, "joined_at": "2026-02-03T16:23:31Z" },
        { "uuid": "019d...", "display_name": null, "role": "editor", "is_owner": false, "joined_at": "2026-02-04T10:00:00Z" }
    ]
}
```

Remover membro e sair retornam `204`. O dono nao pode sair nem ser removido (`409`): para encerrar o compartilhamento, ele deve excluir a lista. Remover um usuario que nao e membro retorna `404`.

> Remover um membro nao revoga os convites: se ainda houver um convite ativo, ele pode entrar de novo. Revogue os convites (abaixo) se precisar.

### Itens

| Metodo | Rota | Descricao | Auth |
|--------|------|-----------|------|
| POST | `/api/v1/lists/{list}/items` | Adicionar item | Sim |
| POST | `/api/v1/lists/{list}/items/bulk` | Adicionar varios itens | Sim |
| PATCH | `/api/v1/lists/{list}/items/{item}` | Atualizar item | Sim |
| DELETE | `/api/v1/lists/{list}/items/{item}` | Deletar item | Sim |
| PATCH | `/api/v1/lists/{list}/items/{item}/toggle` | Alternar conclusao | Sim |
| POST | `/api/v1/lists/{list}/items/uncheck-all` | Desmarcar todos os itens concluidos | Sim |
| DELETE | `/api/v1/lists/{list}/items/completed` | Apagar todos os itens concluidos | Sim |

**Body (POST):**
```json
{ "name": "Comprar leite", "description": "Integral" }
```

**Body (POST bulk):**
```json
{ "items": [{ "name": "Comprar leite" }, { "name": "Comprar pao" }] }
```

**Body (PATCH):** requer `version` para optimistic locking
```json
{ "name": "Comprar leite desnatado", "description": "Marca X", "version": 1 }
```

**Reaproveitar a lista:** para listas que se repetem (como a compra da semana), as acoes em massa evitam recriar a lista do zero. As duas respondem `200` com a quantidade afetada e o estado completo dos itens depois da operacao, para o front substituir o estado local sem uma nova chamada.

```json
// POST /api/v1/lists/{list}/items/uncheck-all
{ "unchecked": 2, "items": [ /* todos os itens da lista */ ] }

// DELETE /api/v1/lists/{list}/items/completed
{ "deleted": 2, "items": [ /* itens restantes */ ] }
```

`uncheck-all` incrementa a `version` dos itens que desmarcou, como o `toggle`. Quem estiver com a versao antiga recebe `409` ao editar.

### Convites

| Metodo | Rota | Descricao | Auth |
|--------|------|-----------|------|
| GET | `/api/v1/lists/{list}/invitations` | Listar convites ativos (somente dono) | Sim |
| POST | `/api/v1/lists/{list}/invitations` | Criar convite | Sim |
| GET | `/api/v1/lists/{list}/invitations/{token}` | Ver convite | Nao |
| POST | `/api/v1/lists/{list}/invitations/{token}/accept` | Aceitar convite | Sim |
| DELETE | `/api/v1/lists/{list}/invitations/{token}` | Revogar convite (somente dono) | Sim |

**Listar convites:** retorna so os convites nao expirados e com usos disponiveis, no mesmo formato da criacao (com `token`, `uses` e `share_url`).

**Revogar convite:** retorna `204`. Depois disso, o token passa a responder `404`.

**Criar convite:**
```json
// POST /api/v1/lists/{list}/invitations
{ "max_uses": 5, "expires_in_minutes": 30 }
```

```json
// Response 200
{
    "invitation": {
        "uuid": "019c2450-f539-709e-b261-f19b171de042",
        "max_uses": 5,
        "created_at": "2026-02-03T16:23:31Z",
        "expires_at": "2026-02-03T16:28:31Z",
        "list_uuid": "019c2450-f539-709e-b261-f19b171dabcd",
        "share_url": "http://localhost/api/v1/lists/{list}/invitations/{token}"
    }
}
```

**Ver convite:** rota publica, pensada para pre-visualizar o convite (titulo + link de aceite) antes do usuario logar, como nos links de convite do Google Docs/Notion. A seguranca depende da entropia do token (128 bits).
```json
// GET /api/v1/lists/{list}/invitations/{token}
// Response 200
{
    "invitation": {
        "uuid": "019c2450-f539-709e-b261-f19b171de042",
        "max_uses": 5,
        "created_at": "2026-02-03T16:23:31Z",
        "expires_at": "2026-02-03T16:28:31Z",
        "list_title": "Minha lista",
        "accept_url": "http://localhost/api/v1/lists/{list}/invitations/{token}/accept"
    }
}
```

**Aceitar convite:**
```json
// POST /api/v1/lists/{list}/invitations/{token}/accept
// Response 200
{ "accepted": true }
```

Erros possiveis (`409`): convite expirado, limite de usos atingido, usuario ja e membro da lista, dono tentando aceitar o proprio convite. `404`: token invalido ou convite nao pertence a lista informada na URL.

## Concorrencia (Optimistic Locking)

Itens possuem um campo `version` que incrementa a cada atualizacao. O cliente deve enviar a versao atual ao atualizar — se outro usuario ja modificou o item, a API retorna `409 Conflict`.

1. Cliente le o item com `version: 1`
2. Cliente envia update com `version: 1`
3. Se a versao no banco ainda for `1`, o update ocorre e a versao sobe para `2`
4. Se ja foi alterado, retorna `409 Conflict`

## Permissoes

| Acao | Owner | Editor |
|------|-------|--------|
| Ver lista | Sim | Sim |
| Atualizar titulo | Sim | Nao |
| Deletar lista | Sim | Nao |
| Gerenciar itens | Sim | Sim |
| Desmarcar todos / apagar concluidos | Sim | Sim |
| Criar, listar e revogar convites | Sim | Nao |
| Ver membros | Sim | Sim |
| Remover membros | Sim | Nao |
| Sair da lista | Nao | Sim |

## Rate Limiting

| Escopo | Limite |
|--------|--------|
| API geral | 50 req/min |
| Criar identidade | 5 req/min |
| Gerar codigo de pareamento | 5 req/min por usuario |
| Trocar codigo de pareamento | 5 req/min por IP |
| Criar convites | 5 req/min |
| Aceitar convites | 5 req/min |

## Testes

```bash
php artisan test
```

## Arquitetura

```
Controllers (App\Http\Controllers\V1) -> Services -> Models
     |
FormRequests (validacao)
Policies (autorizacao)
Resources (transformacao JSON)
Exceptions (regras de negocio -> respostas HTTP)
```

- **Controllers:** versionados em `V1`, entrada da requisicao, autorizam via Policy (`$this->authorize()`) e delegam para Services
- **Services:** logica de negocio e transacoes; convites usam locking otimista via `UPDATE ... WHERE uses < max_uses` e constraint unica no banco para evitar condicoes de corrida; o pareamento usa o mesmo padrao (`UPDATE ... WHERE used_at IS NULL AND expires_at > now()`) para garantir codigo de uso unico
- **Policies:** autorizacao baseada em roles (owner/editor)
- **Resources:** transformam models em JSON com links HATEOAS
- **Exceptions:** exceções de dominio (`InvitationException` e subclasses, `ItemVersionMismatchException`, `OwnerCannotLeaveException`, `InvalidPairingCodeException`) traduzidas para status HTTP nos controllers
- **Route Model Binding escopado:** `{list}/{item}` e `{list}/{invitation}` usam `->scoped()`/`Route::scopeBindings()` para garantir que um recurso filho so resolve se pertencer ao pai informado na URL
