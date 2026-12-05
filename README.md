# Pokéthèque

A Pokémon website built with Symfony 8.2 on [Symfony Docker](https://github.com/dunglas/symfony-docker)
(FrankenPHP, Caddy) and PostgreSQL 16.

The data comes from two public APIs:

- [PokeAPI](https://pokeapi.co/docs/v2): the Pokémon in the video games (names, types, stats, sprites);
- [TCGdex](https://tcgdex.dev): the sets and cards of the trading card game.

Names are stored in French and in English.

## Getting started

1. Install Docker Compose (v2.10+).
2. Build the images: `docker compose build --pull --no-cache`
   (see [Troubleshooting](#troubleshooting) if the path of the project contains accents).
3. Start the containers: `docker compose up --wait`
4. Create the tables: `docker compose exec php bin/console doctrine:migrations:migrate -n`
5. Import the data in this order: the Pokémon pages show the names of the moves and games imported first, and
   the card import links each card to the Pokémon already in the database.

   ```console
   docker compose exec php bin/console app:import:moves
   docker compose exec php bin/console app:import:pokemon
   docker compose exec php bin/console app:import:cards
   ```

6. Open `https://localhost` and accept the auto-generated TLS certificate.
7. Stop the containers: `docker compose down --remove-orphans`

## Pages

- `/pokedex`: every Pokémon, with a search on the French and English names (case and accents ignored) and filters
  by generation and type.
- `/pokedex/{id}`: the Pokémon page: category, types, size, base stats, Pokédex texts by game, evolution family
  with the conditions, moves by game and learn method (`?jeu=` selects the game; by default, the latest game where
  the Pokémon learns moves by levelling up) and the linked cards, newest first.

The interface labels (types, stats, learn methods, evolution triggers) are in `translations/messages.fr.yaml`,
with the French names that PokeAPI gives.

## Data imports

The commands can run again at any time: they update the existing rows instead of creating duplicates. They
continue after an error on one resource, list the errors at the end and exit with a failure code.

| Command | Options | What it does |
| --- | --- | --- |
| `app:import:moves` | | Imports the version groups (games) and the moves (about 1,000 requests, 15 seconds). |
| `app:import:pokemon` | `--limit=N`, `--offset=N` | Imports the species, the data of their default form, their moves and their evolutions (about 2,700 requests, 20 seconds). |
| `app:import:cards` | `--set=ID` (e.g. `swsh3`) | Imports the sets and the cards: details from the English cards, names and images in French and English. The full catalogue needs about 20,000 requests: use `--set` to import one set. |

Stored data:

- `pokemon`: id (National Pokédex number), slug, `name_fr`, `name_en`, generation, height (decimetres), weight
  (hectograms), types, base stats, sprite and artwork URLs, category (`genus_fr`, `genus_en`), Pokédex texts by
  game (`descriptions`), and:
  - `learnset`: the moves by version group, as `[move id, learn method, level]` lists. It is a JSON column, not a
    relation, because a page shows one Pokémon at a time and a table would hold about a million rows;
  - `evolution_chain_id`, `evolves_from_id` (the previous stage, not a foreign key because it can be imported
    later) and `evolution_condition` (the default PokeAPI evolution detail, with the French and English item names).
- `version_group`: PokeAPI version group (the games that share their data), generation, order, French and English
  names of its games.
- `move`: PokeAPI move, `name_fr`, `name_en`, type, damage class, power, accuracy, PP and the text of the latest
  games.
- `card_set`: TCGdex id, `name_fr`, `name_en`, series, release date, logo and symbol URLs, card counts.
- `card`: TCGdex id, set, number in the set, `name_fr`, `name_en`, `image_fr`, `image_en`, category, rarity, HP,
  types, stage, illustrator, Pokédex numbers (`dex_ids`), and the linked Pokémon (`card_pokemon`).
  Card images are TCGdex base URLs: add `/high.webp` or `/low.webp`.
  The detailed fields come from the English card, so they are empty for a card that only exists in French.

A card is linked only to the Pokémon that were in the database during the card import. Run
`app:import:cards` again after `app:import:pokemon` to add the missing links.

## Validation

Run the linters, the schema validation and the tests:

```console
docker compose exec php composer check
```

The command drops and recreates the test database (`app_test`). The tests replace the APIs with mocked
responses: they do not send requests to PokeAPI or TCGdex.

## Troubleshooting

`docker compose build` can fail with `additional privileges requested: pass "--allow=fs.read=..."` when the path
of the project contains accents (such as `pokéthèque`). Build the images with Buildx Bake and allow it to read the
project directory, then start the containers without building:

```console
docker buildx bake -f compose.yaml -f compose.override.yaml --load --allow=fs.read=.
docker compose up --wait --no-build
```

## Symfony Docker documentation

1. [Options available](docs/options.md)
2. [Using Symfony Docker with an existing project](docs/existing-project.md)
3. [Support for extra services](docs/extra-services.md)
4. [Deploying in production](docs/production.md)
5. [Debugging with Xdebug](docs/xdebug.md)
6. [TLS Certificates](docs/tls.md)
7. [Using MySQL instead of PostgreSQL](docs/mysql.md)
8. [Using Alpine Linux instead of Debian](docs/alpine.md)
9. [Using a Makefile](docs/makefile.md)
10. [Updating the template](docs/updating.md)
11. [Troubleshooting](docs/troubleshooting.md)
12. [Using AI coding agents](docs/agents.md)
