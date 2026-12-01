# Machine Learning Rock Paper Scissors

A small PHP/MySQL rock-paper-scissors application with account registration,
login, guest play, scores, and round history.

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

## Computer moves

The computer uses the Markov portion of
[TempRPS's model](https://github.com/Dazzlepuff/TempRPS/blob/33bcdae247270d0961a9cfaa85dc94bc09fa6e80/backend/rps_ai.py),
ported to `public/assets/js/markov.js`. It blends overall move frequencies with
patterns from the last one to four moves. Older observations lose half their
weight every 50 rounds, and patterns with little evidence have less influence.
It samples a predicted player move from those probabilities and plays the move
that beats it, matching the source's default temperature of 1.

The model chooses before observing the current move. It starts with equal
probabilities and learns only from rounds played on the current page; Reset
and page reload clear its learning. Stored MySQL rounds are unchanged and are
not loaded into the model. Only the Markov algorithm was ported; TempRPS's
outcome-based adjustments, Python server, storage, and account system are not
included. No additional runtime or packages are needed.

Run the JavaScript checks with Node.js:

```sh
node --test tests/markov.test.cjs
```
