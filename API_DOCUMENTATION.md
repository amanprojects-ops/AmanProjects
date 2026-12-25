# AmanProjects REST API v1 — Developer Integration Guide

> **Base URL:** `https://amanprojects.com/api/v1` (Production) / `http://localhost/AmanProjects/api/v1` (Local)
> **Interactive Copy & Paste Portal:** `/api-docs`
> **Authentication:** Laravel Sanctum Bearer Token (`Authorization: Bearer <token>`)
> **Format:** `application/json`
> **Route Definition:** [`routes/api.php`](routes/api.php)

---

## 1. Authentication & Security Headers

Generate a token either programmatically via `POST /api/v1/auth/token` (`throttle:5,1`) or from **Admin Panel → API Tokens** (`/admin/api-tokens`).

Include these headers on authenticated requests:

```http
Authorization: Bearer YOUR_SANCTUM_TOKEN
Accept: application/json
Content-Type: application/json
X-Client-Name: PartnerIntegration
X-Client-Version: 1.0.0
```

For `POST /api/v1/leads/sync`, pass an `X-Idempotency-Key` UUID v4 header. Re-sending the same key with the exact same JSON payload replays the cached response without creating duplicate leads.

---

## 2. Endpoints Overview (`routes/api.php`)

| Method | Endpoint | Middleware / Limit | Purpose |
|---|---|---|---|
| `GET` | `/api/v1/ping` | Public | Lightweight health & connectivity check (Android app & Extension) |
| `POST` | `/api/v1/auth/token` | Public, `throttle:5,1` | Issue Sanctum token (`leads:sync`, `leads:validate`, `leads:read`) |
| `GET` | `/api/v1/auth/me` | `auth:sanctum` | Verify active token and inspect user/roles/permissions |
| `POST` | `/api/v1/auth/revoke` | `auth:sanctum` | Revoke the current Bearer token |
| `GET` | `/api/v1/services` | `auth:sanctum` | Fetch active services and pricing plans |
| `POST` | `/api/v1/leads/sync` | `auth:sanctum`, `throttle:60,1` | Idempotently sync 1–250 leads per batch |
| `GET` | `/api/v1/leads` | `auth:sanctum` | Paginated leads list (`status`, `category`, `search`, `per_page`) |
| `GET` | `/api/v1/leads/{id}` | `auth:sanctum` | Fetch full lead dossier with contacts, analyses, proposals & logs |
| `POST` | `/api/v1/leads/validate-contact` | `auth:sanctum`, `throttle:60,1` | Batch validate 1–50 emails & phone numbers |
| `POST` | `/api/v1/leads/{id}/analyze` | `auth:sanctum` | Run `OpportunityAnalysisEngine` scoring & gap audit |
| `POST` | `/api/v1/leads/{id}/proposals` | `auth:sanctum` | Generate a draft proposal (`201 Created`, requires admin approval) |
| `POST` | `/api/v1/leads/{id}/opt-out` | `auth:sanctum` | Blacklist SHA-256 contact hashes & scrub PII on the lead |

---

## 3. Drop-In Copy & Paste Clients

### 3.1 PHP (Native `cURL` Client Class)

