# How it works

This document explains how the Docker images of the project are built and how
the Docker Compose files fit together. For the commands, see [Usage](usage.md).

## Components

| Component | Source        | Image           | Container port |
| --------- | ------------- | --------------- | -------------- |
| Kernel    | `apps/kernel` | `boxsys-kernel` | 8000           |
| Portal    | `apps/portal` | `boxsys-portal` | 3000           |
| Docs      | `apps/docs`   | `boxsys-docs`   | 80             |

The kernel is a Laravel REST API served by Laravel Octane on FrankenPHP, in
worker mode. The portal is a Next.js app. The docs are a static Docusaurus site,
served by nginx.

The docs are optional: the `dev`, `local` and `preview` stacks run them with the
`docs` or the `all` profile.

## Images

Each component has its own `Dockerfile` and `Dockerfile.dockerignore` next to
its code. Extra files used while building an image live in
`deploy/docker/<component>`.

Images are always built from the **repository root**, so they can use files
outside the component's folder:

```bash
docker build -f apps/kernel/Dockerfile -t boxsys-kernel .
docker build -f apps/portal/Dockerfile -t boxsys-portal .
docker build -f apps/docs/Dockerfile -t boxsys-docs .
```

### Ignore files

Docker uses `<Dockerfile>.dockerignore` when it exists next to the Dockerfile,
and ignores the root `.dockerignore` in that case: the two files are **not**
combined. The root `.dockerignore` is a template: start from it when you add a
`Dockerfile.dockerignore` for a new component, then adjust it.

- `apps/kernel/Dockerfile.dockerignore` excludes everything and adds back only
  the files the kernel needs.
- `apps/portal/Dockerfile.dockerignore` starts from the template and excludes
  the other components.
- `apps/docs/Dockerfile.dockerignore` does the same, but keeps the Markdown
  files: they are the content of the site.

### Kernel image stages

| Stage         | What it does                                                                                                      |
| ------------- | ----------------------------------------------------------------------------------------------------------------- |
| `base`        | FrankenPHP with PHP 8.5, the extensions the kernel needs (`pcntl`, `intl`, `pdo_pgsql`, `redis`) and `php.ini`.   |
| `vendor`      | Installs the production Composer dependencies and builds an optimized autoloader.                                 |
| `development` | Local development: source mounted from the host, dev dependencies installed on start, workers reloaded on change. |
| `runtime`     | Production image: only the files needed to run, as an unprivileged user. This is the default target.              |

The `runtime` image starts with `deploy/docker/kernel/entrypoint.sh`, which
caches the configuration, routes and events from the environment variables
of the container, then starts Octane. The same image runs the queue worker
(`php artisan queue:work`) and the migrations (`php artisan migrate --force`)
with a different command.

### Portal image stages

| Stage         | What it does                                                                                                    |
| ------------- | --------------------------------------------------------------------------------------------------------------- |
| `base`        | Node.js 24 on Alpine, with pnpm through Corepack.                                                               |
| `prune`       | `turbo prune` cuts the monorepo down to the portal and the packages it uses, with a pruned lockfile.            |
| `build`       | Installs the dependencies, then builds the Next.js standalone output.                                           |
| `development` | Local development: monorepo mounted from the host, dependencies installed on start, `next dev` reloads.         |
| `runtime`     | Production image: the standalone server and its static assets, as the unprivileged `node` user. Default target. |

Pruning keeps the dependency layer cached when another component changes its
dependencies.

### Docs image stages

| Stage         | What it does                                                                                            |
| ------------- | ------------------------------------------------------------------------------------------------------- |
| `base`        | Node.js 24 on Alpine, with pnpm through Corepack.                                                       |
| `prune`       | `turbo prune` cuts the monorepo down to the docs and the packages they use, with a pruned lockfile.     |
| `build`       | Installs the dependencies, builds the static site and compresses its text files.                        |
| `development` | Local development: monorepo mounted from the host, dependencies installed on start, Docusaurus reloads. |
| `runtime`     | Production image: nginx and the static site, as the unprivileged `nginx` user. Default target.          |

`deploy/docker/docs/nginx.conf` configures nginx. It serves the compressed
files, lets browsers cache the assets with a hash in their name for a year, and
shows the "not found" page of each language.

