# Pokéthèque

Read `AGENTS.md` (Symfony conventions of this project) and `README.md` (setup, data imports).

- Run every PHP command in the `php` container: `docker compose exec php ...`.
- Validation command: `docker compose exec php composer check` (lint, Doctrine schema validation, PHPUnit; it
  recreates the `app_test` database).
- Tests never call PokeAPI or TCGdex: they use `tests/Support/RoutedMockClient.php`.