```php
<?php

class AmanProjectsClient
{
    public function __construct(
        private string $baseUrl = 'https://amanprojects.com/api/v1',
        private ?string $token = 'YOUR_SANCTUM_TOKEN',
        private string $clientName = 'PartnerPHP',
        private string $clientVersion = '1.0.0'
    ) {
        $this->baseUrl = rtrim($this->baseUrl, '/');
    }

    public function authenticate(string $email, string $password, string $deviceName = 'Partner_PHP'): array
    {
        $res = $this->request('POST', '/auth/token', [
            'email' => $email,
            'password' => $password,
            'device_name' => $deviceName,
        ], [], null, false);

        if (!empty($res['data']['token'])) {
            $this->token = $res['data']['token'];
        }
        return $res;
    }

    public function me(): array { return $this->request('GET', '/auth/me'); }
    public function revoke(): array { return $this->request('POST', '/auth/revoke'); }
    public function getServices(): array { return $this->request('GET', '/services'); }
    public function listLeads(array $query = []): array { return $this->request('GET', '/leads', null, $query); }
    public function getLead(int $id): array { return $this->request('GET', "/leads/{$id}"); }
    public function validateContacts(array $items): array { return $this->request('POST', '/leads/validate-contact', ['items' => $items]); }
    public function analyzeLead(int $id): array { return $this->request('POST', "/leads/{$id}/analyze"); }
    public function createProposal(int $id, array $overrides = []): array { return $this->request('POST', "/leads/{$id}/proposals", $overrides); }
    public function optOutLead(int $id, string $reason): array { return $this->request('POST', "/leads/{$id}/opt-out", ['reason' => $reason]); }

    public function syncLeads(array $leads, array $batchMetadata = [], ?string $idempotencyKey = null): array
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        $idempotencyKey ??= vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));

        return $this->request('POST', '/leads/sync', [
            'batch_metadata' => $batchMetadata,
            'leads' => $leads,
        ], [], $idempotencyKey);
    }

    public function request(
        string $method,
        string $path,
        ?array $body = null,
        array $query = [],
        ?string $idempotencyKey = null,
        bool $withAuth = true
    ): array {
        $url = $this->baseUrl . $path . ($query ? '?' . http_build_query($query) : '');
        $headers = [
            'Accept: application/json',
            'Content-Type: application/json',
            'X-Client-Name: ' . $this->clientName,
            'X-Client-Version: ' . $this->clientVersion,
        ];
        if ($withAuth && $this->token) {
            $headers[] = 'Authorization: Bearer ' . $this->token;
        }
        if ($idempotencyKey) {
            $headers[] = 'X-Idempotency-Key: ' . $idempotencyKey;
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST  => strtoupper($method),
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_TIMEOUT        => 20,
        ]);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        }
        $raw = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $decoded = json_decode((string) $raw, true) ?? [];
        if ($status >= 400) {
            throw new RuntimeException($decoded['message'] ?? "HTTP {$status}", $status);
        }
        return $decoded;
    }
}
```

### 3.2 JavaScript (`fetch` — Browser & Node 18+)

```javascript
export class AmanProjectsClient {
  constructor({ baseUrl = 'https://amanprojects.com/api/v1', token = 'YOUR_SANCTUM_TOKEN' } = {}) {
    this.baseUrl = baseUrl.replace(/\/+$/, '');
    this.token = token;
  }

  async request(method, path, { body = null, query = null, idempotencyKey = null, auth = true } = {}) {
    const url = new URL(`${this.baseUrl}${path}`);
    if (query) {
      Object.entries(query).forEach(([k, v]) => v != null && url.searchParams.set(k, String(v)));
    }
    const headers = {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      ...(auth && this.token ? { Authorization: `Bearer ${this.token}` } : {}),
      ...(idempotencyKey ? { 'X-Idempotency-Key': idempotencyKey } : {}),
    };
    const res = await fetch(url.toString(), {
      method,
      headers,
      body: body !== null ? JSON.stringify(body) : undefined,
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) throw Object.assign(new Error(data.message || `HTTP ${res.status}`), { status: res.status, data });
    return data;
  }

  syncLeads(leads, batch_metadata = {}, key = crypto.randomUUID()) {
    return this.request('POST', '/leads/sync', { idempotencyKey: key, body: { batch_metadata, leads } });
  }
  validateContacts(items) { return this.request('POST', '/leads/validate-contact', { body: { items } }); }
  analyzeLead(id) { return this.request('POST', `/leads/${id}/analyze`); }
  createProposal(id, overrides = {}) { return this.request('POST', `/leads/${id}/proposals`, { body: overrides }); }
}
```

### 3.3 Axios (`npm install axios`)