nginx listens on port 80 without root, which Docker allows by default. Other
container platforms may need to allow it.

### Published images

The CD workflows (`cd-kernel.yml`, `cd-portal.yml` and `cd-docs.yml`, in
`.github/workflows`) build the `runtime` target and publish it to the GitHub
Container Registry:

- `ghcr.io/boxsysdms/boxsys/kernel`
- `ghcr.io/boxsysdms/boxsys/portal`
- `ghcr.io/boxsysdms/boxsys/docs`

A merge into the `preview` branch publishes the `preview` tag. A git tag
publishes an image with the same tag. There is no `latest` tag.

## Docker Compose files

All the files are in `deploy/docker`:

| File                                   | Purpose                                                                                                           |
| -------------------------------------- | ----------------------------------------------------------------------------------------------------------------- |
| `docker-compose.infrastructure.yaml`   | Templates of the infrastructure services. Not run on its own.                                                     |
| `docker-compose.application.yaml`      | Templates of the project components (kernel, portal and docs). Not run on its own.                                |
| `docker-compose.infra.yaml`            | Stack `infra`: the database and cache of the kernel, plus Loki, Prometheus and Grafana.                           |
| `docker-compose.dev.yaml`              | Stack `dev`: infrastructure + kernel, portal and, with a profile, docs in development mode, from the source code. |
| `docker-compose.local.yaml`            | Stack `local`: infrastructure + production images built from the local code, tagged `local`.                      |
| `docker-compose.preview.yaml`          | Stack `preview`: infrastructure + production images from the registry, tagged `preview`.                          |
| `compose.sh`                           | Runs `docker compose` for one of the stacks. The `docker:*` scripts use it.                                       |
| `.env.example`                         | The variables of the stacks. Copy it to `.env`.                                                                   |
| `.gitignore`                           | Keeps `.env` and the local override files out of git.                                                             |
| `docker-compose.override.example.yaml` | Example of a local override file.                                                                                 |

### Templates

The templates hold the settings that every stack shares. A stack reuses a
template with `extends` and adds what is specific to it, such as the service
name, image, ports, volumes and credentials:

```yaml
services:
  kernel-db:
    extends:
      file: docker-compose.infrastructure.yaml
      service: postgres-template
    environment:
      POSTGRES_DB: ${KERNEL_DB_NAME}
    volumes:
      - kernel-db-data:/var/lib/postgresql
```

`docker-compose.infrastructure.yaml` has generic templates, with no names or
credentials of a component: `postgres-template`, `redis-template`,
`loki-template`, `prometheus-template` and `grafana-template`. Each component
gets its own instances of them, named after it (`kernel-db`, `kernel-cache`).

`docker-compose.application.yaml` has the templates of the components:

| Template                  | What it runs                                                         |
| ------------------------- | -------------------------------------------------------------------- |
| `kernel-template`         | The kernel HTTP server, connected to `kernel-db` and `kernel-cache`. |
| `kernel-worker-template`  | The kernel queue worker. Extends `kernel-template`.                  |
| `kernel-migrate-template` | Runs the migrations once and exits. Extends `kernel-template`.       |
| `portal-template`         | The portal.                                                          |
| `docs-template`           | The documentation site.                                              |

Every template joins the `boxsys-network` network, which
`docker-compose.infra.yaml` declares.

### How the stacks are composed

`docker-compose.dev.yaml`, `docker-compose.local.yaml` and
`docker-compose.preview.yaml` all `include` `docker-compose.infra.yaml`, so
each one is a complete stack on its own.

| Stack     | Kernel and portal images                                 | Built from               |
| --------- | -------------------------------------------------------- | ------------------------ |
| `dev`     | `boxsys-kernel:development`, `boxsys-portal:development` | the `development` stages |
| `local`   | `boxsys-kernel:local`, `boxsys-portal:local`             | the `runtime` stages     |
| `preview` | `ghcr.io/boxsysdms/boxsys/{kernel,portal}:preview`       | pulled from the registry |

With the `docs` or the `all` profile, the stacks also run the docs:
`boxsys-docs:development` in `dev`, `boxsys-docs:local` in `local` and
`ghcr.io/boxsysdms/boxsys/docs:preview` in `preview`.

