---
title: Tratamento de erros
sidebar_position: 3
---

As respostas de erro do kernel são convertidas em exceções. O SDK define duas
classes:

| Classe            | Origem                       | Propriedades                  |
| ----------------- | ---------------------------- | ----------------------------- |
| `ValidationError` | Respostas com o código `422` | `status`, `message`, `errors` |
| `ApiError`        | Restantes respostas de erro  | `status`, `message`           |

A classe `ValidationError` estende `ApiError`, pelo que deve ser verificada em
primeiro lugar:

```ts
import { ApiError, type Client, ValidationError } from "@boxsys/sdk";

export async function logIn(client: Client, email: string, password: string) {
  try {
    await client.auth.login({ email, password });
  } catch (error) {
    if (error instanceof ValidationError) {
      return error.errors.email?.[0] ?? error.message;
    }

    if (error instanceof ApiError && error.status === 429) {
      return "Limite de tentativas excedido.";
    }

    throw error;
  }
}
```

O significado de cada código está descrito na
[introdução à API](../api/introduction.md#erros).

## Erros de validação

A propriedade `errors` associa cada campo inválido a uma lista de mensagens:

```json
{
  "email": ["The email field is required."],
  "password": ["The password field is required."]
}
```

As credenciais incorretas também originam um `ValidationError`, com a mensagem
associada ao campo `email`.

## Falhas de rede

Quando o pedido não chega ao kernel, não existe código de estado e o SDK propaga
o erro original do `fetch`, habitualmente um `TypeError`. No browser, os erros de
CORS manifestam-se da mesma forma.
