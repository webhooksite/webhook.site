import Echo from 'laravel-echo';
import Pusher from 'pusher-js';
import { io } from 'socket.io-client';

window.Pusher = Pusher;

if (AppConfig.Broadcaster === 'socket.io') {
    window.Echo = new Echo({
        broadcaster: 'socket.io',
        client: io,
        host: AppConfig.EchoHostMode === 'port'
            ? window.location.hostname + ':6001'
            : window.location.origin,
    });
} else if (AppConfig.Broadcaster === 'pusher') {
    window.Echo = new Echo({
        broadcaster: 'pusher',
        key: AppConfig.PusherKey,
        cluster: AppConfig.PusherCluster,
        forceTLS: true,
    });
}
