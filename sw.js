// Service worker: simpan file aplikasi agar bisa dibuka tanpa internet/server.
// Naikkan VERSI setiap kali index.html diubah supaya cache diperbarui.
const VERSI = "catatan-v6";
const FILES = ["./", "index.html", "manifest.json", "icons/icon-192.png", "icons/icon-512.png", "icons/icon-maskable-512.png", "panduan-tema.md"];

self.addEventListener("install", e => {
  e.waitUntil(caches.open(VERSI).then(c => c.addAll(FILES)).then(() => self.skipWaiting()));
});

self.addEventListener("activate", e => {
  e.waitUntil(
    caches.keys().then(keys => Promise.all(keys.filter(k => k !== VERSI).map(k => caches.delete(k))))
      .then(() => self.clients.claim())
  );
});

// Ambil dari jaringan dulu (supaya selalu versi terbaru), kalau gagal pakai cache.
self.addEventListener("fetch", e => {
  if (e.request.method !== "GET") return;
  if (new URL(e.request.url).pathname.includes("/api/")) return;   // akun & sinkronisasi: selalu langsung ke server
  e.respondWith(
    fetch(e.request)
      .then(res => {
        const copy = res.clone();
        caches.open(VERSI).then(c => c.put(e.request, copy));
        return res;
      })
      .catch(() => caches.match(e.request, { ignoreSearch: true }).then(r => r || caches.match("index.html")))
  );
});

// Klik notifikasi / tombolnya (Tunda, Selesai) -> teruskan ke aplikasi, buka kalau tertutup.
self.addEventListener("notificationclick", e => {
  e.notification.close();
  const { id, k } = e.notification.data || {};
  const action = e.action || "";
  e.waitUntil(self.clients.matchAll({ type: "window", includeUncontrolled: true }).then(list => {
    if (list.length) {
      if (action) list[0].postMessage({ type: "notif", action, id, k });
      return list[0].focus();
    }
    const q = action ? `?notif=${action}&id=${encodeURIComponent(id)}&k=${k}` : "";
    return self.clients.openWindow("./" + q);
  }));
});
