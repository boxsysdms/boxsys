---
title: Quick setup com Docker
sidebar_position: 2
---

Este procedimento instala o BoxSys numa única máquina, com todos os serviços em
contentores. O resultado é adequado para avaliação. Antes de disponibilizar a
instalação na rede, devem ser aplicadas as medidas de
[segurança](../deploy/introduction.md#segurança).

## Requisitos

- Docker Engine 25 ou superior.
- Docker Compose 2.24 ou superior.
- Git e OpenSSL.

O Docker Desktop inclui o Docker Engine e o Docker Compose. Em Windows, os
comandos devem ser executados no WSL, com a integração do Docker Desktop ativa.

## 1. Ficheiros de instalação

Os ficheiros de instalação são obtidos a partir do repositório do BoxSys:

```bash
git clone https://github.com/boxsysdms/boxsys.git
cd boxsys/deploy/docker
```

Todos os comandos seguintes são executados na pasta `deploy/docker`.

## 2. Configuração

A configuração é definida no ficheiro `.env`, criado a partir do exemplo
fornecido:

```bash
cp .env.example .env
```

A variável `KERNEL_APP_KEY` contém a chave utilizada para cifrar dados e é a única
sem valor predefinido. O comando seguinte gera uma chave válida:

```bash
echo "base64:$(openssl rand -base64 32)"
```

O resultado, incluindo o prefixo `base64:`, deve ser atribuído à variável:

```ini title=".env"
KERNEL_APP_KEY=base64:...
```

## 3. Arranque

```bash
sh compose.sh preview up -d --wait --pull always
```

O comando descarrega as imagens, prepara a base de dados e termina quando os
serviços estão operacionais. O argumento `preview` identifica a versão instalada,
que é atualmente uma versão de pré-visualização.

## 4. Verificação

O endpoint `/up` indica o estado do kernel:

```bash
curl -I http://localhost:8000/up
```

Uma instalação funcional responde com `HTTP/1.1 200 OK`. O portal fica disponível
em `http://localhost:3000`.

## 5. Primeiro utilizador

A instalação não inclui utilizadores. O primeiro é criado na consola do kernel:

```bash
sh compose.sh preview exec kernel php artisan tinker
```

Na consola, a instrução seguinte cria o utilizador com os dados indicados:

```php
App\Models\User::create(['name' => 'Administrador', 'email' => 'admin@example.com', 'password' => 'password-segura']);
```

O comando `exit` termina a consola. A password é guardada de forma cifrada e não
pode ser recuperada.

## Resolução de problemas

| Sintoma                         | Causa e resolução                                                                                        |
| ------------------------------- | -------------------------------------------------------------------------------------------------------- |
| `Missing .../.env`              | O ficheiro de configuração não existe. A sua criação está descrita no passo 2.                           |
| `Set KERNEL_APP_KEY in ...`     | A chave não está definida. A sua criação está descrita no passo 2.                                       |
| `port is already allocated`     | A porta está ocupada por outro programa e deve ser [alterada](../deploy/docker/configuration.md#portas). |
| Um serviço não fica operacional | A causa é indicada nos [logs](../deploy/docker/operation.md#diagnóstico).                                |
