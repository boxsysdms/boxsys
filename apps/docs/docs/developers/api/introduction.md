---
title: Introdução à API
sidebar_label: Introdução
sidebar_position: 1
---

O BoxSys disponibiliza uma API REST em JSON, através da qual outras aplicações
acedem à plataforma. O endereço base corresponde ao endereço público do kernel em
cada instalação. Nos exemplos é utilizado `https://api.example.com`.

As aplicações em TypeScript podem utilizar o [SDK](../sdk/introduction.md), que
implementa as convenções descritas nesta página.

## Endpoints

| Método | Caminho                | Descrição                       | Autenticação    |
| ------ | ---------------------- | ------------------------------- | --------------- |
| `GET`  | `/up`                  | Estado do kernel                | Nenhuma         |
| `POST` | `/tokens`              | Criação de um token             | Nenhuma         |
| `GET`  | `/sanctum/csrf-cookie` | Criação do cookie de CSRF       | Nenhuma         |
| `POST` | `/login`               | Início de uma sessão web        | Nenhuma         |
| `POST` | `/logout`              | Fim da sessão web               | Sessão          |
| `GET`  | `/user`                | Dados do utilizador autenticado | Token ou sessão |

## Formato dos pedidos

| Cabeçalho       | Valor              | Utilização                     |
| --------------- | ------------------ | ------------------------------ |
| `Accept`        | `application/json` | Todos os pedidos               |
| `Content-Type`  | `application/json` | Pedidos com corpo              |
| `Authorization` | `Bearer <token>`   | Pedidos autenticados com token |

## Formato das respostas

Os recursos são devolvidos na propriedade `data`:

```json
{
  "data": {
    "uuid": "01a2c1a1-29b0-7b7c-a86c-ada424eac1da",
    "name": "Maria Silva"
  }
}
```

As datas são representadas em texto, no formato ISO 8601 e em UTC.

## Erros

As respostas de erro incluem a propriedade `message`. Os erros de validação
incluem ainda `errors`, com as mensagens de cada campo:

```json
{
  "message": "The password field is required.",
  "errors": {
    "password": ["The password field is required."]
  }
}
```

| Código | Significado                                                           |
| ------ | --------------------------------------------------------------------- |
| `401`  | Autenticação ausente ou inválida                                      |
| `404`  | Caminho inexistente                                                   |
| `419`  | Token de CSRF ausente ou inválido                                     |
| `422`  | Dados inválidos ou credenciais incorretas                             |
| `429`  | Limite de tentativas excedido, com o tempo de espera em `Retry-After` |

As mensagens destinam-se a leitura humana e podem mudar. A lógica das aplicações
deve basear-se no código de estado e nos nomes dos campos em `errors`.

## Utilização a partir do browser

A API ainda não aceita pedidos de páginas servidas a partir de outra origem, por
falta de configuração de CORS. As aplicações web de terceiros devem comunicar com
a API a partir do seu próprio servidor.

## Coleção do Bruno

Os pedidos da API e exemplos de respostas estão disponíveis numa coleção para o
[Bruno](https://www.usebruno.com), na pasta
[`docs/api-collections/kernel`](https://github.com/boxsysdms/boxsys/tree/main/docs/api-collections/kernel)
do repositório do BoxSys.

O ficheiro `.env` da coleção, criado a partir de `.env.example`, define o endereço
do kernel em `KERNEL_URL`. Após a seleção do ambiente `local`, o pedido **Issue
Token** cria um token, que é utilizado automaticamente nos pedidos seguintes. O
email e a password do pedido devem ser substituídos pelos de um utilizador da
instalação.
