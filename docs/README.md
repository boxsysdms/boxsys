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

## API collections

The API collections live in [`api-collections`](api-collections). Open them
with [Bruno](https://www.usebruno.com).

| Component | Folder                   |
| --------- | ------------------------ |
| Kernel    | `api-collections/kernel` |

### Kernel

1. Copy `.env.example` to `.env` in `api-collections/kernel`. Git ignores
   `.env`.
2. Set the variables in `.env`:

   | Variable       | What it is                                | Default                 |
   | -------------- | ----------------------------------------- | ----------------------- |
   | `KERNEL_URL`   | The base URL of the kernel.               | `http://localhost:8000` |
   | `KERNEL_TOKEN` | The bearer token sent with every request. | (empty)                 |

3. In Bruno, open the `api-collections/kernel` folder as a collection and
   select the `local` environment, which reads its variables from `.env`.

Every request sends `Accept: application/json` and the `KERNEL_TOKEN` as a
bearer token.