```javascript
import axios from 'axios';

export function createAmanProjectsApi({ baseURL = 'https://amanprojects.com/api/v1', token = 'YOUR_SANCTUM_TOKEN' } = {}) {
  const http = axios.create({
    baseURL: baseURL.replace(/\/+$/, ''),
    timeout: 20000,
    headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
  });

  http.interceptors.request.use((config) => {
    if (token && !config.skipAuth) config.headers.Authorization = `Bearer ${token}`;
    if (config.url?.includes('/leads/sync') && !config.headers['X-Idempotency-Key']) {
      config.headers['X-Idempotency-Key'] = globalThis.crypto.randomUUID();
    }
    return config;
  });

  http.interceptors.response.use((r) => r.data);

  return {
    login: (email, password, device_name = 'Axios_App') => http.post('/auth/token', { email, password, device_name }, { skipAuth: true }),
    me: () => http.get('/auth/me'),
    revoke: () => http.post('/auth/revoke'),
    getServices: () => http.get('/services'),
    syncLeads: (leads, batch_metadata = {}) => http.post('/leads/sync', { batch_metadata, leads }),
    listLeads: (params = {}) => http.get('/leads', { params }),
    getLead: (id) => http.get(`/leads/${id}`),
    validateContacts: (items) => http.post('/leads/validate-contact', { items }),
    analyzeLead: (id) => http.post(`/leads/${id}/analyze`),
    createProposal: (id, payload = {}) => http.post(`/leads/${id}/proposals`, payload),
    optOutLead: (id, reason) => http.post(`/leads/${id}/opt-out`, { reason }),
  };
}
```

### 3.4 Python (`pip install requests`)

```python
import uuid
import requests


class AmanProjectsClient:
    def __init__(self, base_url: str = "https://amanprojects.com/api/v1", token: str = "YOUR_SANCTUM_TOKEN"):
        self.base_url = base_url.rstrip("/")
        self.session = requests.Session()
        self.session.headers.update({
            "Accept": "application/json",
            "Content-Type": "application/json",
            "Authorization": f"Bearer {token}",
        })

    def authenticate(self, email: str, password: str, device_name: str = "Python_Client") -> dict:
        r = self.session.post(f"{self.base_url}/auth/token", json={
            "email": email, "password": password, "device_name": device_name
        }, timeout=20)
        r.raise_for_status()
        data = r.json()
        token = data.get("data", {}).get("token")
        if token:
            self.session.headers["Authorization"] = f"Bearer {token}"
        return data

    def sync_leads(self, leads: list, batch_metadata: dict | None = None, idempotency_key: str | None = None) -> dict:
        r = self.session.post(
            f"{self.base_url}/leads/sync",
            headers={"X-Idempotency-Key": idempotency_key or str(uuid.uuid4())},
            json={"batch_metadata": batch_metadata or {}, "leads": leads},
            timeout=20,
        )
        r.raise_for_status()
        return r.json()

    def validate_contacts(self, items: list) -> dict:
        r = self.session.post(f"{self.base_url}/leads/validate-contact", json={"items": items}, timeout=20)
        r.raise_for_status()
        return r.json()

    def analyze_lead(self, lead_id: int) -> dict:
        r = self.session.post(f"{self.base_url}/leads/{lead_id}/analyze", timeout=20)
        r.raise_for_status()
        return r.json()

    def create_proposal(self, lead_id: int, overrides: dict | None = None) -> dict:
        r = self.session.post(f"{self.base_url}/leads/{lead_id}/proposals", json=overrides or {}, timeout=20)
        r.raise_for_status()
        return r.json()
```

---

## 4. Detailed Endpoint Reference

### 4.1 `POST /api/v1/auth/token` (Public, `throttle:5,1`)
Validates `email`, `password`, and optional `device_name` (max `100`). Issues a token with abilities `["leads:sync", "leads:validate", "leads:read"]`.

**Success `200 OK`:**
```json
{
  "status": "success",
  "data": {
    "token": "3|Kj8s9d7f6a5s4d3f2g1h...",
    "token_type": "Bearer",
    "expires_at": "2027-12-15T10:00:00+05:30",
    "user": {
      "id": 1,
      "name": "Aman Admin",
      "email": "admin@amanprojects.com",
      "roles": ["super-admin"]
    }
  }
}
```

