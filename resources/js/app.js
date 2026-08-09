/**
 * Bundle commun à toutes les pages.
 *
 * Volontairement minimal : Alpine + le thème clair/sombre. Echo/Pusher n'est
 * PAS ici — seul le chat en a besoin, et instancier une connexion WebSocket
 * sur chaque page coûtait une socket ouverte par onglet pour rien
 * (`resources/js/chat.js` s'en charge à la demande).
 */
import './bootstrap';
import Alpine from 'alpinejs';
import './theme';

window.Alpine = Alpine;
Alpine.start();
