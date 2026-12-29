---
title: Introdução
slug: /developers
sidebar_position: 1
---

Esta secção destina-se a administradores de sistema responsáveis por uma
instalação do BoxSys e a programadores que integram outras aplicações com a
plataforma.

## Componentes

O BoxSys é constituído por duas aplicações:

- **Kernel:** concentra os dados e as regras de negócio e disponibiliza a API.
- **Portal:** aplicação web utilizada pelos utilizadores finais.

As aplicações de terceiros comunicam com o kernel através da API.

## Administração de sistemas

- **[Quick setup com Docker](quick-setup.md):** instalação numa única máquina,
  para avaliação.
- **[Deploy](../deploy/introduction.md):** arquitetura, requisitos e segurança de
  uma instalação.
- **[Configuração](../deploy/docker/configuration.md):** variáveis e portas.
- **[Operação](../deploy/docker/operation.md):** atualizações, cópias de segurança
  e diagnóstico.

## Integração de aplicações

- **[API](../api/introduction.md):** endpoints, formato das mensagens e erros.
- **[Autenticação](../api/authentication.md):** obtenção e utilização de tokens.
- **[SDK](../sdk/introduction.md):** cliente da API para TypeScript.
