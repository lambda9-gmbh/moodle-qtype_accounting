# Contributing

Thank you for contributing to the Accounting Entry question type for Moodle.
This guide covers the local workflow and checks expected for code changes.

## Before you start

For bugs and feature requests, please check the project issue tracker first. Bug reports should include:

- Moodle, PHP, and database versions.
- The plugin version.
- Steps to reproduce, expected behaviour, and observed behaviour.

For larger changes, open an issue or describe the proposed approach before implementation so the scope and compatibility can be agreed.

## Development environment

Install the plugin into a Moodle development site under `question/type/accounting`. Test both MariaDB/MySQL and PostgreSQL for database-related changes.

The optional Docker environment and helper scripts in `dev/` are local-only,
ignored by Git and not included in repository checkouts. If you maintain this
environment locally, copy `dev/.env.example` to `dev/.env` to customise ports
and database settings.
Use a Nix development environment for host tooling; dependencies for Moodle
and its checks belong in the development containers.

```bash
./dev/scripts/start.sh          # Build and start the MariaDB stack
./dev/scripts/stop.sh           # Stop without deleting data
./dev/scripts/build.sh          # Rebuild AMD modules in the running Moodle container
./dev/scripts/purge-cache.sh
./dev/scripts/test.sh           # PHPUnit and Behat (also accepts phpunit or behat)
./dev/scripts/ci.sh             # Local checks and tests; help lists individual checks
./dev/scripts/deploy.sh         # Deploy committed HEAD to the testserver
```

The deployment script accepts `DEPLOY_HOST` (default `testserver`) and
`DEPLOY_DIR` (default `~/services/moodle`). It includes German strings, restarts
remote Moodle, runs database upgrades and purges caches. It packages committed
`HEAD`, so uncommitted changes are not deployed. The remote service must mount
the complete `plugin` directory so removed files do not remain as individual mounts.

`reset.sh` deletes development volumes after confirmation. For PostgreSQL,
use the Compose override directly from the repository root:

```bash
docker compose -f dev/docker-compose.yml -f dev/docker-compose.pgsql.yml up -d --build
docker compose -f dev/docker-compose.yml -f dev/docker-compose.pgsql.yml down
```

Use the same two files with `down -v` to delete the PostgreSQL stack's volumes.
`ci.sh` includes its file-selection helper. JavaScript regressions run through
Moodle's existing Behat/Selenium setup with `./dev/scripts/test.sh behat`.
They cover number formatting, entry deletion/reuse and responsive account controls.
The regular CI and Moodle tests require an explicitly started stack;
they do not start services or install missing dependencies.

Development tooling remains excluded from release archives via `.gitattributes`.

## Making changes

1. Create a focused branch from the current development branch.
2. Keep changes small and update documentation or tests when behaviour changes.
3. Follow the [Moodle Coding Style Guide](https://moodledev.io/general/development/policies/codingstyle).
4. Use the `qtype_accounting-` prefix for CSS selectors and lowercase language-string keys.
5. When changing `amd/src/`, rebuild and commit the corresponding files in `amd/build/`:

   ```bash
   npx grunt amd
   ```

6. For database changes, bump the plugin version in `version.php` and add a migration step to `db/upgrade.php`. Do not change `db/install.xml` without considering existing installations.

## Tests and checks

Run the relevant tests while developing:

```bash
vendor/bin/phpunit --testsuite qtype_accounting_testsuite
php admin/tool/behat/cli/run.php --tags=@qtype_accounting
```

Before submitting a change, run the complete suite and the static checks with [moodle-plugin-ci](https://moodlehq.github.io/moodle-plugin-ci/), as listed in the README's Development section.

The CI checks include PHPUnit, Behat, Moodle coding standards, PHP Mess Detector, PHP documentation checks, plugin validation, PHP linting, and JavaScript/CSS/gherkin linting. PostgreSQL testing is required for cross-database changes.

If JavaScript is being iterated on locally, Moodle's JavaScript cache can be disabled with `$CFG->cachejs = false;` in `config.php`, but committed builds must still be regenerated.

## Moodle-specific guidance

- Preserve Moodle security conventions, including `defined('MOODLE_INTERNAL') || die();` where appropriate and capability checks for chart management.
- Use Moodle APIs for database access, output, forms, language strings, and privacy functionality.
- Add or update PHPUnit tests for PHP behaviour and Behat scenarios for user-visible workflows.
- Release archives contain English language strings; maintain translations through [Moodle AMOS](https://lang.moodle.org/). The repository's `lang/de/` files are for development/testing.

## Pull requests

Describe what changed, why it changed, and how it was tested. Include screenshots or a short recording for user-interface changes. Mention any database upgrade, backup/restore, import/export, accessibility, or cross-database considerations.

Please ensure generated AMD files and relevant documentation are included, all applicable checks pass, and unrelated changes are left out of the pull request.

## License

By contributing, you agree that your work may be distributed under the project's [GNU General Public License v3 or later](LICENSE).
