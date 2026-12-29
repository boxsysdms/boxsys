# BoxSys documentation

BoxSys is a monorepo with these components:

| Component | Folder        | What it is                                        |
| --------- | ------------- | ------------------------------------------------- |
| Kernel    | `apps/kernel` | Laravel REST API, served by Octane on FrankenPHP. |
| Portal    | `apps/portal` | Next.js web app.                                  |
| Docs      | `apps/docs`   | Docusaurus site with the public documentation.    |

This folder is for the team that develops BoxSys. The documentation for users,
system administrators and third-party developers is in `apps/docs`.

## Documentation site

The site is in European Portuguese, the default language, and English:

| What                                | Where in `apps/docs`                             |
| ----------------------------------- | ------------------------------------------------ |
| Portuguese pages                    | `docs/users` and `docs/developers`               |
| English pages                       | `i18n/en/docusaurus-plugin-content-docs/current` |
| English texts of the home page      | `i18n/en/code.json`                              |
| English texts of the navigation bar | `i18n/en/docusaurus-theme-classic/navbar.json`   |

A page without an English version shows the Portuguese text in the English site.

Run these commands from the repository root:

| Command                                      | What it does                                              |
| -------------------------------------------- | --------------------------------------------------------- |
| `pnpm --filter @boxsys/docs dev`             | Starts the site in Portuguese on `http://localhost:3002`. |
| `pnpm --filter @boxsys/docs dev --locale en` | Starts it in English.                                     |
| `pnpm --filter @boxsys/docs build`           | Builds the site in both languages and checks its links.   |
| `pnpm --filter @boxsys/docs start`           | Serves the built site on `http://localhost:3002`.         |

The site can also run with Docker, with the `docs` profile: see
[Usage](deploy/docker/usage.md#documentation-site).

The development server only serves one language at a time, so the language menu
only works in the built site.

Before publishing the site, set its public address in `url`, in
`apps/docs/docusaurus.config.ts`: the build writes it in the sitemap and in the
canonical links.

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
