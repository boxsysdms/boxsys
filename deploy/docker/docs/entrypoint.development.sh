#!/bin/sh
set -e

# Docker can create the named volumes of the development stack owned by root.
# Give them to the node user before running the command as that user.
for dir in \
  /app/node_modules \
  /app/apps/docs/node_modules \
  /app/apps/docs/.docusaurus \
  /app/packages/eslint-config/node_modules \
  /home/node/.local/share/pnpm/store
do
  if [ -d "$dir" ] && [ "$(stat -c %u "$dir")" != "$(id -u node)" ]; then
    chown -R node:node "$dir"
  fi
done

exec su-exec node "$@"
