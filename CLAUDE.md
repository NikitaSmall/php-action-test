# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What This Is

AlfaDocs booking website — a public-facing appointment booking platform for Italian healthcare practices. Symfony 5 backend serves Twig-rendered pages and a JSON API consumed by React 16 frontend components.

## Commands

### PHP / Backend
```bash
vendor/bin/phpunit                        # run all tests
vendor/bin/phpunit tests/path/to/Test.php # run a single test file
composer install                          # install dependencies (dev)
php bin/console doctrine:migrations:migrate  # run DB migrations
```

### JavaScript / Frontend
```bash
npm test                    # run Jasmine JS tests
npm run dev                 # build all assets (dev)
npm run prod                # build all assets (prod, minified)
npm run watch-js            # watch + rebuild JS via webpack
npm run watch-css           # watch + rebuild SCSS via gulp
```

### Full Builds (Phing)
```bash
phing build:dev             # composer install + artifact
phing build:prod            # composer + npm + gulp + artifact
```

## Architecture

### Layer structure (`src/`)

| Layer | Path | Purpose |
|-------|------|---------|
| Controllers | `src/Controller/` | Symfony route handlers; thin — delegate to services |
| Application Services | `src/Application/Service/` | Orchestrate domain logic and external data fetching |
| Domain | `src/Domain/` | Pure domain models: `Practice`, `Operator`, Italy-specific data |
| Infrastructure | `src/Infrastructure/` | DynamoDB client, Twig extensions, asset helpers, `InternalApiRequestService` |
| Repositories | `src/Repository/` | Doctrine data access |
| Entities | `src/Entity/` | Doctrine ORM entities |

### Key places

- **Page rendering**: Controller → Application Service (`GetPracticesService`, `GetOperatorsService`, etc.) → `InternalApiRequestService` (calls AlfaDocs backend API) → Twig template with embedded React mount points.
- **React components** live in `js/react/` and are bundled by Webpack into `public/dist/`. They use Redux + React Router. Symfony's `FOSJsRoutingBundle` exposes backend routes to JavaScript.
- **Routing**: Annotation-based routes on controllers (`config/routes/2_annotations.yaml`).

### Frontend asset pipeline

Gulp orchestrates the build: SCSS → CSS (with `sass-material-colors`), JS → Webpack bundles (Babel, React JSX). Separate configs for local dev (`webpack.config.loc.js`) and prod (`webpack.config.prod.js`).

### Infrastructure

- **DynamoDB** (`src/Infrastructure/DynamoDb/`) — used for caching/session storage, not primary data.
- **Internal API** (`src/Infrastructure/InternalApiRequestService.php`) — all backend data comes from the AlfaDocs internal API; this service is the single HTTP client for those calls.
- **Deployment**: Docker (PHP 7.3 + Apache), built and pushed to AWS ECR via GitHub Actions (`.github/workflows/workflow.yml`), deployed to EC2 via Ansible (`deploy/`). Migrations are controlled by a `migrations.enabled` flag per environment.

### Environment config

Copy `.env` for local setup. Key variables: database connection, DynamoDB region/credentials, internal API base URL. Test environment uses `.env.test`.

## PHP Security Review Guidelines

When writing or reviewing PHP/Symfony code in this repo, watch for these categories:

### Injection
- Never use raw SQL — use Doctrine DQL or QueryBuilder with parameterized queries.
- Never pass unsanitized input to `exec()`, `shell_exec()`, `system()`, `passthru()`, `proc_open()`, `popen()`.

### XSS
- Avoid `|raw` and `{% autoescape false %}` in Twig templates on user-controlled data.
- Never return unsanitized input directly from controllers (e.g., `new Response($userInput)`).

### Authentication & Access Control
- State-changing endpoints must have CSRF token checks.
- Sensitive controller actions need `@Security` or `@IsGranted` annotations.
- Validate object ownership before returning data — guard against IDOR.

### Data Exposure
- Never log or return passwords, tokens, or PII in API responses.
- Suppress verbose error details in production config.

### File Operations
- Sanitize filenames to prevent path traversal in uploads/downloads.
- Restrict allowed file types and sizes.

### Deserialization & Types
- Never use `unserialize()` on untrusted data.
- Validate types on request input, especially with `@ParamConverter` and forms.

### Cryptography
- No MD5/SHA1 for password hashing — use `password_hash()` / Symfony's password encoder.
- No `rand()`/`mt_rand()` for security-sensitive values — use `random_bytes()`/`random_int()`.

### Symfony-Specific
- Audit firewall config in `security.yml` — public routes should not expose protected data.
- Validate input from `$request->get()` before use.
- Check CORS configuration on API endpoints.
- Always check for hardcoded secrets, API keys, and credentials.
