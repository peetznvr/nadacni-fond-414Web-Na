// server.js — Opravená verze s lepším laděním

const WebSocket = require('ws');
const http = require('http');
const url = require('url');

// Pomocné funkce
const RANK_SEVEN = 0;
const RANK_QUEEN = 5;
const RANK_ACE = 7;

function getSuit(card) {
    return Math.floor(card / 8);
}

function getRank(card) {
    return card % 8;
}

function createDeck() {
    const deck = [];
    for (let i = 0; i < 32; i++) deck.push(i);
    return deck.sort(() => Math.random() - 0.5);
}

// Hra
class Game {
    constructor() {
        this.players = []; // [{ id, ws, name, hand }]
        this.deck = [];
        this.upcard = null;
        this.toDraw = 1;
        this.currentPlayerIndex = 0;
    }

    addPlayer(ws, name) {
        const player = { id: Date.now() + Math.random(), ws, name, hand: {} };
        this.players.push(player);
        return player;
    }

    start() {
        if (this.players.length < 1) return;
        this.deck = createDeck();
        this.players.forEach(p => {
            p.hand = {};
            for (let i = 0; i < 4; i++) {
                const card = this.deck.pop();
                p.hand[card] = true;
            }
        });
        this.upcard = this.deck.pop();
        this.toDraw = (getRank(this.upcard) === RANK_SEVEN ? 2 : (getRank(this.upcard) === RANK_ACE ? 0 : 1));
        this.currentPlayerIndex = 0;
        this.broadcastState();
    }

    broadcastState() {
        const playerNames = this.players.map(p => p.name);
        this.players.forEach((player, i) => {
            const isCurrent = i === this.currentPlayerIndex;
            const otherNames = {};
            this.players.forEach((p, j) => {
                if (j !== i) {
                    otherNames[(j - i + this.players.length) % this.players.length] = p.name;
                }
            });

            const data = {
                cards: Object.keys(player.hand).map(Number),
                upcard: this.upcard,
                action: isCurrent ? (this.toDraw === 0 ? 'pass' : `draw${this.toDraw === 1 ? '' : ' ' + this.toDraw}`) : '',
                start: this.players.length,
                playing: (this.players.length - i) % this.players.length,
                names: otherNames
            };

            if (getRank(this.upcard) === RANK_QUEEN) {
                data.suit = getSuit(this.upcard);
            }

            try {
                player.ws.send(JSON.stringify(data));
            } catch (e) {
                console.error(`Error sending to player ${player.name}:`, e.message);
            }
        });
    }

    play(playerId, msg) {
        const playerIndex = this.players.findIndex(p => p.id === playerId);
        if (playerIndex === -1) return;

        const player = this.players[playerIndex];
        if (playerIndex !== this.currentPlayerIndex) {
            try {
                player.ws.send(JSON.stringify({ message: "Not your turn." }));
            } catch (e) {}
            return;
        }

        if (msg.name) {
            player.name = msg.name.substring(0, 20);
            this.broadcastState();
            return;
        }

        const data = { upcard: this.upcard };
        let playedCard = null;

        if (msg.card == 32) {
            // Tah z balíčku
            const cards = [];
            for (let i = 0; i < this.toDraw && this.deck.length > 0; i++) {
                const drawn = this.deck.pop();
                player.hand[drawn] = true;
                cards.push(drawn);
            }
            if (cards.length > 0) {
                try {
                    player.ws.send(JSON.stringify({ cards }));
                } catch (e) {}
            }
            this.toDraw = 1;
            playedCard = null;
        } else {
            const card = Number(msg.card);
            if (!player.hand[card]) {
                try {
                    player.ws.send(JSON.stringify({ message: "You don't have this card." }));
                } catch (e) {}
                return;
            }

            // Kontrola pravidel
            if (this.toDraw > 1 && getRank(card) !== RANK_SEVEN) {
                try {
                    player.ws.send(JSON.stringify({ message: "You can play only Seven on top of Seven." }));
                } catch (e) {}
                return;
            }
            if (this.toDraw === 0 && getRank(card) !== RANK_ACE) {
                try {
                    player.ws.send(JSON.stringify({ message: "You can play only Ace