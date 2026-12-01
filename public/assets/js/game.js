let playerScore = 0;
let computerScore = 0;
const moveModel = new MarkovRPS();

// Set player's wins & losses to the values stored in the database 
fetch('game_load_data.php').then(response => response.json())
    .then(gameData => {
        playerScore = gameData.wins;
        computerScore = gameData.losses;
        updateStats();
    });

function updateStats() {
    document.getElementById('player-score').textContent = playerScore;
    document.getElementById('computer-score').textContent = computerScore;
    const rate = (playerScore + computerScore) > 0 ? Math.round((playerScore / (playerScore + computerScore)) * 100) : 0;
    document.getElementById('win-rate').textContent = rate;

    var updateDataFormData = new FormData();
    updateDataFormData.append('winsSet', playerScore);
    updateDataFormData.append('lossesSet', computerScore);

    // Updates user's wins / losses in database
    fetch('game_update_data.php', {method: 'POST', body: updateDataFormData})
}

function addHistoryEntry(playerChoice, computerChoice, outcomeClass, outcomeLabel) {
    const historyList = document.getElementById('history-list');
    const emptyMsg = document.getElementById('history-empty');
    if (emptyMsg) {
        emptyMsg.remove();
    }

    const card = document.createElement('div');
    card.className = `history-card ${outcomeClass}`;
    card.innerHTML = `
        <div class="history-top">
            <span>You: ${playerChoice}</span>
            <span class="history-badge">${outcomeLabel}</span>
        </div>
        <div>AI: ${computerChoice}</div>
    `;

    // Show newest move at the top of the right sidebar
    historyList.prepend(card);
}

function playRound(playerChoice) {
    // Choose from previous rounds before learning the current player move.
    const computerChoice = moveModel.chooseMove();
    moveModel.observe(playerChoice);

    let resultMessage = '';
    let outcomeClass = '';
    let outcomeLabel = '';

    if (playerChoice === computerChoice) {
        resultMessage = "It's a tie!";
        outcomeClass = 'history-tie';
        outcomeLabel = 'Tie';
    } else if (
        (playerChoice === 'Rock' && computerChoice === 'Scissors') ||
        (playerChoice === 'Paper' && computerChoice === 'Rock') ||
        (playerChoice === 'Scissors' && computerChoice === 'Paper')
    ) {
        playerScore++;
        resultMessage = 'You win!';
        outcomeClass = 'history-win';
        outcomeLabel = 'Win';
    } else {
        computerScore++;
        resultMessage = 'AI Wins!';
        outcomeClass = 'history-loss';
        outcomeLabel = 'Loss';
    }

    document.getElementById('player-choice-label').textContent = playerChoice;
    document.getElementById('player-choice-box').textContent = playerChoice;
    document.getElementById('ai-choice-label').textContent = computerChoice;
    document.getElementById('ai-choice-box').textContent = computerChoice;
    document.getElementById('results-text').textContent = resultMessage;

    updateStats();
    addHistoryEntry(playerChoice, computerChoice, outcomeClass, outcomeLabel);

    //Store played round in the database
    var addRoundFormData = new FormData();
    addRoundFormData.append('outcomeSet', outcomeLabel);
    addRoundFormData.append('playerChoiceSet', playerChoice);
    addRoundFormData.append('computerChoiceSet', computerChoice);

    // Inserts new round row into rounds table in database
    fetch('game_store_round.php', {method: 'POST', body: addRoundFormData});
}

function resetGame() {
    moveModel.reset();
    playerScore = 0;
    computerScore = 0;

    document.getElementById('player-choice-label').textContent = '-';
    document.getElementById('player-choice-box').textContent = '-';
    document.getElementById('ai-choice-label').textContent = '-';
    document.getElementById('ai-choice-box').textContent = '-';
    document.getElementById('results-text').textContent = 'Make a move to start';

    const historyList = document.getElementById('history-list');
    historyList.innerHTML = '<p class="history-empty" id="history-empty">No previous moves yet</p>';

    // Removes users round entries in database
    fetch('game_reset_data.php', {method: 'POST'});
    updateStats();
}

document.getElementById('rock-btn').addEventListener('click', () => playRound('Rock'));
document.getElementById('paper-btn').addEventListener('click', () => playRound('Paper'));
document.getElementById('scissors-btn').addEventListener('click', () => playRound('Scissors'));
document.getElementById('reset-btn').addEventListener('click', resetGame);
document.getElementById('logout-btn').addEventListener('click', () => {
    window.location.replace('user_logout.php');
    document.getElementById('results-text').textContent = 'Logged out - game reset';
});
