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

// Without a key there is no websocket to open, and Echo throws if it is
// asked to start one anyway — which would take the whole page down with
// it, before Inertia has mounted. Leaving window.Echo unset instead is
// what every caller already checks for.
const reverbKey = import.meta.env.VITE_REVERB_APP_KEY;

if (reverbKey) {
    window.Echo = new Echo({
        broadcaster: 'reverb',
        key: reverbKey,
        wsHost: import.meta.env.VITE_REVERB_HOST,
        wsPort: import.meta.env.VITE_REVERB_PORT ?? 80,
        wssPort: import.meta.env.VITE_REVERB_PORT ?? 443,
        forceTLS: reverbScheme === 'https',
        enabledTransports: ['ws', 'wss'],
    });
} else {
    console.warn(
        'VITE_REVERB_APP_KEY is not set, so the live updates are off. ' +
        'The pages still work; they just will not refresh on their own.'
    );
}
