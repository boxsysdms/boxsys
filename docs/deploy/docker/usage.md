# Usage

This document shows how to run the project with Docker. For how the images
and stacks are built, see [How it works](how-it-works.md).

## Requirements

- Docker Engine 25 or later with Docker Compose v2.24 or later (Docker Desktop
  includes both). On Windows, run the commands from WSL with the Docker Desktop
  WSL integration turned on.
- Node.js and pnpm, to run the `docker:*` scripts from the repository root.

## First setup

Copy the environment file:

```bash
cp deploy/docker/.env.example deploy/docker/.env
```

Generate a key for the kernel and paste it into `KERNEL_APP_KEY` in
`deploy/docker/.env`:

```bash
docker run --rm --entrypoint php ghcr.io/boxsysdms/boxsys/kernel:preview artisan key:generate --show
```

Any `base64:` key of 32 random bytes works, for example the output of
`php artisan key:generate --show` in `apps/kernel`.

Every stack needs `deploy/docker/.env`: `compose.sh` stops with an error when
it is missing. Git ignores it. Never commit it.

## Ports

Every service publishes its port on the host. The port comes from
`deploy/docker/.env`, so you can change it, for example when another program
already uses it:

| Service    | Variable            | Default |
| ---------- | ------------------- | ------- |
| Kernel     | `KERNEL_APP_PORT`   | `8000`  |
| Portal     | `PORTAL_APP_PORT`   | `3000`  |
| Docs       | `DOCS_APP_PORT`     | `3002`  |
| Postgres   | `KERNEL_DB_PORT`    | `5432`  |
| Redis      | `KERNEL_CACHE_PORT` | `6379`  |
| Grafana    | `GRAFANA_PORT`      | `3001`  |
| Prometheus | `PROMETHEUS_PORT`   | `9090`  |
| Loki       | `LOKI_PORT`         | `3100`  |

The URLs in this document show the variable and its default. If you change
`KERNEL_APP_PORT`, change the port in `KERNEL_APP_URL` too. The ports only
change on the host: inside the Docker network, the services always talk to
each other on the ports of the containers.

## Commands

Run them from the repository root:

| Command               | What it does                                                                                             |
| --------------------- | -------------------------------------------------------------------------------------------------------- |
| `pnpm docker:infra`   | Starts the infrastructure only (database, cache and, if enabled, observability) and waits until healthy. |
| `pnpm docker:dev`     | Starts the infrastructure, the kernel and the portal in development mode.                                |
| `pnpm docker:build`   | Builds the production images of the kernel and the portal from the local code, tagged `local`.           |
| `pnpm docker:local`   | Starts the infrastructure and the images tagged `local`, and waits until healthy.                        |
| `pnpm docker:preview` | Pulls the images tagged `preview` from the registry, starts them with the infrastructure and waits.      |
| `pnpm docker:down`    | Stops and removes every container of the project, whatever stack and profile started it. Keeps the data. |

### Infrastructure only

Start the database and the cache, and run the kernel and the portal on the
host:

```bash
pnpm docker:infra
```

The apps on the host reach Postgres on `localhost:${KERNEL_DB_PORT}` and Redis on
`localhost:${KERNEL_CACHE_PORT}` (`5432` and `6379` by default), with the
credentials in `deploy/docker/.env`.

### Development

```bash
pnpm docker:dev
```

| Service | URL                                   | Default                 |
| ------- | ------------------------------------- | ----------------------- |
| Kernel  | `http://localhost:${KERNEL_APP_PORT}` | `http://localhost:8000` |
| Portal  | `http://localhost:${PORTAL_APP_PORT}` | `http://localhost:3000` |

- The kernel runs `composer install` and the migrations when it starts, then
  Octane reloads the workers whenever a watched file changes. The first start
  downloads every dependency and can take a few minutes: the kernel queue
  worker only starts once the kernel is healthy.
- The kernel queue worker runs `queue:listen`, so it picks up code changes on
  the next job.
- The portal runs `pnpm install`, then `next dev` with hot reload.
- Composer and pnpm dependencies live in Docker volumes, not in the folders
  on the host.
- The kernel takes its settings from `deploy/docker/.env`, with `APP_ENV=local`
  and `APP_DEBUG=true`. They win over `apps/kernel/.env`.

### Local images

Build the production images from the local code, then start them:

```bash
pnpm docker:build
pnpm docker:local
```

The kernel runs the migrations before it starts. The URLs are the same as in
development. Run `pnpm docker:build` again after changing the code.

### Preview images

Run the images that the CD workflows publish when a change is merged into the
`preview` branch. Log in to the GitHub Container Registry first if the images
are private:

```bash
echo "$GITHUB_TOKEN" | docker login ghcr.io -u <github-user> --password-stdin
```

```bash
pnpm docker:preview
```

It pulls the latest `preview` images every time. Set `REGISTRY_IMAGE_PREFIX` in
`deploy/docker/.env` to use another registry.

### Documentation site

The documentation site is optional. Turn it on with the `docs` profile, in any
stack except `infra`:

```bash
COMPOSE_PROFILES=docs pnpm docker:dev
```

