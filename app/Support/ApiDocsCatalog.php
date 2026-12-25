<?php

namespace App\Support;

/**
 * Provides structured specifications and copy-paste integration code
 * across PHP, JavaScript (Fetch), Axios, Python (Requests), and cURL
 * for every endpoint registered in routes/api.php (/api/v1/*).
 */
class ApiDocsCatalog
{
    public const BASE_PLACEHOLDER = '[[BASE_URL]]';
    public const TOKEN_PLACEHOLDER = '[[BEARER_TOKEN]]';

    /**
     * Full drop-in SDK client classes ready to copy & paste into external projects.
     */
    public static function sdkClients(): array
    {
        return [
            'php' => [
                'label'    => 'PHP (cURL Client)',
                'filename' => 'AmanProjectsClient.php',
                'icon'     => 'fa-brands fa-php',
                'lang'     => 'php',
                'code'     => <<<'PHP'
<?php
/**
 * AmanProjects API v1 — Drop-in PHP cURL Client
 * Requirements: PHP 8.1+ with ext-curl and ext-json
 */
class AmanProjectsClient
{
    private string $baseUrl;
    private ?string $token;
    private string $clientName;
    private string $clientVersion;

    public function __construct(
        string $baseUrl = '[[BASE_URL]]',
        ?string $token = '[[BEARER_TOKEN]]',
        string $clientName = 'PartnerIntegration',
        string $clientVersion = '1.0.0'
    ) {
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->token = $token;
        $this->clientName = $clientName;
        $this->clientVersion = $clientVersion;
    }

    /**
     * Authenticate with email/password and store issued Sanctum Bearer token.
     */
    public function authenticate(string $email, string $password, string $deviceName = 'PHP_Backend_Client'): array
    {
        $res = $this->request('POST', '/auth/token', [
            'email'       => $email,
            'password'    => $password,
            'device_name' => $deviceName,
        ], [], null, false);

        if (!empty($res['data']['token'])) {
            $this->token = $res['data']['token'];
        }

        return $res;
    }

    public function me(): array
    {
        return $this->request('GET', '/auth/me');
    }

    public function getServices(): array
    {
        return $this->request('GET', '/services');
    }

    /**
     * Idempotently sync up to 250 leads per batch with automatic UUIDv4 key.
     */
    public function syncLeads(array $leads, array $batchMetadata = [], ?string $idempotencyKey = null): array
    {
        $idempotencyKey ??= $this->uuidV4();

        return $this->request('POST', '/leads/sync', [
            'batch_metadata' => array_merge([
                'client_name'    => $this->clientName,
                'client_version' => $this->clientVersion,
                'captured_at'    => gmdate('c'),
            ], $batchMetadata),
            'leads' => $leads,
        ], [], $idempotencyKey);
    }

    public function listLeads(array $filters = []): array
    {
        return $this->request('GET', '/leads', null, $filters);
    }

    public function getLead(int $leadId): array
    {
        return $this->request('GET', "/leads/{$leadId}");
    }

    public function validateContacts(array $items): array
    {
        return $this->request('POST', '/leads/validate-contact', ['items' => $items]);
    }

    public function analyzeLead(int $leadId): array
    {
        return $this->request('POST', "/leads/{$leadId}/analyze");
    }

    public function createProposal(int $leadId, array $overrides = []): array
    {
        return $this->request('POST', "/leads/{$leadId}/proposals", $overrides);
    }

    public function optOutLead(int $leadId, string $reason = 'Business requested removal'): array
    {
        return $this->request('POST', "/leads/{$leadId}/opt-out", ['reason' => $reason]);
    }

    public function request(
        string $method,
        string $path,
        ?array $body = null,
        array $query = [],
        ?string $idempotencyKey = null,
        bool $withAuth = true
    ): array {
        $url = $this->baseUrl . $path;
        if (!empty($query)) {
            $url .= '?' . http_build_query($query);
        }

        $headers = [
            'Accept: application/json',
            'Content-Type: application/json',
            'X-Client-Name: ' . $this->clientName,
            'X-Client-Version: ' . $this->clientVersion,
        ];
        if ($withAuth && !empty($this->token)) {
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
        $err = curl_error($ch);
        curl_close($ch);

        if ($raw === false) {
            throw new RuntimeException("cURL Transport Error: {$err}");
        }

        $decoded = json_decode($raw, true) ?? ['raw' => $raw];
        if ($status >= 400) {
            $msg = $decoded['message'] ?? $decoded['detail'] ?? "HTTP {$status}";
            throw new RuntimeException("AmanProjects API Error ({$status}): {$msg}", $status);
        }

        return $decoded;
    }

    private function uuidV4(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }
}

// Usage Example:
$client = new AmanProjectsClient('[[BASE_URL]]', '[[BEARER_TOKEN]]');
$profile = $client->me();
$synced = $client->syncLeads([
    [
        'business_name' => 'Apex Digital Solutions',
        'category'      => 'Software Company',
        'website'       => 'https://apexdigital.example',
        'primary_phone' => '+919876543210',
        'primary_email' => 'hello@apexdigital.example',
    ],
]);
print_r($synced);
PHP,
            ],

            'js' => [
                'label'    => 'JavaScript (Fetch API)',
                'filename' => 'amanprojects-client.js',
                'icon'     => 'fa-brands fa-js',
                'lang'     => 'javascript',
                'code'     => <<<'JS'
/**
 * AmanProjects API v1 — Zero-Dependency Fetch Client (Browser & Node 18+)
 */
export class AmanProjectsClient {
  constructor({ baseUrl = '[[BASE_URL]]', token = '[[BEARER_TOKEN]]', clientName = 'WebApp', clientVersion = '1.0.0' } = {}) {
    this.baseUrl = baseUrl.replace(/\/+$/, '');
    this.token = token;
    this.clientName = clientName;
    this.clientVersion = clientVersion;
  }

  async request(method, path, { body = null, query = null, idempotencyKey = null, auth = true } = {}) {
    const url = new URL(`${this.baseUrl}${path}`);
    if (query) {
      Object.entries(query).forEach(([k, v]) => {
        if (v !== undefined && v !== null && v !== '') url.searchParams.set(k, String(v));
      });
    }

    const headers = {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      'X-Client-Name': this.clientName,
      'X-Client-Version': this.clientVersion,
    };
    if (auth && this.token) headers.Authorization = `Bearer ${this.token}`;
    if (idempotencyKey) headers['X-Idempotency-Key'] = idempotencyKey;

    const response = await fetch(url.toString(), {
      method,
      headers,
      body: body !== null ? JSON.stringify(body) : undefined,
    });

    const data = await response.json().catch(() => ({}));
    if (!response.ok) {
      const error = new Error(data.message || data.detail || `API Error ${response.status}`);
      error.status = response.status;
      error.payload = data;
      throw error;
    }
    return data;
  }

  async authenticate(email, password, deviceName = 'JS_Client') {
    const res = await this.request('POST', '/auth/token', {
      auth: false,
      body: { email, password, device_name: deviceName },
    });
    if (res?.data?.token) this.token = res.data.token;
    return res;
  }

  me() { return this.request('GET', '/auth/me'); }
  getServices() { return this.request('GET', '/services'); }

  syncLeads(leads, batchMetadata = {}, idempotencyKey = crypto.randomUUID()) {
    return this.request('POST', '/leads/sync', {
      idempotencyKey,
      body: {
        batch_metadata: { client_name: this.clientName, client_version: this.clientVersion, ...batchMetadata },
        leads,
      },
    });
  }

  listLeads(filters = {}) { return this.request('GET', '/leads', { query: filters }); }
  getLead(id) { return this.request('GET', `/leads/${id}`); }
  validateContacts(items) { return this.request('POST', '/leads/validate-contact', { body: { items } }); }
  analyzeLead(id) { return this.request('POST', `/leads/${id}/analyze`); }
  createProposal(id, overrides = {}) { return this.request('POST', `/leads/${id}/proposals`, { body: overrides }); }
  optOutLead(id, reason) { return this.request('POST', `/leads/${id}/opt-out`, { body: { reason } }); }
}

// Usage Example:
const api = new AmanProjectsClient({
  baseUrl: '[[BASE_URL]]',
  token: '[[BEARER_TOKEN]]',
});

const me = await api.me();
console.log('Connected as:', me.data.email);
JS,
            ],

            'axios' => [
                'label'    => 'Axios (Node / React / Vue)',
                'filename' => 'amanprojects-axios.js',
                'icon'     => 'fa-solid fa-bolt',
                'lang'     => 'javascript',
                'code'     => <<<'AXIOS'
/**
 * AmanProjects API v1 — Configured Axios Client
 * Install: npm install axios
 */
import axios from 'axios';

export function createAmanProjectsApi({
  baseURL = '[[BASE_URL]]',
  token = '[[BEARER_TOKEN]]',
  clientName = 'AxiosClient',
  clientVersion = '1.0.0',
} = {}) {
  const http = axios.create({
    baseURL: baseURL.replace(/\/+$/, ''),
    timeout: 20000,
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      'X-Client-Name': clientName,
      'X-Client-Version': clientVersion,
    },
  });

  // Automatically attach Bearer token & X-Idempotency-Key on /leads/sync
  http.interceptors.request.use((config) => {
    if (token && !config.skipAuth) {
      config.headers.Authorization = `Bearer ${token}`;
    }
    if (config.url?.includes('/leads/sync') && !config.headers['X-Idempotency-Key']) {
      config.headers['X-Idempotency-Key'] = globalThis.crypto.randomUUID();
    }
    return config;
  });

  // Unwrap API errors cleanly
  http.interceptors.response.use(
    (res) => res.data,
    (err) => {
      const payload = err.response?.data || {};
      const message = payload.message || payload.detail || err.message;
      return Promise.reject(Object.assign(new Error(message), {
        status: err.response?.status,
        payload,
      }));
    }
  );

  return {
    setToken: (newToken) => { token = newToken; },
    login: (email, password, device_name = 'Axios_App') =>
      http.post('/auth/token', { email, password, device_name }, { skipAuth: true }),
    me: () => http.get('/auth/me'),
    revoke: () => http.post('/auth/revoke'),
    getServices: () => http.get('/services'),
    syncLeads: (leads, batch_metadata = {}, idempotencyKey = null) =>
      http.post('/leads/sync', { batch_metadata, leads }, idempotencyKey ? { headers: { 'X-Idempotency-Key': idempotencyKey } } : {}),
    listLeads: (params = {}) => http.get('/leads', { params }),
    getLead: (id) => http.get(`/leads/${id}`),
    validateContacts: (items) => http.post('/leads/validate-contact', { items }),
    analyzeLead: (id) => http.post(`/leads/${id}/analyze`),
    createProposal: (id, data = {}) => http.post(`/leads/${id}/proposals`, data),
    optOutLead: (id, reason) => http.post(`/leads/${id}/opt-out`, { reason }),
  };
}

// Usage Example:
const crm = createAmanProjectsApi();
const catalog = await crm.getServices();
console.log('Services:', catalog.data.services.length);
AXIOS,
            ],

            'python' => [
                'label'    => 'Python (Requests)',
                'filename' => 'amanprojects_client.py',
                'icon'     => 'fa-brands fa-python',
                'lang'     => 'python',
                'code'     => <<<'PY'
"""
AmanProjects API v1 — Python Client
Install: pip install requests
"""
import uuid
from typing import Any, Dict, List, Optional
import requests


class AmanProjectsClient:
    def __init__(
        self,
        base_url: str = "[[BASE_URL]]",
        token: Optional[str] = "[[BEARER_TOKEN]]",
        client_name: str = "PythonWorker",
        client_version: str = "1.0.0",
        timeout: int = 20,
    ) -> None:
        self.base_url = base_url.rstrip("/")
        self.timeout = timeout
        self.session = requests.Session()
        self.session.headers.update({
            "Accept": "application/json",
            "Content-Type": "application/json",
            "X-Client-Name": client_name,
            "X-Client-Version": client_version,
        })
        if token:
            self.set_token(token)

    def set_token(self, token: str) -> None:
        self.session.headers["Authorization"] = f"Bearer {token}"

    def _request(self, method: str, path: str, **kwargs: Any) -> Dict[str, Any]:
        url = f"{self.base_url}{path}"
        resp = self.session.request(method, url, timeout=self.timeout, **kwargs)
        try:
            data = resp.json()
        except ValueError:
            data = {"raw": resp.text}
        if resp.status_code >= 400:
            msg = data.get("message") or data.get("detail") or f"HTTP {resp.status_code}"
            raise RuntimeError(f"AmanProjects API Error ({resp.status_code}): {msg}")
        return data

    def authenticate(self, email: str, password: str, device_name: str = "Python_Client") -> Dict[str, Any]:
        res = self._request("POST", "/auth/token", json={
            "email": email,
            "password": password,
            "device_name": device_name,
        })
        token = res.get("data", {}).get("token")
        if token:
            self.set_token(token)
        return res

    def me(self) -> Dict[str, Any]:
        return self._request("GET", "/auth/me")

    def get_services(self) -> Dict[str, Any]:
        return self._request("GET", "/services")

    def sync_leads(
        self,
        leads: List[Dict[str, Any]],
        batch_metadata: Optional[Dict[str, Any]] = None,
        idempotency_key: Optional[str] = None,
    ) -> Dict[str, Any]:
        key = idempotency_key or str(uuid.uuid4())
        return self._request(
            "POST",
            "/leads/sync",
            headers={"X-Idempotency-Key": key},
            json={"batch_metadata": batch_metadata or {}, "leads": leads},
        )

    def list_leads(self, **params: Any) -> Dict[str, Any]:
        return self._request("GET", "/leads", params=params)

    def get_lead(self, lead_id: int) -> Dict[str, Any]:
        return self._request("GET", f"/leads/{lead_id}")

    def validate_contacts(self, items: List[Dict[str, str]]) -> Dict[str, Any]:
        return self._request("POST", "/leads/validate-contact", json={"items": items})

    def analyze_lead(self, lead_id: int) -> Dict[str, Any]:
        return self._request("POST", f"/leads/{lead_id}/analyze")

    def create_proposal(self, lead_id: int, overrides: Optional[Dict[str, Any]] = None) -> Dict[str, Any]:
        return self._request("POST", f"/leads/{lead_id}/proposals", json=overrides or {})

    def opt_out_lead(self, lead_id: int, reason: str = "Opt-out requested") -> Dict[str, Any]:
        return self._request("POST", f"/leads/{lead_id}/opt-out", json={"reason": reason})


if __name__ == "__main__":
    client = AmanProjectsClient()
    print(client.me())
PY,
            ],
        ];
    }

