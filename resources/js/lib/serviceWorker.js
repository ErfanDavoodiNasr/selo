import {basePath, config} from './config.js';

export function registerServiceWorker() {
    if (!config.app?.enable_service_worker) return;
    if (!('serviceWorker' in navigator)) return;

    const swUrl = `${basePath}/sw.js`;
    window.addEventListener('load', () => {
        navigator.serviceWorker.register(swUrl, {scope: basePath ? `${basePath}/` : '/'}).catch(() => {
            // non-fatal
        });
    });
}
