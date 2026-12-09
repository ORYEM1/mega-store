import Echo from "laravel-echo";
import Pusher from "pusher-js";

const appKey = import.meta.env.VITE_REVERB_APP_KEY;

let echo = null;

// Only initialize Echo when a Reverb application key exists.
if (appKey) {
    window.Pusher = Pusher;

    echo = new Echo({
        broadcaster: "reverb",

        key: appKey,

        wsHost: import.meta.env.VITE_REVERB_HOST,

        wsPort: Number(import.meta.env.VITE_REVERB_PORT || 8080),

        wssPort: Number(import.meta.env.VITE_REVERB_PORT || 8080),

        forceTLS: import.meta.env.VITE_REVERB_SCHEME === "https",

        enabledTransports: ["ws", "wss"],
    });
}

export default echo;
