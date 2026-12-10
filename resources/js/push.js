function urlBase64ToUint8Array(base64String) {
    const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
    const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
    const raw = atob(base64);
    return Uint8Array.from([...raw].map((c) => c.charCodeAt(0)));
}

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.content ?? '';
}

async function send(method, url, body) {
    const response = await fetch(url, {
        method,
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': csrfToken(),
        },
        body: JSON.stringify(body),
    });

    if (!response.ok) {
        throw new Error('Permintaan gagal (' + response.status + ')');
    }
}

export function pushToggle({ publicKey, subscribeUrl, unsubscribeUrl }) {
    return {
        // unsupported | blocked | off | on | busy
        state: 'busy',
        message: '',

        async init() {
            if (!('serviceWorker' in navigator) || !('PushManager' in window) || !window.isSecureContext) {
                this.state = 'unsupported';
                return;
            }

            if (Notification.permission === 'denied') {
                this.state = 'blocked';
                return;
            }

            const registration = await navigator.serviceWorker.register('/sw.js');
            await navigator.serviceWorker.ready;
            const existing = await registration.pushManager.getSubscription();
            this.state = existing ? 'on' : 'off';
        },

        async enable() {
            this.state = 'busy';
            this.message = '';

            try {
                const permission = await Notification.requestPermission();
                if (permission !== 'granted') {
                    this.state = permission === 'denied' ? 'blocked' : 'off';
                    return;
                }

                const registration = await navigator.serviceWorker.ready;
                const subscription = await registration.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: urlBase64ToUint8Array(publicKey),
                });

                const json = subscription.toJSON();
                await send('POST', subscribeUrl, {
                    endpoint: json.endpoint,
                    keys: json.keys,
                    contentEncoding: (PushManager.supportedContentEncodings || ['aesgcm'])[0],
                });

                this.state = 'on';
            } catch (error) {
                this.message = error.message;
                this.state = 'off';
            }
        },

        async disable() {
            this.state = 'busy';
            this.message = '';

            try {
                const registration = await navigator.serviceWorker.ready;
                const subscription = await registration.pushManager.getSubscription();

                if (subscription) {
                    await send('DELETE', unsubscribeUrl, { endpoint: subscription.endpoint });
                    await subscription.unsubscribe();
                }

                this.state = 'off';
            } catch (error) {
                this.message = error.message;
                this.state = 'on';
            }
        },
    };
}
