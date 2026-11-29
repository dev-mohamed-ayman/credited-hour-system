{{-- "Install the app" banner: native prompt on Android/desktop Chrome, manual steps on iPhone/iPad Safari. --}}
<div class="pf-install" id="pfInstall" hidden>
    <img src="{{ asset('images/pwa/icon-192.png') }}" alt="" class="pf-install__icon">
    <div class="pf-install__text">
        <strong>ثبّت منصة الطالب على جهازك</strong>
        <small data-install-hint="native">افتحها من الشاشة الرئيسية زي أي تطبيق، وبشاشة كاملة.</small>
        <small data-install-hint="ios" hidden>اضغط زر المشاركة <i class="ti tabler-share-2"></i> في سفاري ثم اختر «إضافة إلى الشاشة الرئيسية».</small>
    </div>
    <button type="button" class="btn btn-gold btn-sm" data-install-action>تثبيت</button>
    <button type="button" class="btn-close btn-close-white" data-install-dismiss aria-label="إغلاق"></button>
</div>

<style>
    .pf-install { position: fixed; z-index: 1080; inset-inline: .75rem; bottom: calc(5rem + env(safe-area-inset-bottom)); display: flex; align-items: center; gap: .75rem; padding: .75rem .9rem; border-radius: 1rem; background: var(--pf-green-dark); color: #fff; box-shadow: 0 10px 30px rgba(0,0,0,.25); max-width: 30rem; margin-inline: auto; }
    .pf-install[hidden] { display: none; }
    .pf-install__icon { width: 2.75rem; height: 2.75rem; border-radius: .7rem; flex-shrink: 0; }
    .pf-install__text { flex: 1; min-width: 0; display: grid; gap: .15rem; }
    .pf-install__text small { color: rgba(255,255,255,.75); line-height: 1.6; }
    @media (min-width: 1200px) { .pf-install { bottom: 1.25rem; inset-inline-start: auto; inset-inline-end: 1.25rem; } }
</style>

<script>
    (() => {
        const banner = document.getElementById('pfInstall');
        const storageKey = 'pf-install-dismissed-at';
        const snoozeDays = 14;
        const standalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
        const isIos = /iphone|ipad|ipod/i.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
        let deferredPrompt = null;

        const snoozed = () => {
            try {
                const at = Number(localStorage.getItem(storageKey));
                return at > 0 && Date.now() - at < snoozeDays * 86400000;
            } catch (error) {
                return false;
            }
        };
        const hide = (remember) => {
            banner.hidden = true;
            if (remember) {
                try { localStorage.setItem(storageKey, String(Date.now())); } catch (error) { /* storage blocked */ }
            }
        };

        if (standalone || snoozed()) {
            return;
        }

        banner.querySelector('[data-install-dismiss]').addEventListener('click', () => hide(true));

        window.addEventListener('beforeinstallprompt', (event) => {
            event.preventDefault();
            deferredPrompt = event;
            banner.hidden = false;
        });

        banner.querySelector('[data-install-action]').addEventListener('click', async () => {
            if (!deferredPrompt) {
                return;
            }
            deferredPrompt.prompt();
            const choice = await deferredPrompt.userChoice;
            deferredPrompt = null;
            hide(choice.outcome !== 'accepted');
        });

        window.addEventListener('appinstalled', () => hide(false));

        if (isIos) {
            banner.querySelector('[data-install-hint="native"]').hidden = true;
            banner.querySelector('[data-install-hint="ios"]').hidden = false;
            banner.querySelector('[data-install-action]').hidden = true;
            banner.hidden = false;
        }
    })();
</script>
