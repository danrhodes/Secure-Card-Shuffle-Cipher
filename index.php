<?php
session_start();

function initializeDeck() {
    $_SESSION['deck'] = array_fill(0, 52, '');
    $_SESSION['available_cards'] = range(0, 51);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    if (isset($data['action'])) {
        switch ($data['action']) {
            case 'reset':
                initializeDeck();
                break;
            case 'random':
                initializeDeck();
                shuffle($_SESSION['available_cards']);
                $_SESSION['deck'] = $_SESSION['available_cards'];
                $_SESSION['available_cards'] = [];
                break;
            case 'selectCard':
                if (isset($data['cardIndex']) && isset($data['position'])) {
                    $cardIndex = (int)$data['cardIndex'];
                    $position = (int)$data['position'];
                    if (in_array($cardIndex, $_SESSION['available_cards'])) {
                        $_SESSION['deck'][$position] = $cardIndex;
                        $key = array_search($cardIndex, $_SESSION['available_cards']);
                        unset($_SESSION['available_cards'][$key]);
                    }
                }
                break;
            case 'undo':
                if (!empty($_SESSION['deck'])) {
                    $lastCard = array_pop($_SESSION['deck']);
                    if ($lastCard !== null) {
                        $_SESSION['available_cards'][] = $lastCard;
                    }
                }
                break;
            case 'setCustomOrder':
                if (isset($data['customOrder']) && is_array($data['customOrder']) && count($data['customOrder']) === 52) {
                    $_SESSION['deck'] = $data['customOrder'];
                    $_SESSION['available_cards'] = [];
                }
                break;
        }
    }
    echo json_encode(['deck' => $_SESSION['deck'], 'availableCards' => array_values($_SESSION['available_cards'])]);
    exit;
}

if (!isset($_SESSION['deck'])) {
    initializeDeck();
}

