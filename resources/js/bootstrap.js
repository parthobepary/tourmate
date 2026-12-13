import axios from 'axios';
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.axios = axios;
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

// The websocket is an upgrade to the experience, never the thing that
// stores a message. If Reverb is not running, the app still works — the
// pages just stop updating on their own.
window.Pusher = Pusher;

// The scheme comes from the environment, so it may carry quotes around
// it. A quoted "https" is not "https", and the socket would then be
// opened insecurely — which a browser on a secure page refuses to do.
const reverbScheme = String(import.meta.env.VITE_REVERB_SCHEME ?? 'https')
    .replace(/^["']|["']$/g, '')
    .trim();

window.Echo = new Echo({
    broadcaster: 'reverb',
    key: import.meta.env.VITE_REVERB_APP_KEY,
    wsHost: import.meta.env.VITE_REVERB_HOST,
    wsPort: import.meta.env.VITE_REVERB_PORT ?? 80,
    wssPort: import.meta.env.VITE_REVERB_PORT ?? 443,
    forceTLS: reverbScheme === 'https',
    enabledTransports: ['ws', 'wss'],
});
