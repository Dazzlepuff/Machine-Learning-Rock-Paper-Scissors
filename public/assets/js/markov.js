// Markov portion adapted from Dazzlepuff/TempRPS backend/rps_ai.py:
// https://github.com/Dazzlepuff/TempRPS/blob/33bcdae247270d0961a9cfaa85dc94bc09fa6e80/backend/rps_ai.py
// Retains orders 0-4, a 50-round half-life, and support-based smoothing.
class MarkovRPS {
    constructor() {
        this.moves = ['Rock', 'Paper', 'Scissors'];
        this.history = [];
    }

    predict() {
        const probabilities = { Rock: 1 / 3, Paper: 1 / 3, Scissors: 1 / 3 };
        const n = this.history.length;

        for (let order = 0; order <= 4; order++) {
            const counts = { Rock: 0, Paper: 0, Scissors: 0 };
            for (let i = order; i < n; i++) {
                let matches = true;
                for (let j = 0; j < order; j++) {
                    if (this.history[i - order + j] !== this.history[n - order + j]) {
                        matches = false;
                        break;
                    }
                }
                if (matches) {
                    const age = n - 1 - i;
                    counts[this.history[i]] += 0.5 ** (age / 50);
                }
            }

            const support = this.moves.reduce((sum, move) => sum + counts[move], 0);
            if (support > 0) {
                const prior = order === 0 ? 3 : 8;
                const weight = support / (support + prior);
                for (const move of this.moves) {
                    probabilities[move] = (1 - weight) * probabilities[move]
                        + weight * counts[move] / support;
                }
            }
        }

        return probabilities;
    }

    chooseMove() {
        const probabilities = this.predict();
        const beats = { Rock: 'Paper', Paper: 'Scissors', Scissors: 'Rock' };
        let sample = Math.random();
        for (const move of this.moves) {
            sample -= probabilities[move];
            if (sample < 0) {
                return beats[move];
            }
        }
        return beats.Scissors;
    }

    observe(playerChoice) {
        this.history.push(playerChoice);
    }

    reset() {
        this.history = [];
    }
}
