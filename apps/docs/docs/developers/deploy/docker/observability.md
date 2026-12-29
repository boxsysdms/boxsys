---
title: Observabilidade
sidebar_position: 3
---

A instalação inclui três serviços opcionais de monitorização, ativados através da
variável `COMPOSE_PROFILES`:

```ini title=".env"
COMPOSE_PROFILES=observability
```

Os serviços são iniciados na execução seguinte do comando de arranque.

| Serviço    | Endereço                | Função                      |
| ---------- | ----------------------- | --------------------------- |
| Grafana    | `http://localhost:3001` | Consulta de métricas e logs |
| Prometheus | `http://localhost:9090` | Recolha de métricas         |
| Loki       | `http://localhost:3100` | Armazenamento de logs       |

O acesso ao Grafana é controlado pelas variáveis `GRAFANA_ADMIN_USER` e
`GRAFANA_ADMIN_PASSWORD`. O Prometheus e o Loki estão previamente configurados
como fontes de dados.

:::note[Limitações atuais]

O Prometheus recolhe apenas métricas dos próprios serviços de monitorização. As
métricas do kernel e do portal ainda não estão disponíveis, e os logs não são
enviados para o Loki. A consulta dos logs é feita conforme descrito em
[Diagnóstico](operation.md#diagnóstico).

:::
