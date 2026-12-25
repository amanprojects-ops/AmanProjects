// Self-Hosted Web Push Service Worker (No third-party push API required)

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
