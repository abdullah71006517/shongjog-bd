// বাংলা মন্তব্য: অফলাইনে সাইট চলার জন্য ক্যাশ রাখে। কাজ বদলানো হয়নি, শুধু মন্তব্য যোগ করা হয়েছে।
const CACHE='shongjog-shell-v1';
const SHELL=['./','./assets/css/app.css','./assets/js/app.js','./assets/brand/logo.svg','./manifest.webmanifest'];
self.addEventListener('install',e=>{e.waitUntil(caches.open(CACHE).then(c=>c.addAll(SHELL)).then(()=>self.skipWaiting()));});
self.addEventListener('activate',e=>{e.waitUntil(caches.keys().then(ks=>Promise.all(ks.filter(k=>k!==CACHE).map(k=>caches.delete(k)))));});
self.addEventListener('fetch',e=>{
  if(e.request.method!=='GET')return;
  e.respondWith(fetch(e.request).then(r=>{const copy=r.clone();caches.open(CACHE).then(c=>c.put(e.request,copy));return r;}).catch(()=>caches.match(e.request).then(r=>r||caches.match('./'))));
});
