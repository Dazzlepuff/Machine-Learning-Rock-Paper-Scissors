# Adaptive Rock Paper Scissors

The computer learns which move you tend to play after a particular sequence. It makes its choice before observing the current round. The predictor runs in JavaScript, so you can test it without starting the PHP or MySQL services.

## Run the predictor tests

```sh
node --test tests/markov.test.cjs
```

The [tests](tests/markov.test.cjs) cover repeated moves, alternating patterns, changing habits, reset behavior and the timing of predictions.

## How the opponent adapts

The [Markov predictor](public/assets/js/markov.js) starts with three equally likely moves. It blends overall frequencies with up to four moves of context. Rare patterns receive less weight, and an observation loses half its weight every 50 rounds. The opponent samples a likely player move and plays its counter.

For example, after a long sequence of Rock, Paper, Rock, Paper, the model favors Rock next and tends to play Paper. A reset or reload clears the model. Saved account totals do not train it.

## Compare the two implementations

| | Browser game | [Python model and API](python/README.md) |
| --- | --- | --- |
| Prediction | Move frequencies and recent sequences | Same Markov features plus prior outcomes |
| State | Browser memory for predictions, optional MySQL for account totals | SQLite for API games and JSON for the terminal game |
| When the opponent chooses | Before adding the current move to history | Before the server accepts the player’s move |
| Start here | [JavaScript model](public/assets/js/markov.js) | [Python model](python/backend/rps_ai.py) |

The browser game runs on its own. The Python service is a separate way to experiment with persistent learning, temperature controls and round retries. The two implementations share no accounts or runtime state.

To run the Python model and API tests, start in a clean Python environment at the repository root.

```sh
python -m pip install -r python/requirements.txt
cd python
python -m unittest discover -s tests
```

## Project layout

```text
config/
  db_login.php                 Database connection settings
  database.php                 Shared connection with optional verified TLS
database/
  schema.sql                   Empty tables for a fresh deployment
deploy/
  nginx.conf                   Azure PHP web root configuration
public/                        Web server document root
  index.php                    Redirects / to the login menu
  RockPaperScissors.html       Game page
  user_*.php                   Account pages and request handlers
  game_*.php                   Game data request handlers
  assets/
    css/
      styles.css               Account page styles
      game.css                 Game page styles
    js/
      markov.js                Adaptive move prediction
      game.js                  Game logic and data requests
```

## Local setup

1. Install PHP with `mysqli` and mysqlnd support, and MySQL 8.0 or 8.4.
2. Create a database named `rock_paper_scissors` and import
   `database/schema.sql` into it. This creates the tables without seeded accounts
   or replacing existing tables. Register an account through the app.
3. Set `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` in your environment
   if they differ from the local defaults in `config/db_login.php`.
4. From the repository root, start the PHP development server:

   ```sh
   php -S localhost:8000 -t public
   ```

5. Open `http://localhost:8000/user_login_menu.php` to log in, register, or play
   as a guest.

## Deployment

Point your PHP-enabled web server's document root to `public/`. Keep `config/`
and `database/` outside that document root, and allow PHP to read the config.
The existing page names, form actions, redirects, and game endpoint names are
unchanged relative to the document root. Use `/user_login_menu.php` as the
entry page. The PHP development server is for local use only.

For the classroom deployment, follow [the Azure walkthrough](docs/azure-demo.md).
Database settings read environment variables with the existing local defaults.
The deployment uses verified database TLS, prepared SQL statements, and secure
session cookies. The existing password encryption format is retained, so use
disposable demo passwords. `public/.user.ini` applies the HTTPS cookie and error
settings under PHP-FPM; the local `php -S` server does not load that file.
Game rules and Markov learning are unchanged.
