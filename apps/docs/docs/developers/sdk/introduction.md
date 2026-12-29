---
title: Introdução ao SDK
sidebar_label: Introdução
sidebar_position: 1
---

O SDK do BoxSys é um cliente da [API](../api/introduction.md) para aplicações em
TypeScript. Gere a autenticação e a proteção de CSRF, converte as respostas de
erro em exceções e devolve dados com tipos. Atualmente, abrange a autenticação e a
consulta do utilizador autenticado.

:::warning[Disponibilidade]

O package `@boxsys/sdk` ainda não está publicado no npm. Até à sua publicação, a
integração deve ser feita diretamente através da [API](../api/introduction.md).

:::

## Criação do cliente

A função `createClient` devolve um cliente associado a uma instalação do BoxSys. O
exemplo seguinte cria um token e obtém o utilizador autenticado:

```ts
import { createClient } from "@boxsys/sdk";

const client = createClient({ baseUrl: "https://api.example.com" });

await client.auth.issueToken({
  email: "utilizador@example.com",
  password: "password-segura",
  device_name: "Integração ERP",
});

const user = await client.auth.getUser();

console.log(user.name); // Maria Silva
```

### Opções

| Opção     | Tipo                     | Descrição                                                  |
| --------- | ------------------------ | ---------------------------------------------------------- |
| `baseUrl` | `string`                 | Endereço público do kernel (obrigatória)                   |
| `token`   | `string`                 | Token existente. Na sua ausência, é utilizada a sessão web |
| `headers` | `Record<string, string>` | Cabeçalhos adicionais, enviados em todos os pedidos        |
| `fetch`   | `typeof fetch`           | Implementação alternativa de `fetch`, útil em testes       |

:::warning[Utilização em servidores]

O cliente guarda o token em memória. Num servidor, deve ser criado um cliente por
pedido ou por utilizador. Um cliente partilhado pode executar pedidos com a
identidade de outro utilizador.

:::

## Métodos disponíveis

| Método                   | Descrição                                       | Resultado        |
| ------------------------ | ----------------------------------------------- | ---------------- |
| `auth.issueToken(input)` | Cria um token e utiliza-o nos pedidos seguintes | `Promise<Token>` |
| `auth.login(input)`      | Inicia uma sessão web                           | `Promise<void>`  |
| `auth.logout()`          | Termina a sessão web ou descarta o token        | `Promise<void>`  |
| `auth.getUser()`         | Obtém o utilizador autenticado                  | `Promise<User>`  |

Os dados do utilizador têm as propriedades seguintes:

| Propriedade         | Tipo             | Descrição                                                              |
| ------------------- | ---------------- | ---------------------------------------------------------------------- |
| `uuid`              | `string`         | Identificador único                                                    |
| `name`              | `string`         | Nome                                                                   |
| `email`             | `string`         | Endereço de email                                                      |
| `email_verified_at` | `string \| null` | Data de verificação do email, em ISO 8601, ou `null` se não verificado |
