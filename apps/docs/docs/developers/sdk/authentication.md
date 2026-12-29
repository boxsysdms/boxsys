---
title: Autenticação com o SDK
sidebar_label: Autenticação
sidebar_position: 2
---

O SDK suporta os dois métodos de autenticação da
[API](../api/authentication.md). A escolha depende do local de execução:

- **Token:** servidores, scripts e aplicações móveis.
- **Sessão web:** aplicações web servidas com a mesma instalação. A autenticação
  baseia-se em cookies e nenhum token fica acessível ao JavaScript da página.

Quando o cliente tem um token, este é utilizado em todos os pedidos. Na sua
ausência, é utilizada a sessão web.

## Autenticação com token

O método `issueToken` cria um token e associa-o ao cliente:

```ts
import { createClient } from "@boxsys/sdk";

const client = createClient({ baseUrl: "https://api.example.com" });

const { token } = await client.auth.issueToken({
  email: "utilizador@example.com",
  password: "password-segura",
  device_name: "Aplicação móvel",
});
```

A API não volta a apresentar o valor do token, que deve ser guardado num local
seguro. Nas execuções seguintes, é fornecido na criação do cliente:

```ts
import { createClient } from "@boxsys/sdk";

export function createClientWithToken(token: string) {
  return createClient({ baseUrl: "https://api.example.com", token });
}
```

:::warning[Fim da autenticação com token]

O método `logout` apenas descarta o token do cliente. Como o kernel ainda não
permite revogar tokens, o token permanece válido e deve ser eliminado do local
onde foi guardado.

:::

## Autenticação com sessão web

No browser, os métodos `login` e `logout` controlam a sessão:

```ts
import { createClient } from "@boxsys/sdk";

const client = createClient({ baseUrl: "https://api.example.com" });

await client.auth.login({
  email: "utilizador@example.com",
  password: "password-segura",
  remember: true,
});

const user = await client.auth.getUser();

await client.auth.logout();
```

A proteção de CSRF é gerida pelo SDK. O cookie é obtido antes do primeiro pedido
que o exige e, se tiver expirado, é renovado e o pedido é repetido uma vez.

:::warning[Limitação atual]

A autenticação por sessão ainda não funciona quando a aplicação e o kernel têm
origens diferentes. A causa está descrita em
[Domínios autorizados](../api/authentication.md#domínios-autorizados).

:::

## Verificação da autenticação

Na ausência de autenticação, o método `getUser` lança um erro com o código `401`.
A função seguinte converte esse caso em `null`:

```ts
import { ApiError, type Client } from "@boxsys/sdk";

export async function getCurrentUser(client: Client) {
  try {
    return await client.auth.getUser();
  } catch (error) {
    if (error instanceof ApiError && error.status === 401) {
      return null;
    }

    throw error;
  }
}
```
