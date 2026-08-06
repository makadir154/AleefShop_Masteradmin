window._ = require('lodash');

window.axios = require('axios');
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

/**
 * Laravel Echo / Reverb is only started when a Reverb key is configured.
 * This keeps local and non-realtime deployments from opening an unnecessary
 * WebSocket connection.
 */
if (process.env.MIX_REVERB_APP_KEY) {
    const Echo = require('laravel-echo').default;
    const Pusher = require('pusher-js').default;

    window.Pusher = Pusher;

    window.Echo = new Echo({
        broadcaster: 'reverb',
        key: process.env.MIX_REVERB_APP_KEY,
        wsHost: process.env.MIX_REVERB_HOST || window.location.hostname,
        wsPort: Number(process.env.MIX_REVERB_PORT || 80),
        wssPort: Number(process.env.MIX_REVERB_PORT || 443),
        forceTLS: (process.env.MIX_REVERB_SCHEME || 'https') === 'https',
        enabledTransports: ['ws', 'wss'],
    });
}
