const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const { join } = require('node:path');
const { test } = require('node:test');
const vm = require('node:vm');

const script = name => readFileSync(join(__dirname, '../public/assets/js', name), 'utf8');

function createModel() {
    const math = Object.create(Math);
    const context = vm.createContext({ Math: math });
    vm.runInContext(script('markov.js'), context);
    return { model: vm.runInContext('new MarkovRPS()', context), context, math };
}

function train(model, moves) {
    const names = { R: 'Rock', P: 'Paper', S: 'Scissors' };
    for (const move of moves) model.observe(names[move]);
}

test('starts uniformly and smooths a single observation', () => {
    const { model } = createModel();
    for (const probability of Object.values(model.predict())) {
        assert.equal(probability, 1 / 3);
    }
    model.observe('Rock');
    assert.equal(model.predict().Rock, 0.5);
    assert.equal(model.predict().Paper, 0.25);
    assert.equal(model.predict().Scissors, 0.25);
});

test('learns repetition, alternation, and a three-move cycle', () => {
    for (const [sequence, expected] of [
        ['R'.repeat(30), 'Rock'],
        ['RP'.repeat(30), 'Rock'],
        ['RPS'.repeat(30), 'Rock'],
    ]) {
        const { model } = createModel();
        train(model, sequence);
        assert.ok(model.predict()[expected] > 0.95, sequence);
    }
});

test('uses longer context to distinguish what follows the same last move', () => {
    const { model } = createModel();
    train(model, 'RRPRRS'.repeat(30) + 'RR');
    const afterRR = model.predict();
    model.observe('Paper');
    const afterRP = model.predict();
    assert.ok(afterRR.Paper > afterRR.Rock);
    assert.ok(afterRP.Rock > 0.9);
});

test('adapts when recent habits replace older ones', () => {
    const { model } = createModel();
    train(model, 'R'.repeat(150));
    assert.ok(model.predict().Rock > 0.95);
    train(model, 'P'.repeat(60));
    assert.ok(model.predict().Paper > 0.95);
    const probabilities = Object.values(model.predict());
    assert.ok(probabilities.every(value => Number.isFinite(value) && value >= 0));
    assert.ok(Math.abs(probabilities.reduce((a, b) => a + b, 0) - 1) < 1e-12);
});

test('samples the predicted player distribution and returns its counter', () => {
    const { model, math } = createModel();
    model.predict = () => ({ Rock: 0.1, Paper: 0.7, Scissors: 0.2 });
    for (const [sample, expected] of [[0, 'Paper'], [0.2, 'Scissors'], [0.99, 'Rock']]) {
        math.random = () => sample;
        assert.equal(model.chooseMove(), expected);
    }
    assert.equal(model.history.length, 0);
});

test('reset clears learned history', () => {
    const { model } = createModel();
    train(model, 'R'.repeat(30));
    model.reset();
    assert.equal(model.history.length, 0);
    for (const probability of Object.values(model.predict())) {
        assert.equal(probability, 1 / 3);
    }
});

test('game chooses before learning, preserves outcomes and requests, and resets the model', async () => {
    const { context } = createModel();
    const elements = new Map();
    const requests = [];
    context.FormData = FormData;
    context.document = {
        getElementById(id) {
            if (!elements.has(id)) {
                elements.set(id, { textContent: '', innerHTML: '', addEventListener() {}, remove() {}, prepend() {} });
            }
            return elements.get(id);
        },
        createElement() { return { className: '', innerHTML: '' }; },
    };
    context.fetch = (url, options) => {
        requests.push({ url, options });
        return Promise.resolve({ json: () => Promise.resolve({ wins: 0, losses: 0 }) });
    };
    vm.runInContext(script('game.js'), context);
    await new Promise(resolve => setImmediate(resolve));
    const model = vm.runInContext('moveModel', context);
    const observe = model.observe.bind(model);
    for (const player of model.moves) {
        for (const computer of model.moves) {
            vm.runInContext('resetGame()', context);
            let chosen = false;
            model.chooseMove = () => {
                assert.equal(model.history.length, 0);
                chosen = true;
                return computer;
            };
            model.observe = move => {
                assert.ok(chosen);
                observe(move);
            };
            context.testPlayer = player;
            vm.runInContext('playRound(testPlayer)', context);
            const tie = player === computer;
            const win = { Rock: 'Scissors', Paper: 'Rock', Scissors: 'Paper' }[player] === computer;
            assert.equal(elements.get('results-text').textContent, tie ? "It's a tie!" : win ? 'You win!' : 'AI Wins!');
            assert.equal(Number(elements.get('player-score').textContent), win ? 1 : 0);
            assert.equal(Number(elements.get('computer-score').textContent), !tie && !win ? 1 : 0);
            const request = requests.at(-1);
            assert.equal(request.url, 'game_store_round.php');
            assert.equal(request.options.body.get('outcomeSet'), tie ? 'Tie' : win ? 'Win' : 'Loss');
            assert.equal(request.options.body.get('playerChoiceSet'), player);
            assert.equal(request.options.body.get('computerChoiceSet'), computer);
        }
    }
    vm.runInContext('resetGame()', context);
    assert.equal(model.history.length, 0);
    assert.equal(Number(elements.get('player-score').textContent), 0);
    assert.equal(Number(elements.get('computer-score').textContent), 0);
});
