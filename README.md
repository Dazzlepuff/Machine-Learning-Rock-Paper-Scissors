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

## Local account demo

For guest play, start the PHP server in step 3 and choose Guest Login. For registered play, use PHP 8.2+ with mysqli and mysqlnd, plus an empty MySQL 8 database. Use disposable local accounts.

1. Import [the empty schema](database/db_backup.sql) into a new database named `rock_paper_scissors`. Existing accounts from the earlier demo require a separate reset plan. This schema does not migrate them.
2. Supply `RPS_DB_USER` and `RPS_DB_PASSWORD` to the PHP process using a local secret store or environment. Use a dedicated application user with only SELECT, INSERT, UPDATE and DELETE on the demo tables. Optionally set `RPS_DB_HOST` and `RPS_DB_NAME`.
3. Run `php -S 127.0.0.1:8000 -t public` and open [the menu](http://127.0.0.1:8000/user_login_menu.php). Registration accepts passwords up to 72 bytes.

Guest play runs without an account. This build is intended for local use. The browser supplies scores, and the app lacks anti-CSRF tokens and login throttling. Keep it off the public internet.
