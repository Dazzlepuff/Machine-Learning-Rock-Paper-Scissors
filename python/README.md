# Adaptive opponent and game API

This optional Python implementation studies how a player's last result affects their next move. It combines the same short move histories as the [browser predictor](../public/assets/js/markov.js) with two extra signals. One tracks the next choice following a win, draw or loss. The other conditions on both the previous choice and the outcome.

The API commits the computer's move before receiving the player's choice. A retry gets the pending round ID, and only the first completion records a result. SQLite retains the round and the learned history across server restarts.

## Run locally

Start in `python/` with Python 3.9 or later in a virtual environment.

```sh
python -m pip install -r requirements.txt
python -m unittest discover -s tests
python -m flask --app backend.app run --host 127.0.0.1 --port 5000
```

For the terminal game, run `python -m backend.rps_ai` instead.

The browser game runs independently. The PHP account pages do not authenticate Flask requests. Use the API on loopback with test data. Player IDs identify records and provide no authentication. An external service would need to set `PLAYER_ID_RESOLVER` to a verified identity provider before allowing access to private game history.

## API reference

The API uses `data/rps.sqlite3`. override the location with `RPS_DATABASE`. Existing JSON-per-game databases migrate on startup. The command-line game uses `data/rps_history.json` and runs with `python -m backend.rps_ai`.

| Request | Purpose |
|---|---|
| `POST /api/games` | Create a game. optional `player_id` and `temperature` |
| `GET /api/games/{game_id}` | Game state and score |
| `PATCH /api/games/{game_id}` | Set temperature or link an anonymous game to a player |
| `POST /api/games/{game_id}/rounds` | Commit the AI move. return a hidden round ID |
| `POST /api/games/{game_id}/rounds/{round_id}` | Submit `human` as `R`, `P`, or `S` and reveal the result |
| `GET /api/games/{game_id}/stats`, `/history` | Game scores and completed rounds |
| `POST /api/games/{game_id}/reset` | Reset the game score. retain linked player learning |
| `DELETE /api/games/{game_id}` | Delete the game. retain linked player learning |
| `POST /api/players` | Create or retrieve a player using `player_id` |
| `GET /api/players/{player_id}` | Player preferences and lifetime statistics |
| `PATCH /api/players/{player_id}` | Set default temperature for future games |
| `GET /api/players/{player_id}/stats`, `/history`, `/games` | Saved player data |
| `POST /api/players/{player_id}/reset` | Clear lifetime history and pending rounds |
| `GET /api/health` | API health |

POST/PATCH bodies must be JSON objects. send `{}` when no parameters are needed. History and player game listings accept `offset` and `limit` (1-1000). Results use the human perspective: `win`, `loss`, or `tie`.

Temperature defaults to `1.0`. Lower values favor the strongest prediction. zero always counters a strongest prediction. Players retain learned history across games. Configure `RPS_CORS_ORIGINS` for explicit frontend origins when needed.

Prediction and temperature sampling run entirely on the server. Preparing a round returns only its ID. submitting the human move reveals the AI move, result, and score. Responses and history omit internal predictions, probability distributions, and diagnostics. Prediction endpoints are not exposed. Temperature remains configurable through game/player settings. Internal model data remains stored server-side.

## Origin

Imported from Owen Chilson’s TempRPS prototype at commit `33bcdae247270d0961a9cfaa85dc94bc09fa6e80`. The browser game is the primary interface. Only the independent model, API, storage and tests were carried over.
