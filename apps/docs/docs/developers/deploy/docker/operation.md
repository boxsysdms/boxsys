---
title: Operação
sidebar_position: 2
---

Os comandos desta página são executados na pasta `deploy/docker`. O script
`compose.sh` recebe a versão instalada, `preview`, seguida dos argumentos do
`docker compose`.

## Arranque e paragem

| Operação            | Comando                                    |
| ------------------- | ------------------------------------------ |
| Arranque            | `sh compose.sh preview up -d --wait`       |
| Paragem             | `sh compose.sh preview --profile "*" down` |
| Estado dos serviços | `sh compose.sh preview ps`                 |

A paragem remove os contentores e conserva os dados. Os serviços ativos são
reiniciados automaticamente com o Docker.

## Atualização

Antes de uma atualização, é recomendada uma
[cópia de segurança](#cópias-de-segurança). Os comandos seguintes atualizam os
ficheiros de instalação e as imagens:

```bash
git pull
sh compose.sh preview up -d --wait --pull always
```

As alterações à estrutura da base de dados são aplicadas automaticamente, antes
do arranque da nova versão. O serviço fica indisponível durante o processo.

O ficheiro `.env` não é modificado. As variáveis introduzidas por uma nova versão
constam do ficheiro `.env.example`.

## Cópias de segurança

Uma cópia de segurança completa inclui a base de dados e o ficheiro `.env`. As
cópias não são criadas automaticamente e devem ser guardadas fora da máquina.

Os exemplos utilizam os valores `boxsys` para o utilizador e para o nome da base
de dados.

### Criação

```bash
sh compose.sh preview exec -T kernel-db pg_dump -U boxsys -Fc boxsys > boxsys.dump
```

### Restauro

O restauro substitui os dados atuais e requer a paragem prévia do kernel e do
worker:

```bash
sh compose.sh preview stop kernel kernel-worker
sh compose.sh preview exec -T kernel-db pg_restore -U boxsys -d boxsys --clean --if-exists < boxsys.dump
sh compose.sh preview up -d --wait
```

## Diagnóstico

Os logs de cada serviço são consultados com o comando `logs`:

```bash
sh compose.sh preview logs -f kernel
```

| Serviço          | Conteúdo dos logs                         |
| ---------------- | ----------------------------------------- |
| `kernel`         | Pedidos à API e erros da aplicação        |
| `kernel-worker`  | Tarefas em segundo plano                  |
| `kernel-migrate` | Atualização da estrutura da base de dados |
| `portal`         | Aplicação web                             |
| `kernel-db`      | PostgreSQL                                |
| `kernel-cache`   | Redis                                     |

O serviço `kernel-migrate` termina após cada arranque. Se falhar, o kernel não é
iniciado e a causa consta dos seus logs.

## Remoção

O comando seguinte remove os contentores e todos os dados:

```bash
sh compose.sh preview --profile "*" down --volumes
```

:::danger[Perda de dados]

A base de dados é eliminada de forma permanente. Os dados só podem ser recuperados
a partir de uma cópia de segurança.

:::
