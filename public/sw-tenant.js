// Service Worker minimal khusus panel staff (/admin) agar memenuhi syarat installable PWA.
// Sengaja network-only tanpa caching HTML/Livewire agar token CSRF, session, & data tenant selalu segar.
self.addEventListener('install', () => {
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(self.clients.claim());
});

self.addEventListener('fetch', (event) => {
    if (event.request.mode === 'navigate') {
        event.respondWith(fetch(event.request));
    }
});