The `local` stack never pulls its images: build them first with
`pnpm docker:build`. The `preview` stack never builds: it removes the `build`
of the templates with `!reset`.

Every stack uses the Docker Compose project name `boxsys`. They share the same
containers, network and volumes: the database of the dev stack is the same as
the preview stack's. Starting one stack replaces the kernel and portal
containers of another one.

In the `local` and `preview` stacks, the kernel starts in this order:

1. `kernel-db` and `kernel-cache` become healthy.
2. `kernel-migrate` runs the migrations and exits.
3. `kernel` (HTTP) and `kernel-worker` start.

### Infrastructure

| Service        | Template              | Image                     | Default host port | Volume              | Profile                |
| -------------- | --------------------- | ------------------------- | ----------------- | ------------------- | ---------------------- |
| `kernel-db`    | `postgres-template`   | `postgres:18-alpine`      | 5432              | `kernel-db-data`    | always                 |
| `kernel-cache` | `redis-template`      | `redis:8-alpine`          | 6379              | `kernel-cache-data` | always                 |
| `loki`         | `loki-template`       | `grafana/loki:3.7.11`     | 3100              | `loki-data`         | `observability`, `all` |
| `prometheus`   | `prometheus-template` | `prom/prometheus:v3.17.0` | 9090              | `prometheus-data`   | `observability`, `all` |
| `grafana`      | `grafana-template`    | `grafana/grafana:13.4`    | 3001              | `grafana-data`      | `observability`, `all` |

The kernel uses `kernel-db` as its database and `kernel-cache` for the cache,
the queue and the sessions. Redis requires the password in
`KERNEL_CACHE_PASSWORD`. The images can be changed with `POSTGRES_IMAGE`,
`REDIS_IMAGE`, `LOKI_IMAGE`, `PROMETHEUS_IMAGE` and `GRAFANA_IMAGE`.

The observability services only start with the `observability` or the `all`
profile. `all` starts every optional service, whatever its other profile. The
host ports come from `deploy/docker/.env`: the table shows the defaults.
Grafana comes with Prometheus and Loki as data sources
(`deploy/docker/grafana/provisioning`). Prometheus scrapes itself, Loki and
Grafana (`deploy/docker/prometheus/prometheus.yml`).

> **Note:** nothing sends the container logs to Loki yet. That needs a log
> collector, such as Grafana Alloy, or the Loki Docker logging driver.

### Ports

Every published port binds to `127.0.0.1` by default, so it is only reachable
from the machine itself. Set `DOCKER_BIND_ADDRESS` to change it. In
production, a reverse proxy in front of the stack handles TLS and forwards
requests to the kernel and the portal. The kernel trusts the
`X-Forwarded-*` headers the proxy sets.

### Override files

Two optional files change the stacks on one machine only, for example a port
or an extra environment variable. `deploy/docker/.gitignore` keeps them out of
git, and `compose.sh` adds them when they exist:

| File                                   | Applies to      |
| -------------------------------------- | --------------- |
| `docker-compose.override.yaml`         | every stack     |
| `docker-compose.<stack>.override.yaml` | that stack only |

Because `docker-compose.override.yaml` is added to every stack, it may only
change services that every stack has: the infrastructure services. A change to
the kernel or the portal in that file breaks the `infra` stack, which does not
have them. Put those changes in the override of the stack, for example
`docker-compose.dev.override.yaml`. Start from
`docker-compose.override.example.yaml`.

### Development images

The `development` stages run as the user who owns the mounted source code
(UID 1000 by default), so the files they create on the host belong to you.

- **Kernel:** `deploy/docker/kernel/php.development.ini` turns the OPcache
  timestamp check back on, so PHP picks up changed files. Octane watches the
  paths listed in `watch` in `apps/kernel/config/octane.php` and reloads the
  workers when one changes. Every path in that list must exist. The kernel
  and the queue worker both set `target: development`: they share the image
  tag, and without it the worker would build the `runtime` stage under the
  same tag.
- **Portal and docs:** `deploy/docker/portal/entrypoint.development.sh` and
  `deploy/docker/docs/entrypoint.development.sh` start as root only to give the
  dependency volumes to the `node` user, because Docker can create them owned by
  root. They then run the command as `node`.
