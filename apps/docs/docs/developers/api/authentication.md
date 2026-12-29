---
title: Autenticação
sidebar_position: 2
---

A API suporta dois métodos de autenticação. O token é o método indicado para a
integração de aplicações de terceiros.

| Método     | Utilização                                     | Funcionamento                          |
| ---------- | ---------------------------------------------- | -------------------------------------- |
| Token      | Servidores, scripts e aplicações móveis        | Token no cabeçalho `Authorization`     |
| Sessão web | Aplicações web servidas com a mesma instalação | Cookie de sessão, com proteção de CSRF |

Ambos requerem o email e a password de um utilizador da instalação. O pedido é
sempre executado em nome desse utilizador.

## Token

### Criação

`POST /tokens`

| Campo         | Tipo  | Regras                                        |
| ------------- | ----- | --------------------------------------------- |
| `email`       | Texto | Obrigatório, email válido, até 255 caracteres |
| `password`    | Texto | Obrigatório, até 255 caracteres               |
| `device_name` | Texto | Obrigatório, até 255 caracteres               |

O campo `device_name` identifica o dispositivo ou a aplicação a que o token se
destina.

```bash
curl -X POST https://api.example.com/tokens \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"email": "utilizador@example.com", "password": "password-segura", "device_name": "Integração ERP"}'
```

A resposta tem o código `201` e contém o token:

```json
{
  "data": {
    "token": "1|plain-text-token"
  }
}
```

O valor do token só é apresentado nesta resposta e deve ser guardado num local
seguro.

:::warning[Validade dos tokens]

Os tokens não expiram e a API ainda não permite revogá-los. Um token exposto
mantém o acesso à conta. Para integrações, é recomendada a criação de um
utilizador dedicado.

:::

### Utilização

O token é enviado no cabeçalho `Authorization` de cada pedido:

```bash
curl https://api.example.com/user \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <token>"
```

## Sessão web

### Início da sessão

O início da sessão requer dois pedidos:

1. `GET /sanctum/csrf-cookie`, que cria o cookie `XSRF-TOKEN` e responde com o
   código `204`.
2. `POST /login`, com o valor do cookie no cabeçalho `X-XSRF-TOKEN`. O valor deve
   ser previamente descodificado com `decodeURIComponent`.

O pedido de login aceita os campos seguintes:

| Campo      | Tipo     | Regras                                        |
| ---------- | -------- | --------------------------------------------- |
| `email`    | Texto    | Obrigatório, email válido, até 255 caracteres |
| `password` | Texto    | Obrigatório, até 255 caracteres               |
| `remember` | Booleano | Opcional, prolonga a sessão                   |

A resposta tem o código `200`:

```json
{
  "two_factor": false
}
```

### Pedidos seguintes

O browser envia o cookie de sessão automaticamente. Todos os pedidos `POST`
requerem também o cabeçalho `X-XSRF-TOKEN`. Como o valor do cookie muda ao longo
da sessão, deve ser lido antes de cada pedido.

O código `419` indica que o token de CSRF deixou de ser válido. Nesse caso, é
necessário obter um novo cookie e repetir o pedido.

### Fim da sessão

`POST /logout` termina a sessão e responde com o código `204`, ou `401` na
ausência de uma sessão ativa.

### Domínios autorizados

A autenticação por sessão só é aceite em pedidos provenientes de domínios
autorizados. Por omissão, são os endereços locais e o domínio definido em
`KERNEL_APP_URL`. Os restantes domínios são definidos pelo administrador na
[configuração avançada](../deploy/docker/configuration.md#configuração-avançada).

:::warning[Limitação atual]

As sessões ainda não funcionam quando a aplicação web e o kernel têm origens
diferentes, mesmo que o domínio esteja autorizado, por falta de configuração de
CORS.

:::

## Utilizador autenticado

`GET /user` aceita ambos os métodos de autenticação e responde com o código `200`:

```json
{
  "data": {
    "uuid": "01a2c1a1-29b0-7b7c-a86c-ada424eac1da",
    "name": "Maria Silva",
    "email": "utilizador@example.com",
    "email_verified_at": "2026-12-29T11:48:14.000000Z"
  }
}
```

A propriedade `email_verified_at` tem o valor `null` enquanto o email não for
verificado.

## Limite de tentativas

Os endpoints `/tokens` e `/login` partilham um limite de 5 tentativas por minuto,
por email e endereço IP. Os pedidos que excedem o limite recebem o código `429`,
com o tempo de espera, em segundos, no cabeçalho `Retry-After`.
