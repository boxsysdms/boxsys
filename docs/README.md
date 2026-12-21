# Boxsys documentation

Boxsys is a monorepo with these components:

| Component | Folder        | What it is                                        |
| --------- | ------------- | ------------------------------------------------- |
| Kernel    | `apps/kernel` | Laravel REST API, served by Octane on FrankenPHP. |
| Portal    | `apps/portal` | Next.js web app.                                  |

## Deployment

### Docker

- [How it works](deploy/docker/how-it-works.md): the Docker images of each
  component and the Docker Compose files that run them.
- [Usage](deploy/docker/usage.md): the commands to start, stop, build and run
  the project with Docker.

The Docker Compose files live in [`deploy/docker`](../deploy/docker).
