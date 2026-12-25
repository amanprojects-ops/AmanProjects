// Self-Hosted Admin PWA Service Worker (Offline shell + W3C Web Push)
const CACHE_NAME = "aman-admin-pwa-v1";
const STATIC_ASSETS = ["/admin-manifest.json", "/icons/admin-192.png", "/icons/admin-512.png"];

self.addEventListener("install", function (event) {
  event.waitUntil(
    caches.open(CACHE_NAME).then(function (cache) {
      return cache.addAll(STATIC_ASSETS).catch(function () {});
    })
  );
  self.skipWaiting();
});

self.addEventListener("activate", function (event) {
  event.waitUntil(
    caches.keys().then(function (keys) {
      return Promise.all(
        keys.filter((k) => k !== CACHE_NAME).map((k) => caches.delete(k))
      );
    })
  );
  self.clients.claim();
});

self.addEventListener("fetch", function (event) {
  const req = event.request;
  if (req.method !== "GET") return;
  const url = new URL(req.url);
  if (url.origin !== self.location.origin) return;

  // Cache-first only for static icons/manifest; keep admin HTML always fresh from network
  if (STATIC_ASSETS.includes(url.pathname)) {
    event.respondWith(
      caches.match(req).then(function (cached) {
        return cached || fetch(req);
      })
    );
  }
});

// Self-Hosted Web Push Notification handler (No third-party push API)
self.addEventListener("push", function (event) {
  let payload = {
    title: "Call Reminder",
    body: "You have a scheduled customer call.",
    url: "/admin/call-schedules",
    tag: "call-reminder",
  };

  if (event.data) {
    try {
      const parsed = event.data.json();
      payload = Object.assign(payload, parsed);
    } catch (_) {
      payload.body = event.data.text();
    }
  }

  event.waitUntil(
    self.registration.showNotification(payload.title, {
      body: payload.body,
      icon: "/icons/admin-192.png",
      badge: "/icons/admin-192.png",
      tag: payload.tag || "call-reminder",
      renotify: true,
      requireInteraction: true,
      data: { url: payload.url || "/admin/call-schedules" },
    })
  );
});

self.addEventListener("notificationclick", function (event) {
  event.notification.close();
  const targetUrl = (event.notification.data && event.notification.data.url) || "/admin/call-schedules";

  event.waitUntil(
    clients.matchAll({ type: "window", includeUncontrolled: true }).then(function (clientList) {
      for (let i = 0; i < clientList.length; i++) {
        const client = clientList[i];
        if (client.url.includes("/admin/") && "focus" in client) {
          client.navigate(targetUrl);
          return client.focus();
        }
      }
      if (clients.openWindow) {
        return clients.openWindow(targetUrl);
      }
    })
  );
});
