---
title: Configuração
sidebar_position: 1
---

A configuração é definida no ficheiro `.env`, na pasta `deploy/docker`. As
alterações são aplicadas com o comando de arranque, que recria os serviços
afetados:

```bash
sh compose.sh preview up -d --wait
```

## Kernel

| Variável           | Valor de exemplo        | Descrição                                            |
| ------------------ | ----------------------- | ---------------------------------------------------- |
| `KERNEL_APP_KEY`   | Nenhum (obrigatória)    | Chave utilizada para cifrar dados                    |
| `KERNEL_APP_URL`   | `http://localhost:8000` | Endereço público do kernel                           |
| `KERNEL_APP_ENV`   | `production`            | Modo de execução, que deve manter o valor de exemplo |
| `KERNEL_APP_DEBUG` | `false`                 | Inclusão de detalhes internos nas respostas de erro  |

A alteração de `KERNEL_APP_KEY` numa instalação existente invalida os dados
cifrados com a chave anterior, incluindo as sessões ativas.

## Base de dados e Redis

| Variável                | Valor de exemplo | Descrição                   |
| ----------------------- | ---------------- | --------------------------- |
| `KERNEL_DB_NAME`        | `boxsys`         | Nome da base de dados       |
| `KERNEL_DB_USER`        | `boxsys`         | Utilizador da base de dados |
| `KERNEL_DB_PASSWORD`    | `boxsys`         | Password da base de dados   |
| `KERNEL_CACHE_PASSWORD` | `boxsys`         | Password do Redis           |

:::warning[Alteração das credenciais da base de dados]

O PostgreSQL só aplica o nome, o utilizador e a password no primeiro arranque. Se
forem alterados mais tarde no ficheiro `.env`, a mesma alteração tem de ser feita
no PostgreSQL. Caso contrário, o kernel deixa de ter acesso à base de dados.

:::

## Portas

| Serviço    | Variável            | Valor de exemplo |
| ---------- | ------------------- | ---------------- |
| Kernel     | `KERNEL_APP_PORT`   | `8000`           |
| Portal     | `PORTAL_APP_PORT`   | `3000`           |
| PostgreSQL | `KERNEL_DB_PORT`    | `5432`           |
| Redis      | `KERNEL_CACHE_PORT` | `6379`           |
| Grafana    | `GRAFANA_PORT`      | `3001`           |
| Prometheus | `PROMETHEUS_PORT`   | `9090`           |
| Loki       | `LOKI_PORT`         | `3100`           |

Sem um reverse proxy, a alteração de `KERNEL_APP_PORT` implica a atualização da
porta em `KERNEL_APP_URL`.

A variável `DOCKER_BIND_ADDRESS` define o endereço em que todas as portas são
publicadas. O valor de exemplo, `127.0.0.1`, limita o acesso à própria máquina. O
valor `0.0.0.0` expõe todos os serviços na rede, incluindo a base de dados e o
Redis.

## Registry

A variável `REGISTRY_IMAGE_PREFIX` indica a origem das imagens do kernel e do
portal. Pode ser alterada em redes sem acesso ao GitHub Container Registry, para
utilizar um registry interno.

## Configuração avançada

As definições sem variável correspondente são alteradas no ficheiro
`docker-compose.preview.override.yaml`, criado na mesma pasta e aplicado
automaticamente. O exemplo seguinte define os domínios autorizados a utilizar
[sessões web](../../api/authentication.md#sessão-web):

```yaml title="docker-compose.preview.override.yaml"
services:
  kernel:
    environment:
      SANCTUM_STATEFUL_DOMAINS: portal.example.com
```
