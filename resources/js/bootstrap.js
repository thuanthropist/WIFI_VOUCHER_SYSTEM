import axios from 'axios';
window.axios = axios;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

// No Laravel Echo: the portal polls for payment status (captive-portal clients can't hold a websocket open).
