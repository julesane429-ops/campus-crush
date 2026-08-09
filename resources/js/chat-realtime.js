/**
 * Temps réel du chat (présence, messages entrants, indicateur de frappe).
 *
 * Echo + Pusher sont bundlés par Vite au lieu d'être chargés depuis
 * js.pusher.com et cdnjs : versions verrouillées par package-lock, et deux
 * origines de moins à autoriser dans la CSP.
 *
 * Le script inline de messages/chat.blade.php appelle `window.ccInitChatRealtime()`
 * en lui passant ses callbacks. Ce module étant chargé via @vite (donc différé),
 * il est toujours évalué AVANT `DOMContentLoaded` — la fonction existe donc au
 * moment où la vue l'appelle.
 */
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;

/**
 * @param {object}   cfg
 * @param {string}   cfg.key           clé applicative Pusher
 * @param {string}   cfg.cluster       cluster Pusher (ex. 'eu')
 * @param {number}   cfg.matchId
 * @param {number}   cfg.myId
 * @param {string}   cfg.csrfToken
 * @param {function} cfg.onPresence    (isOtherOnline: boolean) => void
 * @param {function} cfg.onMessage     (payload) => void
 * @param {function} cfg.onTyping      () => void
 * @returns {object|null} le canal Echo, ou null si non configuré
 */
window.ccInitChatRealtime = function initChatRealtime(cfg) {
    if (!cfg?.key) return null;

    window.Echo = new Echo({
        broadcaster: 'pusher',
        key: cfg.key,
        cluster: cfg.cluster || 'eu',
        forceTLS: true,
        disableStats: true,
        authEndpoint: '/broadcasting/auth',
        auth: { headers: { 'X-CSRF-TOKEN': cfg.csrfToken } },
    });

    const channel = window.Echo.join('chat.' + cfg.matchId);

    channel.here((users) => cfg.onPresence(users.some((u) => u.id !== cfg.myId)));
    channel.joining((user) => { if (user.id !== cfg.myId) cfg.onPresence(true); });
    channel.leaving((user) => { if (user.id !== cfg.myId) cfg.onPresence(false); });

    channel.listen('.MessageSent', (data) => {
        if (data.senderId === cfg.myId) return;
        cfg.onMessage(data);
    });

    channel.listen('.UserTyping', (data) => {
        if (data.userId === cfg.myId) return;
        cfg.onTyping();
    });

    return channel;
};