It is on `http://localhost:${DOCS_APP_PORT}` (`http://localhost:3002` by
default).

- In the `dev` stack, it reloads when a page changes. It only serves Portuguese,
  because the Docusaurus development server only serves one language at a time.
- In the `local` stack, it serves both languages. Use the profile to build its
  image too:

  ```bash
  COMPOSE_PROFILES=docs pnpm docker:build
  COMPOSE_PROFILES=docs pnpm docker:local
  ```

- In the `preview` stack, it serves both languages from the published image.

To run only the site, without the other services:

```bash
COMPOSE_PROFILES=docs sh deploy/docker/compose.sh dev up -d --build docs
```

### Stop everything

```bash
pnpm docker:down
```

The volumes, with the database, cache and observability data, are kept. To
delete them too:

```bash
sh deploy/docker/compose.sh infra --profile "*" down --remove-orphans --volumes
```

## Profiles

The optional services start with a profile, which works with any command that
starts a stack that has them:

| Profile         | Starts                                     | Stacks                    |
| --------------- | ------------------------------------------ | ------------------------- |
| `observability` | Loki, Prometheus and Grafana.              | every stack               |
| `docs`          | The documentation site.                    | `dev`, `local`, `preview` |
| `all`           | Every optional service that the stack has. | every stack               |

Separate several profiles with commas:

```bash
COMPOSE_PROFILES=all pnpm docker:dev
COMPOSE_PROFILES=observability,docs pnpm docker:dev
```

To keep a profile on, set it in `deploy/docker/.env`:

```bash
COMPOSE_PROFILES=all
```

## Observability

Loki, Prometheus and Grafana start with the `observability` profile:

```bash
COMPOSE_PROFILES=observability pnpm docker:infra
```

| Service    | URL                                   | Default                 |
| ---------- | ------------------------------------- | ----------------------- |
| Grafana    | `http://localhost:${GRAFANA_PORT}`    | `http://localhost:3001` |
| Prometheus | `http://localhost:${PROMETHEUS_PORT}` | `http://localhost:9090` |
| Loki       | `http://localhost:${LOKI_PORT}`       | `http://localhost:3100` |

Grafana logs in with `GRAFANA_ADMIN_USER` and `GRAFANA_ADMIN_PASSWORD`
(`admin` / `admin` by default). Change them outside your machine.

## Running other Docker Compose commands

`deploy/docker/compose.sh` takes the stack name (`infra`, `dev`, `local` or
`preview`), then any `docker compose` arguments:

```bash
sh deploy/docker/compose.sh dev logs -f kernel
sh deploy/docker/compose.sh dev exec kernel php artisan tinker
sh deploy/docker/compose.sh local ps
```

## Local overrides

To change the stacks on your machine only, create an override file in
`deploy/docker`. Git ignores them, and `compose.sh` adds them when they exist:

- `docker-compose.override.yaml` applies to every stack. Only change the
  infrastructure services in it (`kernel-db`, `kernel-cache`, `loki`,
  `prometheus`, `grafana`): the `infra` stack has no kernel or portal.
- `docker-compose.<stack>.override.yaml` applies to that stack only, for
  example `docker-compose.dev.override.yaml`.

```bash
cp deploy/docker/docker-compose.override.example.yaml deploy/docker/docker-compose.override.yaml
```

## Configuration

All the variables are in `deploy/docker/.env.example`:

| Variable                                                 | Example value                           | Used by                     |
| -------------------------------------------------------- | --------------------------------------- | --------------------------- |
| `DOCKER_BIND_ADDRESS`                                    | `127.0.0.1`                             | every published port        |
| `COMPOSE_PROFILES`                                       | empty, `observability`, `docs` or `all` | every stack                 |
| `KERNEL_APP_ENV`, `KERNEL_APP_DEBUG`                     | `production`, `false`                   | kernel (`local`, `preview`) |
| `KERNEL_APP_KEY`                                         | none (required)                         | kernel                      |
| `KERNEL_APP_URL`, `KERNEL_APP_PORT`                      | `http://localhost:8000`, `8000`         | kernel                      |
| `KERNEL_DB_NAME`, `KERNEL_DB_USER`, `KERNEL_DB_PASSWORD` | `boxsys`                                | `kernel-db`, kernel         |
| `KERNEL_DB_PORT`                                         | `5432`                                  | `kernel-db`                 |
| `KERNEL_CACHE_PASSWORD`, `KERNEL_CACHE_PORT`             | `boxsys`, `6379`                        | `kernel-cache`, kernel      |
| `PORTAL_APP_PORT`                                        | `3000`                                  | portal                      |
| `DOCS_APP_PORT`                                          | `3002`                                  | docs                        |
| `LOKI_PORT`, `PROMETHEUS_PORT`, `GRAFANA_PORT`           | `3100`, `9090`, `3001`                  | observability               |
| `GRAFANA_ADMIN_USER`, `GRAFANA_ADMIN_PASSWORD`           | `admin`                                 | Grafana                     |
| `REGISTRY_IMAGE_PREFIX`                                  | `ghcr.io/boxsysdms/boxsys`              | `preview` stack             |

Change the default passwords on any machine other than your own.
