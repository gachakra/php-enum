# Docker development

[Documentation index](../README.md) · [Main README](../../README.md)

From a Git checkout (not the installed Composer package):

If migrating an existing development environment, run `docker compose down --remove-orphans` with the previous Compose configuration and project name before switching to this configuration. This removes the old fixed-name containers and custom network without deleting `vendor/` or the named cache volume. If the project name changes, the old cache remains in its original project-scoped volume.

```bash
docker compose up -d --build --remove-orphans
docker compose ps -a
```

Docker is a CLI-only development environment; no HTTP service or host port is published. The `--remove-orphans` option also removes the obsolete Nginx service if you used an older checkout.

The default Compose project name is `php-enumex`. Compose manages container names and the default project network automatically. Both services use the same PHP 8.4 CLI image, tagged `php-enumex:local-${COMPOSE_PROJECT_NAME}` (by default, `php-enumex:local-php-enumex`), and mount the project directory. Use `docker compose -p <project-name>` consistently to isolate Compose resources for another checkout; separate checkouts also keep their bind-mounted `vendor/` directories separate. Compose supplies `COMPOSE_PROJECT_NAME` automatically. Docker image tags are limited to 128 characters, so the `local-` prefix leaves at most 122 characters for the project name; use `-p` to select a shorter name if necessary. Only the `composer` service builds the shared local image; the `php` service uses that image without pulling it. To build the image explicitly, run `docker compose build composer`. To apply the built image, run `docker compose up -d --no-build`. An actual change to the image may recreate the PHP container and interrupt active shell sessions.

Build provenance attestations are disabled for this local development image so that changes in attestation metadata alone do not alter the OCI index digest during otherwise unchanged cached rebuilds. The explicit `provenance: "disabled=true"` form is forwarded by the Compose 2.40.3 Bake build path, where `provenance: false` can be omitted. Use Docker Compose 2.39.3 or later for this workaround: earlier versions such as 2.39.0 accept the build provenance setting but do not forward it to Bake. This choice is limited to the local development image, not images published for distribution.

The one-shot `composer` service installs the locked development dependencies into the host project's `vendor/` directory, then exits. On a fresh startup with `docker compose up`, the `php` service waits for Composer to exit successfully and then remains available for development. The host IDE and both services see the same installed dependencies. The named `composer-cache` volume retains downloaded package data independently of the installed dependencies.

An exited Composer service with exit code 0 is expected. If installation fails during a fresh startup, the dependent PHP service does not start; inspect `docker compose logs composer`. This startup condition is not a continuous dependency health check: an already-running PHP container can remain available after a failed installation, and `docker compose restart` does not guarantee successful dependency synchronization. Use the explicit Composer command below to synchronize dependencies while PHP is running, and check its exit status before running tests.

Enter the PHP container to run examples or tests:

```bash
docker compose exec php bash

php -d zend.assertions=1 examples/NativeExtension/Presentation/OrderStatus.php
vendor/bin/phpunit
```

After switching branches, changing the lock file, or recovering from a failed installation, synchronize dependencies explicitly (also when PHP is already running):

```bash
docker compose run --rm composer
```

To deliberately update dependency versions and the lock file:

```bash
docker compose run --rm composer composer update
```

The service command can also be overridden with other Composer commands. Avoid running tests or another Composer installation while the shared `vendor/` directory is being modified. The current development image runs as root; on native Linux, files created in the bind mount may be owned by root.

Use `docker compose down` to stop and remove the development containers. The host `vendor/` directory and the named download cache persist. Removing volumes with `docker compose down -v` also removes the download cache.

GitHub Actions retains the PHP 8.4 and 8.5 test matrix and separately checks the Docker development environment: single-service build ownership, project-specific image tags, successful Composer completion, shared dependencies, matching image IDs, stable image and PHP container identity across unchanged cached rebuilds, PHPUnit, and failed installation followed by recovery.

See [running native enum examples](examples.md).