    /**
     * All 12 API v1 endpoints mapped directly to routes/api.php.
     */
    public static function endpoints(): array
    {
        $items = [
            [
                'id'          => 'health-ping',
                'group'       => 'Authentication & Session',
                'method'      => 'GET',
                'path'        => '/ping',
                'auth'        => 'Public',
                'rate_limit'  => 'Standard',
                'summary'     => 'Public health & connectivity check used by the Kotlin Android App and Chrome Extension before login.',
                'headers'     => ['Accept' => 'application/json'],
                'query'       => [],
                'rules'       => [],
                'payload'     => null,
                'response_code' => 200,
                'response'      => [
                    'status'      => 'success',
                    'app'         => 'AmanProjects',
                    'api_version' => 'v1',
                    'timestamp'   => '2026-12-25T22:30:00+05:30',
                ],
            ],
            [
                'id'          => 'auth-token',
                'group'       => 'Authentication & Session',
                'method'      => 'POST',
                'path'        => '/auth/token',
                'auth'        => 'Public',
                'rate_limit'  => '5 req / min',
                'summary'     => 'Exchange email & password for a scoped Sanctum Bearer token (leads:sync, leads:validate, leads:read).',
                'headers'     => ['Accept' => 'application/json', 'Content-Type' => 'application/json'],
                'query'       => [],
                'rules'       => [
                    ['email', 'string', 'Required', 'Registered account email'],
                    ['password', 'string', 'Required', 'Account password'],
                    ['device_name', 'string', 'Optional', 'Max 100 chars (default: LeadHarvest_Extension)'],
                ],
                'payload'     => [
                    'email'       => 'admin@amanprojects.com',
                    'password'    => 'YourSecurePassword',
                    'device_name' => 'Partner_App_Prod',
                ],
                'response_code' => 200,
                'response'      => [
                    'status' => 'success',
                    'data'   => [
                        'token'      => '3|Kj8s9d7f6a5s4d3f2g1h...',
                        'token_type' => 'Bearer',
                        'expires_at' => '2027-12-15T10:00:00+05:30',
                        'user'       => [
                            'id'    => 1,
                            'name'  => 'Aman Admin',
                            'email' => 'admin@amanprojects.com',
                            'roles' => ['super-admin'],
                        ],
                    ],
                ],
                'needs_auth'  => false,
            ],
            [
                'id'          => 'auth-me',
                'group'       => 'Authentication & Session',
                'method'      => 'GET',
                'path'        => '/auth/me',
                'auth'        => 'Bearer Token',
                'rate_limit'  => 'Standard',
                'summary'     => 'Verify the active Sanctum token and return the authenticated operator profile, roles, and permissions.',
                'headers'     => ['Accept' => 'application/json', 'Authorization' => 'Bearer ' . self::TOKEN_PLACEHOLDER],
                'query'       => [],
                'rules'       => [],
                'payload'     => null,
                'response_code' => 200,
                'response'      => [
                    'status' => 'success',
                    'data'   => [
                        'user_id'     => 1,
                        'name'        => 'Aman Admin',
                        'email'       => 'admin@amanprojects.com',
                        'roles'       => ['super-admin'],
                        'permissions' => ['all'],
                    ],
                ],
                'needs_auth'  => true,
            ],
            [
                'id'          => 'auth-revoke',
                'group'       => 'Authentication & Session',
                'method'      => 'POST',
                'path'        => '/auth/revoke',
                'auth'        => 'Bearer Token',
                'rate_limit'  => 'Standard',
                'summary'     => 'Immediately revoke the current Sanctum Bearer token.',
                'headers'     => ['Accept' => 'application/json', 'Authorization' => 'Bearer ' . self::TOKEN_PLACEHOLDER],
                'query'       => [],
                'rules'       => [],
                'payload'     => null,
                'response_code' => 200,
                'response'      => [
                    'status'  => 'success',
                    'message' => 'Token successfully revoked.',
                ],
                'needs_auth'  => true,
            ],
            [
                'id'          => 'services-index',
                'group'       => 'Service Catalog Reference',
                'method'      => 'GET',
                'path'        => '/services',
                'auth'        => 'Bearer Token',
                'rate_limit'  => 'Standard',
                'summary'     => 'Retrieve active services, pricing tiers, and subscription plans from the database for proposal mapping.',
                'headers'     => ['Accept' => 'application/json', 'Authorization' => 'Bearer ' . self::TOKEN_PLACEHOLDER],
                'query'       => [],
                'rules'       => [],
                'payload'     => null,
                'response_code' => 200,
                'response'      => [
                    'status' => 'success',
                    'data'   => [
                        'services' => [
                            ['id' => 1, 'title' => 'Web Development', 'slug' => 'website-developer-in-saharsa', 'is_active' => true, 'sort_order' => 1],
                        ],
                        'plans' => [
                            ['id' => 1, 'name' => 'Business Starter', 'price' => '14999', 'period' => 'one-time', 'featured' => true],
                        ],
                    ],
                ],
                'needs_auth'  => true,
            ],
            [
                'id'          => 'leads-sync',
                'group'       => 'Leads & Opportunity Workflow',
                'method'      => 'POST',
                'path'        => '/leads/sync',
                'auth'        => 'Bearer Token',
                'rate_limit'  => '60 req / min',
                'summary'     => 'Idempotently synchronize 1 to 250 business leads with deduplication (google_place_id or domain+phone) and opt-out filtering.',
                'headers'     => [
                    'Accept'            => 'application/json',
                    'Content-Type'      => 'application/json',
                    'Authorization'     => 'Bearer ' . self::TOKEN_PLACEHOLDER,
                    'X-Idempotency-Key' => '550e8400-e29b-41d4-a716-446655440000',
                ],
                'query'       => [],
                'rules'       => [
                    ['X-Idempotency-Key', 'header / UUID', 'Recommended', 'Replays cached response if key + sha256 payload match'],
                    ['leads', 'array', 'Required', '1 to 250 lead objects per request'],
                    ['leads.*.business_name', 'string', 'Required', 'Max 255 characters'],
                    ['leads.*.latitude / longitude', 'numeric', 'Optional', 'lat -90..90, lng -180..180'],
                    ['leads.*.contacts.*.type', 'enum', 'Required w/ contacts', 'email | phone | mobile | whatsapp'],
                    ['leads.*.social_profiles.*.platform', 'enum', 'Required w/ profiles', 'instagram | facebook | linkedin | twitter | youtube | yelp | other'],
                ],
                'payload'     => [
                    'batch_metadata' => [
                        'client_name'    => 'PartnerCRM',
                        'client_version' => '1.0.0',
                        'keyword'        => 'software company in patna',
                    ],
                    'leads' => [
                        [
                            'business_name'   => 'Apex Digital Solutions',
                            'category'        => 'Software Company',
                            'website'         => 'https://apexdigital.in',
                            'primary_phone'   => '+919876543210',
                            'primary_email'   => 'contact@apexdigital.in',
                            'google_place_id' => 'ChIJN1t_tDeuEmsRUsoyG83frY4',
                            'rating'          => 4.6,
                            'review_count'    => 84,
                            'contacts'        => [
                                ['type' => 'email', 'value' => 'contact@apexdigital.in', 'is_primary' => true],
                                ['type' => 'phone', 'value' => '+919876543210', 'is_primary' => true],
                            ],
                        ],
                    ],
                ],
                'response_code' => 200,
                'response'      => [
                    'status' => 'success',
                    'data'   => [
                        'sync_batch_id'   => 42,
                        'idempotency_key' => '550e8400-e29b-41d4-a716-446655440000',
                        'summary'         => ['total' => 1, 'inserted' => 1, 'updated' => 0, 'skipped' => 0, 'failed' => 0],
                        'results'         => [
                            ['lead_id' => 105, 'business_name' => 'Apex Digital Solutions', 'action' => 'inserted', 'status' => 'new'],
                        ],
                    ],
                ],
                'needs_auth'  => true,
            ],
            [
                'id'          => 'leads-index',
                'group'       => 'Leads & Opportunity Workflow',
                'method'      => 'GET',
                'path'        => '/leads',
                'auth'        => 'Bearer Token',
                'rate_limit'  => 'Standard',
                'summary'     => 'List active (non-opted-out) leads with latest analysis, proposals, contacts, filters, and pagination.',
                'headers'     => ['Accept' => 'application/json', 'Authorization' => 'Bearer ' . self::TOKEN_PLACEHOLDER],
                'query'       => ['status' => 'new', 'per_page' => 15, 'page' => 1],
                'rules'       => [
                    ['status', 'query string', 'Optional', 'e.g. new, analyzed, contacted, qualified, disqualified'],
                    ['category', 'query string', 'Optional', 'Partial category match'],
                    ['search', 'query string', 'Optional', 'Searches business_name, primary_phone, primary_email, website'],
                    ['per_page', 'integer', 'Optional', 'Clamped between 5 and 100 (default: 15)'],
                ],
                'payload'     => null,
                'response_code' => 200,
                'response'      => [
                    'status' => 'success',
                    'data'   => [
                        'current_page' => 1,
                        'per_page'     => 15,
                        'total'        => 1,
                        'data'         => [
                            ['id' => 105, 'business_name' => 'Apex Digital Solutions', 'status' => 'new', 'primary_phone' => '+919876543210'],
                        ],
                    ],
                ],
                'needs_auth'  => true,
            ],
            [
                'id'          => 'leads-show',
                'group'       => 'Leads & Opportunity Workflow',
                'method'      => 'GET',
                'path'        => '/leads/105',
                'display_path'=> '/leads/{id}',
                'auth'        => 'Bearer Token',
                'rate_limit'  => 'Standard',
                'summary'     => 'Retrieve full lead dossier including contacts, socialProfiles, opportunityAnalyses, proposals.items, and integrationLogs.',
                'headers'     => ['Accept' => 'application/json', 'Authorization' => 'Bearer ' . self::TOKEN_PLACEHOLDER],
                'query'       => [],
                'rules'       => [
                    ['id', 'path integer', 'Required', 'Lead numeric ID'],
                ],
                'payload'     => null,
                'response_code' => 200,
                'response'      => [
                    'status' => 'success',
                    'data'   => [
                        'id'                   => 105,
                        'business_name'        => 'Apex Digital Solutions',
                        'status'               => 'analyzed',
                        'contacts'             => [],
                        'social_profiles'      => [],
                        'opportunity_analyses' => [],
                        'proposals'            => [],
                    ],
                ],
                'needs_auth'  => true,
            ],
            [
                'id'          => 'leads-validate',
                'group'       => 'Leads & Opportunity Workflow',
                'method'      => 'POST',
                'path'        => '/leads/validate-contact',
                'auth'        => 'Bearer Token',
                'rate_limit'  => '60 req / min',
                'summary'     => 'Validate up to 50 emails (syntax, disposable domain check, DNS/MX) and phone numbers (E.164 normalization, country & line type).',
                'headers'     => [
                    'Accept'        => 'application/json',
                    'Content-Type'  => 'application/json',
                    'Authorization' => 'Bearer ' . self::TOKEN_PLACEHOLDER,
                ],
                'query'       => [],
                'rules'       => [
                    ['items', 'array', 'Required', '1 to 50 items'],
                    ['items.*.type', 'enum', 'Required', 'email | phone | mobile | whatsapp'],
                    ['items.*.value', 'string', 'Required', 'Max 255 characters'],
                ],
                'payload'     => [
                    'items' => [
                        ['type' => 'email', 'value' => 'info@amanprojects.com'],
                        ['type' => 'phone', 'value' => '9876543210'],
                    ],
                ],
                'response_code' => 200,
                'response'      => [
                    'status' => 'success',
                    'data'   => [
                        'results' => [
                            ['type' => 'email', 'value' => 'info@amanprojects.com', 'is_syntax_valid' => true, 'is_disposable' => false, 'has_mx_records' => true, 'overall_valid' => true],
                            ['type' => 'phone', 'value' => '9876543210', 'normalized' => '+919876543210', 'is_e164_valid' => true, 'country_code' => 'IN', 'line_type' => 'mobile', 'overall_valid' => true],
                        ],
                    ],
                ],
                'needs_auth'  => true,
            ],
            [
                'id'          => 'leads-analyze',
                'group'       => 'Leads & Opportunity Workflow',
                'method'      => 'POST',
                'path'        => '/leads/105/analyze',
                'display_path'=> '/leads/{id}/analyze',
                'auth'        => 'Bearer Token',
                'rate_limit'  => 'Standard',
                'summary'     => 'Run the OpportunityAnalysisEngine to score web, mobile app, SEO, and brand deficits and recommend matching AmanProjects services.',
                'headers'     => ['Accept' => 'application/json', 'Authorization' => 'Bearer ' . self::TOKEN_PLACEHOLDER],
                'query'       => [],
                'rules'       => [
                    ['id', 'path integer', 'Required', 'Lead numeric ID (transitions status new -> analyzed)'],
                ],
                'payload'     => null,
                'response_code' => 200,
                'response'      => [
                    'status' => 'success',
                    'data'   => [
                        'id'                   => 28,
                        'lead_id'              => 105,
                        'overall_score'        => 62,
                        'web_score'            => 100,
                        'mobile_score'         => 25,
                        'seo_score'            => 35,
                        'reputation_score'     => 60,
                        'identified_gaps'      => [
                            ['code' => 'NO_WEBSITE', 'category' => 'web', 'severity' => 'critical', 'title' => 'Missing Business Website'],
                        ],
                        'recommended_services' => [
                            ['service_id' => 1, 'service_title' => 'Web Development', 'plan_id' => 1, 'priority' => 'high'],
                        ],
                        'analyzer_version'     => '1.0.0',
                    ],
                ],
                'needs_auth'  => true,
            ],
            [
                'id'          => 'leads-proposals',
                'group'       => 'Leads & Opportunity Workflow',
                'method'      => 'POST',
                'path'        => '/leads/105/proposals',
                'display_path'=> '/leads/{id}/proposals',
                'auth'        => 'Bearer Token',
                'rate_limit'  => 'Standard',
                'summary'     => 'Generate a DB-priced draft proposal from opportunity analysis or custom service/plan items (requires Admin human approval).',
                'headers'     => [
                    'Accept'        => 'application/json',
                    'Content-Type'  => 'application/json',
                    'Authorization' => 'Bearer ' . self::TOKEN_PLACEHOLDER,
                ],
                'query'       => [],
                'rules'       => [
                    ['title', 'string', 'Optional', 'Max 255 chars'],
                    ['currency', 'string', 'Optional', '3-letter ISO code (default: INR)'],
                    ['discount_amount / tax_amount', 'numeric', 'Optional', '>= 0'],
                    ['items.*.service_id', 'integer', 'Required w/ items', 'Must exist in services table'],
                    ['items.*.plan_id', 'integer', 'Optional', 'Must exist in plans table'],
                    ['items.*.item_title', 'string', 'Required w/ items', 'Max 255 chars'],
                    ['items.*.unit_price', 'numeric', 'Required w/ items', '>= 0'],
                    ['items.*.quantity', 'integer', 'Optional', 'Min 1'],
                ],
                'payload'     => [
                    'title'           => 'Custom Web Platform Proposal',
                    'currency'        => 'INR',
                    'discount_amount' => 2000,
                    'tax_amount'      => 0,
                    'items'           => [
                        [
                            'service_id' => 1,
                            'plan_id'    => 1,
                            'item_title' => 'Responsive Business Website',
                            'unit_price' => 25000,
                            'quantity'   => 1,
                        ],
                    ],
                ],
                'response_code' => 201,
                'response'      => [
                    'status' => 'success',
                    'data'   => [
                        'id'              => 14,
                        'lead_id'         => 105,
                        'title'           => 'Custom Web Platform Proposal',
                        'status'          => 'draft',
                        'subtotal'        => 25000,
                        'discount_amount' => 2000,
                        'tax_amount'      => 0,
                        'total_amount'    => 23000,
                        'currency'        => 'INR',
                        'approved_at'     => null,
                    ],
                ],
                'needs_auth'  => true,
            ],
            [
                'id'          => 'leads-opt-out',
                'group'       => 'Leads & Opportunity Workflow',
                'method'      => 'POST',
                'path'        => '/leads/105/opt-out',
                'display_path'=> '/leads/{id}/opt-out',
                'auth'        => 'Bearer Token',
                'rate_limit'  => 'Standard',
                'summary'     => 'Register privacy opt-out hashes (email/domain/phone SHA-256), scrub PII on the lead, and mark status disqualified.',
                'headers'     => [
                    'Accept'        => 'application/json',
                    'Content-Type'  => 'application/json',
                    'Authorization' => 'Bearer ' . self::TOKEN_PLACEHOLDER,
                ],
                'query'       => [],
                'rules'       => [
                    ['reason', 'string', 'Optional', 'Reason logged in lead_opt_outs'],
                ],
                'payload'     => [
                    'reason' => 'Business owner requested exclusion from outreach.',
                ],
                'response_code' => 200,
                'response'      => [
                    'status'  => 'success',
                    'message' => 'Lead successfully opted out and personally identifiable records scrubbed.',
                    'data'    => ['lead_id' => 105, 'is_opted_out' => true],
                ],
                'needs_auth'  => true,
            ],
        ];

        foreach ($items as &$ep) {
            $ep['snippets'] = self::buildSnippets($ep);
        }

        return $items;
    }

