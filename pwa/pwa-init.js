/**
 * Club Manager – PWA Init  v2.0
 * Registriert Service Worker, zeigt Install-Banner, verwaltet Offline-Status
 */
(function() {
    'use strict';

    const cfg = window.TB_PWA || {};

    // ── Service Worker registrieren ───────────────────────────
    if ( 'serviceWorker' in navigator && cfg.sw_url ) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register( cfg.sw_url, { scope: cfg.sw_scope || '/' } )
                .then(reg => {
                    console.log('[TB-SW] Registered, scope:', reg.scope);

                    // Update im Hintergrund prüfen
                    reg.addEventListener('updatefound', () => {
                        const newWorker = reg.installing;
                        newWorker.addEventListener('statechange', () => {
                            if ( newWorker.state === 'installed' && navigator.serviceWorker.controller ) {
                                showUpdateBanner();
                            }
                        });
                    });
                })
                .catch(err => console.warn('[TB-SW] Registration failed:', err));
        });
    }

    // ── Offline / Online Banner ───────────────────────────────
    function createOfflineBanner() {
        const el = document.createElement('div');
        el.id    = 'tb-offline-banner';
        el.style.cssText = [
            'position:fixed','bottom:0','left:0','right:0',
            'background:#1e293b','color:#fff','text-align:center',
            'padding:10px 16px','font-size:13px','font-family:system-ui,sans-serif',
            'z-index:99999','transform:translateY(100%)','transition:transform .3s ease',
            'display:flex','align-items:center','justify-content:center','gap:8px',
        ].join(';');
        el.innerHTML = '<span>📡</span><span>' + (cfg.i18n?.offline_hint || 'Du bist offline.') + '</span>';
        document.body.appendChild(el);
        return el;
    }

    let offlineBanner = null;

    function updateOnlineStatus() {
        if ( ! offlineBanner ) offlineBanner = createOfflineBanner();
        if ( navigator.onLine ) {
            offlineBanner.style.transform = 'translateY(100%)';
        } else {
            offlineBanner.style.transform = 'translateY(0)';
        }
    }

    window.addEventListener('online',  updateOnlineStatus);
    window.addEventListener('offline', updateOnlineStatus);
    if ( document.readyState !== 'loading' ) updateOnlineStatus();
    else document.addEventListener('DOMContentLoaded', updateOnlineStatus);

    // ── Install-Banner (A2HS) ─────────────────────────────────
    let deferredPrompt = null;

    window.addEventListener('beforeinstallprompt', e => {
        e.preventDefault();
        deferredPrompt = e;

        // Nicht zeigen wenn bereits installiert oder Banner schon weggeklickt
        if ( sessionStorage.getItem('tb_install_dismissed') ) return;
        if ( window.matchMedia('(display-mode: standalone)').matches ) return;

        showInstallBanner();
    });

    function showInstallBanner() {
        const i18n = cfg.i18n || {};
        const banner = document.createElement('div');
        banner.id    = 'tb-install-banner';
        banner.style.cssText = [
            'position:fixed','bottom:80px','left:50%','transform:translateX(-50%)',
            'background:#1e293b','color:#fff','border-radius:16px',
            'padding:16px 20px','max-width:360px','width:calc(100% - 40px)',
            'box-shadow:0 8px 32px rgba(0,0,0,.4)','z-index:99998',
            'font-family:system-ui,sans-serif','animation:tb-slide-up .3s ease',
        ].join(';');
        banner.innerHTML = `
            <style>@keyframes tb-slide-up{from{opacity:0;transform:translateX(-50%) translateY(20px)}to{opacity:1;transform:translateX(-50%) translateY(0)}}</style>
            <div style="display:flex;gap:12px;align-items:flex-start">
                <div style="font-size:32px;line-height:1">🎾</div>
                <div style="flex:1">
                    <div style="font-weight:700;margin-bottom:4px">${i18n.install_prompt || 'App installieren'}</div>
                    <div style="font-size:12px;color:#94a3b8;line-height:1.4">${i18n.install_desc || 'Als App auf dem Homescreen speichern'}</div>
                    <div style="display:flex;gap:8px;margin-top:12px">
                        <button id="tb-install-btn" style="flex:1;padding:8px;background:#2D6A3F;color:#fff;border:none;border-radius:8px;font-weight:700;cursor:pointer;font-family:inherit;font-size:13px">${i18n.install_btn || 'Installieren'}</button>
                        <button id="tb-install-later" style="padding:8px 12px;background:#334155;color:#fff;border:none;border-radius:8px;cursor:pointer;font-family:inherit;font-size:13px">${i18n.install_later || 'Später'}</button>
                    </div>
                </div>
            </div>`;

        document.body.appendChild(banner);

        document.getElementById('tb-install-btn').addEventListener('click', async () => {
            if ( ! deferredPrompt ) return;
            deferredPrompt.prompt();
            const { outcome } = await deferredPrompt.userChoice;
            deferredPrompt = null;
            banner.remove();
            if ( outcome === 'accepted' ) console.log('[TB-PWA] User accepted install');
        });

        document.getElementById('tb-install-later').addEventListener('click', () => {
            sessionStorage.setItem('tb_install_dismissed', '1');
            banner.remove();
        });
    }

    // ── Update-Banner ─────────────────────────────────────────
    function showUpdateBanner() {
        if ( document.getElementById('tb-update-banner') ) return;
        const banner = document.createElement('div');
        banner.id    = 'tb-update-banner';
        banner.style.cssText = 'position:fixed;top:0;left:0;right:0;background:#2D6A3F;color:#fff;padding:10px 16px;text-align:center;z-index:99999;font-family:system-ui,sans-serif;font-size:13px;display:flex;align-items:center;justify-content:center;gap:12px';
        banner.innerHTML = '<span>🔄 Neue Version verfügbar</span><button onclick="location.reload()" style="padding:5px 12px;background:#fff;color:#2D6A3F;border:none;border-radius:6px;font-weight:700;cursor:pointer;font-size:12px">Aktualisieren</button>';
        document.body.insertAdjacentElement('afterbegin', banner);
    }

    // ── Push Notifications ────────────────────────────────────
    window.TB_PWA_subscribePush = async function() {
        if ( ! ('PushManager' in window) ) return console.warn('Push not supported');
        if ( ! cfg.vapid_key ) return console.warn('No VAPID key configured');

        const permission = await Notification.requestPermission();
        if ( permission !== 'granted' ) return;

        try {
            const reg = await navigator.serviceWorker.ready;
            const sub = await reg.pushManager.subscribe({
                userVisibleOnly:      true,
                applicationServerKey: urlBase64ToUint8Array(cfg.vapid_key),
            });

            await fetch(cfg.ajax_url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({
                    action:       'tb_save_push_sub',
                    nonce:        cfg.nonce,
                    subscription: JSON.stringify(sub),
                }),
            });
            console.log('[TB-PWA] Push subscription saved');
        } catch(e) {
            console.warn('[TB-PWA] Push subscription failed:', e);
        }
    };

    function urlBase64ToUint8Array(base64String) {
        const padding  = '='.repeat((4 - base64String.length % 4) % 4);
        const base64   = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
        const rawData  = window.atob(base64);
        return Uint8Array.from([...rawData].map(char => char.charCodeAt(0)));
    }

})();
