---
title: Introdução ao deploy
sidebar_label: Introdução
sidebar_position: 1
---

O BoxSys é distribuído em imagens Docker e instalado com o Docker Compose. Esta
página descreve a arquitetura de uma instalação e as medidas de segurança
necessárias para a disponibilizar na rede.

## Arquitetura

| Serviço                   | Função                                            | Obrigatório |
| ------------------------- | ------------------------------------------------- | ----------- |
| Kernel                    | Responde aos pedidos à API                        | Sim         |
| Worker                    | Executa as tarefas em segundo plano do kernel     | Sim         |
| Portal                    | Serve a aplicação web                             | Sim         |
| PostgreSQL                | Armazena os dados                                 | Sim         |
| Redis                     | Suporta a cache, as filas de tarefas e as sessões | Sim         |
| Prometheus, Loki, Grafana | Apoiam a monitorização                            | Não         |

O kernel e o portal são os únicos serviços que precisam de ser acessíveis aos
utilizadores e às aplicações externas. Os restantes destinam-se a utilização
interna.

## Imagens

As imagens são publicadas no GitHub Container Registry e não requerem
autenticação:

- `ghcr.io/boxsysdms/boxsys/kernel`
- `ghcr.io/boxsysdms/boxsys/portal`

:::note[Versões disponíveis]

Atualmente está disponível apenas a versão de pré-visualização, com a tag
`preview`. Pode sofrer alterações incompatíveis e não é recomendada para dados
críticos.

:::

## Segurança

A configuração de exemplo destina-se a uma instalação acessível apenas a partir da
própria máquina. As medidas seguintes são necessárias antes de a disponibilizar na
rede.

### Credenciais

As passwords da base de dados, do Redis e do Grafana têm valores de exemplo
públicos e devem ser substituídas antes do primeiro arranque. Cada instalação deve
ter uma chave `KERNEL_APP_KEY` própria.

O ficheiro `.env` reúne todas as credenciais, pelo que o seu acesso deve ser
restrito aos administradores.

### HTTPS

Os serviços comunicam por HTTP. O TLS deve ser assegurado por um reverse proxy,
que encaminha os pedidos para as portas do kernel e do portal. A variável
`KERNEL_APP_URL` deve conter o endereço público do kernel, com `https://`.

### Acesso à rede

Por omissão, as portas são publicadas apenas em `127.0.0.1`. Este valor é adequado
quando o reverse proxy se encontra na mesma máquina e impede o acesso externo à
base de dados e ao Redis.

O kernel confia nos cabeçalhos `X-Forwarded-*` de qualquer origem. Por este
motivo, só deve ser acessível através do proxy.

### Mensagens de erro

A variável `KERNEL_APP_DEBUG` deve manter o valor `false`. O valor `true` expõe
detalhes internos nas respostas de erro.