### 4.2 `GET /api/v1/auth/me` & `POST /api/v1/auth/revoke`
- `GET /auth/me` returns `user_id`, `name`, `email`, `roles`, and `permissions` (`["all"]` or `["manage_leads"]`).
- `POST /auth/revoke` deletes `currentAccessToken()` and returns `{"status": "success", "message": "Token successfully revoked."}`.

### 4.3 `GET /api/v1/services`
Returns active services (`id`, `title`, `slug`, `desc`, `features`, `pricing_tiers`, `is_active`, `sort_order`) and plans (`id`, `name`, `price`, `period`, `desc`, `features`, `featured`).

### 4.4 `POST /api/v1/leads/sync` (`throttle:60,1`)
Validates `leads` (`1..250` items, `business_name` required). Deduplicates via `google_place_id` or `normalized_domain` + `primary_phone`, and skips leads matching `LeadOptOut`.

**Response `200 OK`:**
```json
{
  "status": "success",
  "data": {
    "sync_batch_id": 42,
    "idempotency_key": "550e8400-e29b-41d4-a716-446655440000",
    "summary": {
      "total": 1,
      "inserted": 1,
      "updated": 0,
      "skipped": 0,
      "failed": 0
    },
    "results": [
      {
        "lead_id": 105,
        "business_name": "Apex Digital Solutions",
        "action": "inserted",
        "status": "new"
      }
    ]
  }
}
```

### 4.5 `GET /api/v1/leads` & `GET /api/v1/leads/{id}`
- `GET /leads`: Supports query params `status`, `category`, `search`, `per_page` (`5..100`, default `15`), `page`.
- `GET /leads/{id}`: Returns the lead with `contacts`, `social_profiles`, `opportunity_analyses`, `proposals.items`, and `integration_logs`.

### 4.6 `POST /api/v1/leads/validate-contact` (`throttle:60,1`)
Validates `1..50` items (`type` in `email,phone,mobile,whatsapp`, `value` required).

### 4.7 `POST /api/v1/leads/{id}/analyze`
Runs `OpportunityAnalysisEngine` and transitions `status` from `new` to `analyzed`.

**Response `200 OK`:**
```json
{
  "status": "success",
  "data": {
    "id": 28,
    "lead_id": 105,
    "overall_score": 62,
    "web_score": 100,
    "mobile_score": 25,
    "seo_score": 35,
    "reputation_score": 60,
    "identified_gaps": [
      {
        "code": "NO_WEBSITE",
        "category": "web",
        "severity": "critical",
        "title": "Missing Business Website"
      }
    ],
    "recommended_services": [
      {
        "service_id": 1,
        "service_title": "Web Development",
        "plan_id": 1,
        "priority": "high"
      }
    ],
    "analyzer_version": "1.0.0"
  }
}
```

### 4.8 `POST /api/v1/leads/{id}/proposals` (`201 Created`)
Optional overrides: `title`, `currency` (`3` chars), `discount_amount`, `tax_amount`, and `items[]` (`service_id`, optional `plan_id`, `item_title`, `unit_price`, optional `quantity`). Always creates a `draft` proposal (`approved_at: null`).

### 4.9 `POST /api/v1/leads/{id}/opt-out`
Stores SHA-256 hashes of email/domain/phone in `lead_opt_outs`, scrubs PII (`primary_phone`, `primary_email`, `address`), deletes child contacts, and sets `is_opted_out = true` and `status = disqualified`.

### 4.10 `GET /api/v1/ping` (Public Connectivity Check)
Used by the Kotlin Android App (`SetupActivity` → `Test Website API Connection`) and external clients to verify live server reachability before authenticating.

**Response `200 OK`:**
```json
{
  "status": "success",
  "app": "AmanProjects",
  "api_version": "v1",
  "timestamp": "2026-12-25T22:30:00+05:30"
}
```

---

## 5. Safe Sync, Idempotency & Retry Rules

When integrating bulk lead sync from the Chrome Extension (`web_extention/js/apiClient.js`), Android App, or partner scripts:

1. **Chunk Size:** Split batches into **50 leads per request** (server hard limit is `250`).
2. **Idempotency Header:** Send a fresh UUID v4 `X-Idempotency-Key` per unique chunk attempt.
3. **Server Replay Behavior:**
   - `completed` + matching `payload_hash` → Returns cached `200 OK` JSON response.
   - `completed` + different `payload_hash` → Returns `409 Conflict` (`IDEMPOTENCY_CONFLICT`).
   - `processing` → Returns `409 Conflict` (`SYNC_IN_PROGRESS`).
   - `failed` → Reuses the existing `sync_batches` record safely on retry (no `1062` duplicate key crash).
4. **Client Retry Policy:** Only auto-retry transient gateway/network failures (`502`, `503`, `504`, timeout). **Never blindly auto-retry HTTP `500`** with the same key — surface the real error to the operator.
5. **Deduplication:** Deduplicate leads by `google_place_id` and `contacts[]` by `(type, normalized_value)` before sending. Archived/soft-deleted leads with matching `google_place_id` are returned as `skipped_archived`.
6. **Field Truncation Limits:** `business_name` (`255`), `category` (`100`), `website` (`255`), `primary_phone` (`50`), `primary_email` (`150`), `address` (`500`), `google_place_id` (`255`), `google_cid` (`100`), `provenance_url` (`500`).

---

## 6. Android App Integration (Kotlin — Common Centralized URLs)

All website and API URLs in `android_app/` are centralized inside **one single file**:
`android_app/app/src/main/java/com/amanprojects/crm/AppConfig.kt`

```kotlin
// Single source of truth for live & local development
AppConfig.DEFAULT_BASE_URL       // https://amanprojects.com (from app/build.gradle.kts)
AppConfig.EMULATOR_BASE_URL      // http://10.0.2.2/AmanProjects
AppConfig.adminUrl(context)      // {baseUrl}/admin
AppConfig.apiUrl(context, AppConfig.API_PING)        // {baseUrl}/api/v1/ping
AppConfig.apiUrl(context, AppConfig.API_AUTH_TOKEN)  // {baseUrl}/api/v1/auth/token
AppConfig.apiUrl(context, AppConfig.API_LEADS_SYNC)  // {baseUrl}/api/v1/leads/sync

// Live connectivity test (call from background thread)
val (ok, message) = AppConfig.pingServer("https://amanprojects.com")
```

### Android Native JS Bridge (`window.AndroidCRM`)
Inside the Kotlin WebView, the Admin Panel automatically detects `window.AndroidCRM` to trigger native Android notifications for due call reminders:
- `showToast(message)`
- `showNotification(title, body, targetUrl)`
- `shareText(title, text)`
- `openExternal(url)`
- `openServerSetup()`
- `getAppVersion()`

---

## 7. Admin Session Endpoints (Call Reminders & Self-Hosted Web Push)

Authenticated via Admin Panel session cookie + CSRF token (`routes/admin.php`):

| Method | Endpoint | Purpose |
|---|---|---|
| `GET` | `/admin/call-schedules/due-reminders` | Poll overdue & due-soon calls (powers live toast + Android bridge) |
| `POST` | `/admin/call-schedules/{id}/send-email` | Send immediate email reminder via Laravel Mail / SMTP |
| `GET` | `/admin/notifications/push/vapid-key` | Return auto-generated public VAPID key (zero third-party API) |
| `POST` | `/admin/notifications/push/subscribe` | Save browser PushSubscription into `push_subscriptions` |
| `DELETE` | `/admin/notifications/push/unsubscribe` | Remove browser push subscription |
| `POST` | `/admin/notifications/push/test` | Send test Web Push notification to current user |
| `POST` | `/admin/leads/bulk-assign` | Bulk assign selected leads to a staff member (`leads.assign`) |
| `DELETE` | `/admin/leads/bulk-delete` | Bulk archive or permanently delete leads (`leads.delete`) |
| `GET` | `/admin/leads/{id}/audit/pdf?download=1` | Stream or download generated A4 Digital Audit PDF |
| `POST` | `/admin/leads/{id}/audit/pdf/save` | Archive timestamped Audit PDF copy in private storage |
