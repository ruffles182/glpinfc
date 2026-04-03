self.addEventListener('install', (event) => {
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(self.clients.claim());
});

// Sin cachear nada por ahora para evitar "mezcla rara" mientras desarrollas
self.addEventListener('fetch', () => {});
