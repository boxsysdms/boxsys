#!/bin/sh
# Runs docker compose for one of the stacks in this directory. Adds, when they
# exist, docker-compose.override.yaml (every stack) and
# docker-compose.<stack>.override.yaml (that stack only).
#
# Usage: deploy/docker/compose.sh <infra|dev|local|preview> <docker compose arguments>
set -eu

dir=$(cd "$(dirname "$0")" && pwd)
stack=${1:-}

case "$stack" in
  infra | dev | local | preview) ;;
  *)
    echo "Usage: $0 <infra|dev|local|preview> <docker compose arguments>" >&2
    exit 1
    ;;
esac
shift

if [ ! -f "$dir/.env" ]; then
  echo "Missing $dir/.env: copy .env.example to .env and set KERNEL_APP_KEY." >&2
  exit 1
fi

if [ -f "$dir/docker-compose.$stack.override.yaml" ]; then
  set -- -f "$dir/docker-compose.$stack.override.yaml" "$@"
fi
if [ -f "$dir/docker-compose.override.yaml" ]; then
  set -- -f "$dir/docker-compose.override.yaml" "$@"
fi

exec docker compose \
  --project-directory "$dir" \
  -f "$dir/docker-compose.$stack.yaml" \
  "$@"
