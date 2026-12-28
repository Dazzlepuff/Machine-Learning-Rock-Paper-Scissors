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

## Local browser setup

Use an isolated development environment and disposable test accounts. The browser version uses PHP with mysqli and mysqlnd and a local MySQL 8 database. The Python service is optional.

1. Create a fresh database named `rock_paper_scissors`. Use the schema in [the database folder](database/) only on an empty development database. The original dump replaces tables and includes sample rows.
2. Configure the local database connection in `config/db_login.php`. Keep local credentials out of commits.
3. From the repository root run `php -S 127.0.0.1:8000 -t public` and open [the login menu](http://127.0.0.1:8000/user_login_menu.php) to register or play as a guest.

Keep the demo on loopback. Account storage and score handling require further hardening before deployment. The [Python service guide](python/README.md) explains the separate local data store and identity requirements.
