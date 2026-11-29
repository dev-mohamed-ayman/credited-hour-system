{{-- Push subscription + app badge helpers for the installed student app. --}}
<script>
    window.studentApp = window.studentApp || (() => {
        const vapidKey = @js(config('webpush.vapid.public_key'));
        const endpoints = {
            store: @js(route('student.push-subscriptions.store')),
            destroy: @js(route('student.push-subscriptions.destroy')),
        };
        const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';
        const isIos = /iphone|ipad|ipod/i.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
        const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
        const supported = Boolean(vapidKey) && 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;

        const toKey = (base64) => {
            const padded = (base64 + '='.repeat((4 - base64.length % 4) % 4)).replace(/-/g, '+').replace(/_/g, '/');
            return Uint8Array.from(atob(padded), (char) => char.charCodeAt(0));
        };
        const registration = () => Promise.race([
            navigator.serviceWorker.ready,
            new Promise((resolve, reject) => setTimeout(() => reject(new Error('sw-timeout')), 8000)),
        ]);
        const send = (method, url, body) => fetch(url, {
            method,
            headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf()},
            credentials: 'same-origin',
            body: JSON.stringify(body),
        });
        const save = (subscription) => send('POST', endpoints.store, {
            ...subscription.toJSON(),
            contentEncoding: (PushManager.supportedContentEncodings || ['aes128gcm'])[0],
        });

        return {
            setBadge(count) {
                try {
                    if (!('setAppBadge' in navigator)) { return; }
                    count > 0 ? navigator.setAppBadge(count) : navigator.clearAppBadge();
                } catch (error) { /* badges unsupported */ }
            },

            /** @returns {Promise<'enabled'|'disabled'|'denied'|'needs-install'|'unsupported'>} */
            async status() {
                if (!supported) { return isIos && !isStandalone ? 'needs-install' : 'unsupported'; }
                if (Notification.permission === 'denied') { return 'denied'; }
                try {
                    const subscription = await (await registration()).pushManager.getSubscription();
                    return subscription && Notification.permission === 'granted' ? 'enabled' : 'disabled';
                } catch (error) {
                    return 'unsupported';
                }
            },

            async enable() {
                const permission = await Notification.requestPermission();
                if (permission !== 'granted') { return permission === 'denied' ? 'denied' : 'disabled'; }
                const reg = await registration();
                const subscription = await reg.pushManager.getSubscription()
                    || await reg.pushManager.subscribe({userVisibleOnly: true, applicationServerKey: toKey(vapidKey)});
                const response = await save(subscription);
                return response.ok ? 'enabled' : 'disabled';
            },

            async disable() {
                const subscription = await (await registration()).pushManager.getSubscription();
                if (subscription) {
                    await send('DELETE', endpoints.destroy, {endpoint: subscription.endpoint});
                    await subscription.unsubscribe();
                }
                return 'disabled';
            },

            /** Re-link an existing browser subscription to whoever is signed in now. */
            async sync() {
                if (!supported || Notification.permission !== 'granted') { return; }
                try {
                    const subscription = await (await registration()).pushManager.getSubscription();
                    if (subscription) { await save(subscription); }
                } catch (error) { /* offline or no service worker */ }
            },
        };
    })();

    document.addEventListener('alpine:init', () => {
        Alpine.data('pushPrompt', () => ({
            state: 'loading',
            busy: false,
            async init() {
                this.state = await window.studentApp.status();
            },
            async enable() {
                this.busy = true;
                try {
                    this.state = await window.studentApp.enable();
                    if (this.state === 'enabled') { window.toast?.('success', 'تم تفعيل الإشعارات على هذا الجهاز'); }
                } catch (error) {
                    window.toast?.('error', 'تعذّر تفعيل الإشعارات، حاول مرة أخرى.');
                } finally {
                    this.busy = false;
                }
            },
            async disable() {
                this.busy = true;
                try { this.state = await window.studentApp.disable(); } finally { this.busy = false; }
            },
        }));
    });

    if (!sessionStorage.getItem('student-push-synced')) {
        window.addEventListener('load', () => {
            window.studentApp.sync();
            try { sessionStorage.setItem('student-push-synced', '1'); } catch (error) { /* storage blocked */ }
        });
    }
</script>