$suits = ['♥', '♦', '♣', '♠'];
$values = ['A', '2', '3', '4', '5', '6', '7', '8', '9', '10', 'J', 'Q', 'K'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Secure Card Shuffle Cipher</title>
    <style>
        body { 
            font-family: Arial, sans-serif; 
            max-width: 800px; 
            margin: 0 auto; 
            padding: 20px;
            background-color: #f0f0f0;
        }
        h1, h2 { text-align: center; color: #333; }
        .deck { 
            display: grid;
            grid-template-columns: repeat(13, 1fr);
            gap: 5px;
            margin-bottom: 20px;
        }
        .card { 
            aspect-ratio: 2.5 / 3.5;
            border: 1px solid #000; 
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            background-color: white;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        .card:hover { transform: scale(1.1); }
        .card::before {
            content: attr(data-suit);
            position: absolute;
            top: 5px;
            left: 5px;
            font-size: 12px;
        }
        .card::after {
            content: attr(data-suit);
            position: absolute;
            bottom: 5px;
            right: 5px;
            font-size: 12px;
            transform: rotate(180deg);
        }
        .hearts, .diamonds { color: red; }
        .clubs, .spades { color: black; }
        .suit-selector, .value-selector { 
            margin-top: 20px; 
            text-align: center;
        }
        .suit-button, .value-button { 
            font-size: 24px; 
            margin: 0 5px;
            padding: 10px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .suit-button:hover, .value-button:hover { 
            transform: scale(1.1);
        }
        .action-buttons {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 20px;
        }
        .action-button {
            font-size: 18px;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s ease;
            background-color: #4CAF50;
            color: white;
        }
        .action-button:hover {
            background-color: #45a049;
        }
        #message {
            text-align: center;
            margin-top: 20px;
            font-weight: bold;
            color: #d32f2f;
        }
        #timer {
            text-align: center;
            font-size: 24px;
            margin-top: 20px;
        }
        .card.highlight {
            animation: highlight 1s;
        }
        @keyframes highlight {
            0% { background-color: yellow; }
            100% { background-color: white; }
        }
        .message-area {
            margin-top: 20px;
        }
        .message-area textarea {
            width: 100%;
            height: 100px;
            margin-bottom: 10px;
        }
        .card-selector {
            display: grid;
            grid-template-columns: repeat(13, 1fr);
            gap: 5px;
            margin-top: 20px;
        }
        .shuffle-order {
            margin-top: 20px;
        }
        .shuffle-order textarea {
            width: 100%;
            height: 100px;
            margin-bottom: 10px;
        }
    </style>
</head>
<body>
    <h1>Secure Card Shuffle Cipher</h1>

    <div class="deck" id="deck"></div>

    <div class="card-selector" id="cardSelector" style="display: none;"></div>

    <div class="action-buttons">
        <button class="action-button" onclick="resetDeck()">Reset</button>
        <button class="action-button" onclick="randomShuffle()">Random Shuffle</button>
        <button class="action-button" onclick="undo()">Undo</button>
    </div>

    <div id="timer">Time: 00:00</div>

    <div id="message"></div>

    <div class="shuffle-order">
        <h2>Shuffle Order</h2>
        <textarea id="shuffleOrderText" placeholder="Enter shuffle order here or click 'Get Current Order' to see the current shuffle"></textarea>
        <div class="action-buttons">
            <button class="action-button" onclick="getCurrentOrder()">Get Current Order</button>
            <button class="action-button" onclick="setOrderFromText()">Set Order from Text</button>
        </div>
    </div>

    <div class="message-area">
        <h2>Message Encryption/Decryption</h2>
        <textarea id="inputMessage" placeholder="Enter your message here"></textarea>
        <div class="action-buttons">
            <button class="action-button" onclick="processMessage('encrypt')">Encrypt</button>
            <button class="action-button" onclick="processMessage('decrypt')">Decrypt</button>
        </div>
        <textarea id="outputMessage" placeholder="Encrypted/Decrypted message will appear here" readonly></textarea>
    </div>

    <script>
        const suits = ['♥', '♦', '♣', '♠'];
        const values = ['A', '2', '3', '4', '5', '6', '7', '8', '9', '10', 'J', 'Q', 'K'];
        let selectedPosition;
        let startTime;
        let timerInterval;

        function updateDeck(deck) {
    const deckElement = document.getElementById('deck');
    deckElement.innerHTML = '';
    deck.forEach((cardIndex, position) => {
        const cardElement = document.createElement('div');
        cardElement.className = 'card';
        cardElement.onclick = () => selectPosition(position);
        if (cardIndex !== '') {
            const suit = suits[Math.floor(cardIndex / 13)];
            const value = values[cardIndex % 13];
            cardElement.textContent = value;
            cardElement.className += ` ${suit === '♥' || suit === '♦' ? 'hearts' : 'spades'}`;
            cardElement.setAttribute('data-suit', suit);
        } else {
            cardElement.textContent = '';  // Changed from position + 1 to empty string
        }
        deckElement.appendChild(cardElement);
    });
}

        function selectPosition(position) {
            selectedPosition = position;
            const cardSelector = document.getElementById('cardSelector');
            cardSelector.innerHTML = '';
            sendRequest('selectCard', { position })
                .then(data => {
                    data.availableCards.forEach(cardIndex => {
                        const button = document.createElement('button');
                        button.className = 'card';
                        const suit = suits[Math.floor(cardIndex / 13)];
                        const value = values[cardIndex % 13];
                        button.textContent = value;
                        button.className += ` ${suit === '♥' || suit === '♦' ? 'hearts' : 'spades'}`;
                        button.setAttribute('data-suit', suit);
                        button.onclick = () => selectCard(cardIndex);
                        cardSelector.appendChild(button);
                    });
                    cardSelector.style.display = 'grid';
                });
        }

        function selectCard(cardIndex) {
            sendRequest('selectCard', { cardIndex, position: selectedPosition })
                .then(data => {
                    updateDeck(data.deck);
                    document.getElementById('cardSelector').style.display = 'none';
                    highlightCard(selectedPosition);
                });
        }

        function resetDeck() {
            sendRequest('reset')
                .then(data => {
                    updateDeck(data.deck);
                    resetTimer();
                });
        }

        function randomShuffle() {
            sendRequest('random')
                .then(data => {
                    updateDeck(data.deck);
                    resetTimer();
                });
        }

        function undo() {
            sendRequest('undo')
                .then(data => {
                    updateDeck(data.deck);
                });
        }

        function sendRequest(action, data = {}) {
            return fetch('', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action, ...data })
            }).then(response => response.json());
        }

        function highlightCard(index) {
            const cards = document.querySelectorAll('.card');
            cards[index].classList.add('highlight');
            setTimeout(() => cards[index].classList.remove('highlight'), 1000);
        }

        function updateTimer() {
            const now = new Date();
            const timeDiff = now - startTime;
            const minutes = Math.floor(timeDiff / 60000);
            const seconds = Math.floor((timeDiff % 60000) / 1000);
            document.getElementById('timer').textContent = `Time: ${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
        }

        function resetTimer() {
            clearInterval(timerInterval);
            startTime = new Date();
            timerInterval = setInterval(updateTimer, 1000);
            updateTimer();
        }

        function processMessage(action) {
            const input = document.getElementById('inputMessage').value;
            const deck = Array.from(document.querySelectorAll('.card')).map(card => card.textContent + (card.getAttribute('data-suit') || ''));
            const output = action === 'encrypt' ? encrypt(input, deck) : decrypt(input, deck);
            document.getElementById('outputMessage').value = output;
        }

        function encrypt(message, deck) {
    return message.split('').map(char => {
        if (char === ' ') return ' ';
        const index = char.toUpperCase().charCodeAt(0) - 65;
        if (index >= 0 && index < 26) {
            return deck[index % 52];
        }
        return char;
    }).join(' ');
}

function decrypt(message, deck) {
    return message.split(' ').map(char => {
        if (char === '') return ' ';
        const index = deck.indexOf(char);
        if (index !== -1) {
            return String.fromCharCode((index % 26) + 65);
        }
        return char;
    }).join('');
}

        function getCurrentOrder() {
    const deck = Array.from(document.querySelectorAll('.card')).map(card => {
        const value = card.textContent;
        const suit = card.getAttribute('data-suit');
        if (suit) {
            return value + suit;
        }
        return null;
    }).filter(card => card !== null);
    document.getElementById('shuffleOrderText').value = deck.join(' ');
}

        function setOrderFromText() {
            const orderText = document.getElementById('shuffleOrderText').value;
            const cards = orderText.split(' ');
            if (cards.length !== 52) {
                alert('Invalid shuffle order. Please ensure you have exactly 52 cards.');
                return;
            }
            
            let availableCards = [];
            for (let i = 0; i < 52; i++) {
                const suit = suits[Math.floor(i / 13)];
                const value = values[i % 13];
                availableCards.push(value + suit);
            }
            
            let newDeck = new Array(52).fill('');
            let valid = true;
            
            cards.forEach((card, index) => {
                const cardIndex = availableCards.indexOf(card);
                if (cardIndex === -1) {
                    valid = false;
                    alert(`Invalid card: ${card}`);
                    return;
                }
                newDeck[index] = cardIndex;
                availableCards[cardIndex] = null;
            });
            
            if (valid) {
                sendRequest('setCustomOrder', { customOrder: newDeck })
                    .then(data => {
                        updateDeck(data.deck);
                        resetTimer();
                    });
            }
        }

        // Initialize the deck and timer
        sendRequest('reset')
            .then(data => {
                updateDeck(data.deck);
                resetTimer();
            });
    </script>
</body>
</html>