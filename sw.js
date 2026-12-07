/* SolarMall PH /consult/ service worker — scope /consult/ only.
   Caches ONLY public interface assets. Never caches api.php (bookings, chat, voice),
   admin/setup pages, data/, private/, or any non-GET request. Customer answers live
   only in the visitor's own browser storage, never in this cache. */
const V = 'solarmall-consult-v4';
const SHELL = ['./', './js/catalog.js', './js/solarcalc.js', './js/builder.js', './js/home3d.js', './assets/home.glb?v=1', './scene-backup.webp', './scene-night.webp', './manifest.webmanifest', './sol-face.jpg', './scene-still.webp', './sol-holo.webp', './sol-call.jpg'];
const PUBLIC_OUTSIDE = ['/shop/assets/logo_nav.png', '/assets/icon-192.png', '/assets/icon-512.png', '/assets/icon-maskable-512.png', '/assets/apple-touch-icon.png'];
const NEVER = /\/consult\/(api|admin|setup)\.php|\/consult\/(data|private)\//i;
const STATIC = /\.(?:jpg|jpeg|png|webp|svg|webmanifest|js|glb)$/i;

self.addEventListener('install', e => {
  e.waitUntil(caches.open(V).then(c => c.addAll(SHELL)).then(() => self.skipWaiting()));
});
self.addEventListener('activate', e => {
  e.waitUntil(caches.keys().then(ks => Promise.all(ks.filter(k => k.startsWith('solarmall-consult-') && k !== V).map(k => caches.delete(k))))
    .then(() => self.clients.claim()));
});
self.addEventListener('fetch', e => {
  const req = e.request;
  if (req.method !== 'GET') return;                       // bookings, chat and voice are POST: never touched
  const url = new URL(req.url);
  if (url.origin !== self.location.origin) return;       // fonts etc. go straight to the network
  if (NEVER.test(url.pathname)) return;
  const inScope = url.pathname.startsWith('/consult/');
  if (req.mode === 'navigate') {
    if (!inScope) return;
    // network first; offline -> cached page (it shows the "needs a connection" notice)
    e.respondWith(fetch(req).catch(() => caches.match('./', { ignoreSearch: true })));
    return;
  }
  if ((inScope && STATIC.test(url.pathname)) || PUBLIC_OUTSIDE.includes(url.pathname)) {
    e.respondWith(caches.open(V).then(async c => {
      const hit = await c.match(req);
      const net = fetch(req).then(r => { if (r && r.ok && r.type === 'basic') c.put(req, r.clone()); return r; }).catch(() => hit);
      return hit || net;
    }));
  }
});
