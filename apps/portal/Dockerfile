# syntax=docker/dockerfile:1

# Build from the repository root, so turbo can prune the monorepo:
#   docker build -f apps/portal/Dockerfile -t boxsys/portal .

ARG NODE_VERSION=24
ARG TURBO_VERSION=2.11.16

# =============================================================================
# Stage 1: base
# Node.js on Alpine with pnpm, at the version pinned in the root package.json.
# =============================================================================
FROM node:${NODE_VERSION}-alpine AS base

ENV NEXT_TELEMETRY_DISABLED=1 \
    COREPACK_ENABLE_DOWNLOAD_PROMPT=0

RUN corepack enable

WORKDIR /app

# =============================================================================
# Stage 2: prune
# Uses turbo to cut the monorepo down to the portal and the workspace packages
# it depends on, with a pruned lockfile. Changes to other components do not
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

RUN turbo prune @boxsys/portal --docker

# =============================================================================
# Stage 3: build
# Installs the dependencies from the pruned lockfile first, so that layer stays
# cached until they change, then builds the standalone Next.js output.
# =============================================================================
FROM base AS build

COPY --from=prune /app/out/json/ ./

RUN --mount=type=cache,id=pnpm-store,target=/pnpm/store \
    pnpm install --frozen-lockfile --store-dir /pnpm/store

COPY --from=prune /app/out/full/ ./

RUN pnpm turbo run build --filter=@boxsys/portal

# =============================================================================
# Stage 4: development
# Local development image. The monorepo is mounted from the host, pnpm installs
# the portal dependencies into named volumes when the container starts, and
# next dev reloads the app whenever a file changes. The entrypoint starts as
# root only to give the volumes to the node user, then runs the command as it.
# =============================================================================
FROM base AS development

RUN apk add --no-cache su-exec

COPY --chmod=755 deploy/docker/portal/entrypoint.development.sh /usr/local/bin/docker-entrypoint

EXPOSE 3000

ENTRYPOINT ["docker-entrypoint"]

CMD ["sh", "-c", "pnpm install --frozen-lockfile --filter @boxsys/portal... --store-dir /home/node/.local/share/pnpm/store && exec pnpm --filter @boxsys/portal dev --hostname 0.0.0.0"]

# =============================================================================
# Stage 5: runtime
# Production image: the standalone server, its traced dependencies and the
# static assets, run as the unprivileged node user. The app files belong to
# root; the node user can only write to the Next.js cache.
# =============================================================================
FROM node:${NODE_VERSION}-alpine AS runtime

ENV NODE_ENV=production \
    NEXT_TELEMETRY_DISABLED=1 \
    HOSTNAME=0.0.0.0 \
    PORT=3000

WORKDIR /app

COPY --from=build /app/apps/portal/.next/standalone ./
COPY --from=build /app/apps/portal/.next/static ./apps/portal/.next/static
COPY --from=build /app/apps/portal/public ./apps/portal/public

RUN mkdir -p apps/portal/.next/cache \
    && chown node:node apps/portal/.next/cache

USER node

EXPOSE 3000

HEALTHCHECK --interval=10s --timeout=3s --start-period=10s --retries=3 \
    CMD node -e "fetch('http://127.0.0.1:3000/').then((r) => process.exit(r.ok ? 0 : 1), () => process.exit(1))"

CMD ["node", "apps/portal/server.js"]
