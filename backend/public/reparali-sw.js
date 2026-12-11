'use strict';
// Seuls les fichiers publics sont mis en cache : JAMAIS de données personnelles,
// cookies, comptes ou réservations. Hors ligne, Réparali nécessite une connexion.
const CACHE='reparali-static-1';
const STATIC=['/reparali-assets/site.css','/reparali-assets/site.js','/reparali-assets/logo.svg'];
self.addEventListener('install',event=>event.waitUntil(caches.open(CACHE).then(cache=>cache.addAll(STATIC))));
self.addEventListener('activate',event=>event.waitUntil(caches.keys().then(keys=>Promise.all(keys.filter(k=>k!==CACHE).map(k=>caches.delete(k))))));
self.addEventListener('fetch',event=>{
  const url=new URL(event.request.url);
  if(event.request.method!=='GET'||url.origin!==self.location.origin||!STATIC.includes(url.pathname))return;
  event.respondWith(caches.match(event.request).then(cached=>cached||fetch(event.request)));
});
