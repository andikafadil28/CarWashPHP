const CACHE_NAME = 'carwash-shell-v1';
const APP_SHELL = [
  './login',
  './css/sb-admin-2.min.css',
  './css/theme-kantin.css',
  './assets/brand/carwash-logo.svg'
];

self.addEventListener('install', event => {
  event.waitUntil(caches.open(CACHE_NAME).then(cache => cache.addAll(APP_SHELL)));
  self.skipWaiting();
});

self.addEventListener('activate', event => {
  event.waitUntil(caches.keys().then(keys => Promise.all(
    keys.filter(key => key !== CACHE_NAME).map(key => caches.delete(key))
  )));
  self.clients.claim();
});

self.addEventListener('fetch', event => {
  const request = event.request;
  const url = new URL(request.url);
  if (request.method !== 'GET' || url.origin !== self.location.origin) return;

  if (request.mode === 'navigate') {
    event.respondWith(fetch(request).catch(() => caches.match('./login')));
    return;
  }

  event.respondWith(caches.match(request).then(cached => cached || fetch(request)));
});