    /**
     * Parameterized code snippet generator for PHP, JS Fetch, Axios, Python, and cURL.
     */
    protected static function buildSnippets(array $ep): array
    {
        $method = $ep['method'];
        $path = $ep['path'];
        $headers = $ep['headers'];
        $query = $ep['query'];
        $payload = $ep['payload'];

        $urlWithQuery = self::BASE_PLACEHOLDER . $path;
        if (!empty($query)) {
            $urlWithQuery .= '?' . http_build_query($query);
        }

        $jsonPretty = $payload !== null
            ? json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
            : null;

        return [
            'php'    => self::renderPhpSnippet($method, $urlWithQuery, $headers, $payload),
            'js'     => self::renderJsSnippet($method, $urlWithQuery, $headers, $jsonPretty),
            'axios'  => self::renderAxiosSnippet($method, $path, $headers, $query, $jsonPretty),
            'python' => self::renderPythonSnippet($method, $path, $headers, $query, $payload),
            'curl'   => self::renderCurlSnippet($method, $urlWithQuery, $headers, $jsonPretty),
        ];
    }

    protected static function renderPhpSnippet(string $method, string $url, array $headers, ?array $payload): string
    {
        $headerLines = [];
        foreach ($headers as $k => $v) {
            $headerLines[] = "        '{$k}: {$v}',";
        }
        $headersBlock = implode("\n", $headerLines);
        $payloadLine = $payload !== null
            ? "\$payload = " . self::phpArrayLiteral($payload, 0) . ";\n\n"
            : '';
        $postFieldsOpt = $payload !== null
            ? "\n    CURLOPT_POSTFIELDS     => json_encode(\$payload, JSON_UNESCAPED_SLASHES),"
            : '';

        return <<<PHP
<?php
{$payloadLine}\$ch = curl_init('{$url}');
curl_setopt_array(\$ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CUSTOMREQUEST  => '{$method}',
    CURLOPT_HTTPHEADER     => [
{$headersBlock}
    ],{$postFieldsOpt}
    CURLOPT_TIMEOUT        => 20,
]);

\$response = curl_exec(\$ch);
\$httpCode = curl_getinfo(\$ch, CURLINFO_HTTP_CODE);
curl_close(\$ch);

\$data = json_decode(\$response, true);
print_r(['status' => \$httpCode, 'body' => \$data]);
PHP;
    }

    protected static function renderJsSnippet(string $method, string $url, array $headers, ?string $jsonPretty): string
    {
        $headersJson = self::indentMultiline(json_encode($headers, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), 4);
        $bodyLine = $jsonPretty !== null
            ? "\n  body: JSON.stringify(" . self::indentMultiline($jsonPretty, 2) . "),"
            : '';

        return <<<JS
const response = await fetch('{$url}', {
  method: '{$method}',
  headers: {$headersJson},{$bodyLine}
});

const result = await response.json();
if (!response.ok) {
  throw new Error(result.message || `HTTP \${response.status}`);
}
console.log(result);
JS;
    }

    protected static function renderAxiosSnippet(string $method, string $path, array $headers, array $query, ?string $jsonPretty): string
    {
        $url = self::BASE_PLACEHOLDER . $path;
        $headersJson = self::indentMultiline(json_encode($headers, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), 6);
        $paramsLine = !empty($query)
            ? "\n    params: " . self::indentMultiline(json_encode($query, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), 4) . ","
            : '';
        $dataLine = $jsonPretty !== null
            ? "\n    data: " . self::indentMultiline($jsonPretty, 4) . ","
            : '';

        return <<<JS
import axios from 'axios';

try {
  const { data } = await axios({
    method: '{$method}',
    url: '{$url}',
    headers: {$headersJson},{$paramsLine}{$dataLine}
  });
  console.log(data);
} catch (error) {
  console.error(error.response?.status, error.response?.data || error.message);
}
JS;
    }

    protected static function renderPythonSnippet(string $method, string $path, array $headers, array $query, ?array $payload): string
    {
        $url = self::BASE_PLACEHOLDER . $path;
        $headersStr = self::pythonDictLiteral($headers, 0);
        $extraArgs = [];
        if (!empty($query)) {
            $extraArgs[] = '    params=' . self::indentMultiline(self::pythonDictLiteral($query, 0), 4) . ',';
        }
        if ($payload !== null) {
            $extraArgs[] = '    json=' . self::indentMultiline(self::pythonDictLiteral($payload, 0), 4) . ',';
        }
        $extraBlock = empty($extraArgs) ? '' : "\n" . implode("\n", $extraArgs);

        return <<<PY
import requests

url = "{$url}"
headers = {$headersStr}

response = requests.request(
    "{$method}",
    url,
    headers=headers,{$extraBlock}
    timeout=20,
)
response.raise_for_status()
print(response.json())
PY;
    }

    protected static function renderCurlSnippet(string $method, string $url, array $headers, ?string $jsonPretty): string
    {
        $lines = ["curl -X {$method} \"{$url}\" \\"];
        foreach ($headers as $k => $v) {
            $lines[] = "  -H \"{$k}: {$v}\" \\";
        }
        if ($jsonPretty !== null) {
            $lines[] = "  -d '{$jsonPretty}'";
        } else {
            $lastIdx = count($lines) - 1;
            $lines[$lastIdx] = rtrim($lines[$lastIdx], " \\");
        }

        return implode("\n", $lines);
    }

    protected static function indentMultiline(string $text, int $spaces): string
    {
        $pad = str_repeat(' ', $spaces);
        $lines = explode("\n", $text);
        foreach ($lines as $i => $line) {
            if ($i > 0) {
                $lines[$i] = $pad . $line;
            }
        }
        return implode("\n", $lines);
    }

    protected static function phpArrayLiteral(mixed $val, int $depth): string
    {
        if (!is_array($val)) {
            return var_export($val, true);
        }
        if ($val === []) {
            return '[]';
        }
        $isAssoc = !array_is_list($val);
        $pad = str_repeat('    ', $depth + 1);
        $endPad = str_repeat('    ', $depth);
        $rows = [];
        foreach ($val as $k => $v) {
            $encodedV = self::phpArrayLiteral($v, $depth + 1);
            $rows[] = $isAssoc
                ? "{$pad}" . var_export($k, true) . " => {$encodedV},"
                : "{$pad}{$encodedV},";
        }
        return "[\n" . implode("\n", $rows) . "\n{$endPad}]";
    }

    protected static function pythonDictLiteral(mixed $val, int $depth): string
    {
        if (is_bool($val)) {
            return $val ? 'True' : 'False';
        }
        if ($val === null) {
            return 'None';
        }
        if (!is_array($val)) {
            return is_string($val)
                ? '"' . str_replace(['\\', '"'], ['\\\\', '\\"'], $val) . '"'
                : (string) $val;
        }
        $pad = str_repeat('    ', $depth + 1);
        $endPad = str_repeat('    ', $depth);
        $rows = [];
        if (array_is_list($val)) {
            if ($val === []) {
                return '[]';
            }
            foreach ($val as $item) {
                $rows[] = $pad . self::pythonDictLiteral($item, $depth + 1) . ',';
            }
            return "[\n" . implode("\n", $rows) . "\n{$endPad}]";
        }
        if ($val === []) {
            return '{}';
        }
        foreach ($val as $k => $v) {
            $rows[] = $pad . '"' . $k . '": ' . self::pythonDictLiteral($v, $depth + 1) . ',';
        }
        return "{\n" . implode("\n", $rows) . "\n{$endPad}}";
    }
}
