import axios from 'axios';

window.axios = axios;
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

// Le token CSRF est déjà dans <head> sur toutes les pages : on le câble une
// fois ici pour que tout appel axios/POST passe la vérification Laravel.
const csrf = document.head.querySelector('meta[name="csrf-token"]');
if (csrf) {
    window.axios.defaults.headers.common['X-CSRF-TOKEN'] = csrf.content;
}
