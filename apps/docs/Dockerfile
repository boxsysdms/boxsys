# syntax=docker/dockerfile:1

# Build from the repository root, so turbo can prune the monorepo:
#   docker build -f apps/docs/Dockerfile -t boxsys/docs .

ARG NODE_VERSION=24
ARG TURBO_VERSION=2.11.16
ARG NGINX_VERSION=1.30

# =============================================================================
# Stage 1: base
# Node.js on Alpine with pnpm, at the version pinned in the root package.json.
# =============================================================================
FROM node:${NODE_VERSION}-alpine AS base

ENV COREPACK_ENABLE_DOWNLOAD_PROMPT=0

RUN corepack enable

WORKDIR /app

# =============================================================================
# Stage 2: prune
# Uses turbo to cut the monorepo down to the docs and the workspace packages
# they depend on, with a pruned lockfile. Changes to other components do not
# invalidate the install cache below.
# =============================================================================
FROM base AS prune

ARG TURBO_VERSION

RUN apk add --no-cache curl

RUN set -eu; \
    case "$(uname -m)" in \
      x86_64) target=x86_64-unknown-linux-musl ;; \
      aarch64) target=aarch64-unknown-linux-musl ;; \
      *) echo 'Unsupported architecture' >&2; exit 1 ;; \
    esac; \
    archive="turbo-$TURBO_VERSION-$target.tar.gz"; \
    release="https://github.com/vercel/turborepo/releases/download/v$TURBO_VERSION"; \
    cd /tmp; \
    curl -fsSL "$release/SHA256SUMS" -o SHA256SUMS; \
    curl -fsSL "$release/$archive" -o "$archive"; \
    awk -v name="$archive" '$2 == name && NF == 2 { print }' SHA256SUMS > turbo-checksum; \
    [ "$(wc -l < turbo-checksum)" -eq 1 ]; \
    sha256sum -c turbo-checksum; \
    [ "$(tar -tzf "$archive")" = turbo ]; \
    tar -xzf "$archive" -C /usr/local/bin turbo; \
    chmod 755 /usr/local/bin/turbo; \
    rm SHA256SUMS turbo-checksum "$archive"

COPY . .

RUN turbo prune @boxsys/docs --docker

# =============================================================================
# Stage 3: build
# Installs the dependencies from the pruned lockfile first, so that layer stays
# cached until they change, then builds the static site. The text files are
# compressed here once, so nginx does not compress them on every request.
# =============================================================================
FROM base AS build

COPY --from=prune /app/out/json/ ./

RUN --mount=type=cache,id=pnpm-store,target=/pnpm/store \
    pnpm install --frozen-lockfile --store-dir /pnpm/store

COPY --from=prune /app/out/full/ ./

RUN pnpm turbo run build --filter=@boxsys/docs \
    && find apps/docs/build -type f \
        \( -name '*.html' -o -name '*.css' -o -name '*.js' -o -name '*.svg' -o -name '*.xml' \) \
        -exec gzip -9 -k {} +

# =============================================================================
# Stage 4: development
# Local development image. The monorepo is mounted from the host, pnpm installs
# the docs dependencies into named volumes when the container starts, and
# Docusaurus reloads the site whenever a file changes. The entrypoint starts as
# root only to give the volumes to the node user, then runs the command as it.
# =============================================================================
FROM base AS development

RUN apk add --no-cache su-exec

COPY --chmod=755 deploy/docker/docs/entrypoint.development.sh /usr/local/bin/docker-entrypoint

EXPOSE 3002

ENTRYPOINT ["docker-entrypoint"]

CMD ["sh", "-c", "pnpm install --frozen-lockfile --filter @boxsys/docs... --store-dir /home/node/.local/share/pnpm/store && exec pnpm --filter @boxsys/docs dev --host 0.0.0.0"]

# =============================================================================
# Stage 5: runtime
# Production image: nginx and the static site, without Node.js. The files
# belong to root and nginx runs as an unprivileged user that can only write to
# /tmp.
# =============================================================================
FROM nginx:${NGINX_VERSION}-alpine-slim AS runtime

COPY deploy/docker/docs/nginx.conf /etc/nginx/nginx.conf
COPY --from=build /app/apps/docs/build /usr/share/nginx/html

USER nginx

# The base image already declares it, and Docker lets any user listen on it.
EXPOSE 80

HEALTHCHECK --interval=10s --timeout=3s --start-period=5s --retries=3 \
    CMD wget -q --spider http://127.0.0.1/ || exit 1

# Skips the entrypoint of the base image, which edits the nginx configuration
# as root.
ENTRYPOINT ["nginx"]

CMD ["-g", "daemon off;"]
