@extends('layouts.app')

@php
    $siteName = $settings['site_name'] ?? 'AmanProjects';
    $baseUrl = rtrim($apiBaseUrl ?? url('/api/v1'), '/');
    $canonicalUrl = route('api.docs');
    $sdkClients = \App\Support\ApiDocsCatalog::sdkClients();
    $endpoints = \App\Support\ApiDocsCatalog::endpoints();
    $basePlaceholder = \App\Support\ApiDocsCatalog::BASE_PLACEHOLDER;
    $tokenPlaceholder = \App\Support\ApiDocsCatalog::TOKEN_PLACEHOLDER;

    $langOrder = [
        'php'    => ['label' => 'PHP (cURL)',  'icon' => 'fa-brands fa-php'],
        'js'     => ['label' => 'JS (Fetch)',  'icon' => 'fa-brands fa-js'],
        'axios'  => ['label' => 'Axios',       'icon' => 'fa-solid fa-bolt'],
        'python' => ['label' => 'Python',      'icon' => 'fa-brands fa-python'],
        'curl'   => ['label' => 'cURL',        'icon' => 'fa-solid fa-terminal'],
    ];

    $groups = [];
    foreach ($endpoints as $ep) {
        $groups[$ep['group']][] = $ep;
    }
@endphp

@section('title', 'REST API v1 Developer Integration Guide (PHP, JS, Axios, Python) — ' . $siteName)
@section('meta_description', 'Complete copy-and-paste REST API v1 integration guide for AmanProjects with Sanctum Bearer authentication, idempotent lead sync, opportunity scoring, and ready-to-run PHP, JavaScript Fetch, Axios, and Python SDK code.')
@section('canonical', $canonicalUrl)

@push('schema')
@php
    $apiSchema = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'TechArticle',
                'headline' => 'AmanProjects REST API v1 Developer Integration Guide',
                'description' => 'Developer reference and copy-paste integration code samples in PHP, JavaScript Fetch, Axios, and Python for AmanProjects API v1.',
                'url' => $canonicalUrl,
                'publisher' => ['@id' => rtrim(url('/'), '/') . '/#organization'],
            ],
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'API Docs v1', 'item' => $canonicalUrl],
                ],
            ],
        ],
    ];
@endphp
<script type="application/ld+json">{!! json_encode($apiSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush

@push('styles')
<style>
    .api-config-bar {
        background: #ffffff;
        border: 1px solid var(--tb-card-border);
        border-radius: 16px;
        padding: 20px 24px;
        box-shadow: var(--tb-shadow);
    }
    .api-sidebar-nav {
        position: sticky;
        top: 90px;
        background: #ffffff;
        border: 1px solid var(--tb-card-border);
        border-radius: 16px;
        padding: 18px;
        box-shadow: var(--tb-shadow);
        max-height: calc(100vh - 110px);
        overflow-y: auto;
    }
    .api-sidebar-link {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 7px 10px;
        border-radius: 8px;
        text-decoration: none;
        color: #334155;
        font-size: 0.82rem;
        font-weight: 500;
        transition: all 0.18s ease;
    }
    .api-sidebar-link:hover {
        background: #fff7f2;
        color: var(--tb-primary);
    }
    .method-pill {
        display: inline-block;
        min-width: 50px;
        text-align: center;
        padding: 3px 8px;
        border-radius: 6px;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.03em;
    }
    .method-GET { background: #e0f2fe; color: #0369a1; }
    .method-POST { background: #fff1e6; color: #c2410c; }
    .api-code-shell {
        background: #0b1623;
        border-radius: 12px;
        overflow: hidden;
        border: 1px solid #1e293b;
    }
    .api-code-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
        padding: 10px 14px;
        background: #132235;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    }
    .api-lang-btn {
        border: 1px solid transparent;
        background: transparent;
        color: #94a3b8;
        font-size: 0.78rem;
        font-weight: 600;
        padding: 5px 11px;
        border-radius: 7px;
        cursor: pointer;
        transition: all 0.18s ease;
    }
    .api-lang-btn:hover {
        color: #ffffff;
        background: rgba(255, 255, 255, 0.06);
    }
    .api-lang-btn.active {
        background: var(--tb-primary);
        color: #ffffff;
    }
    .api-copy-btn {
        border: 1px solid rgba(255, 255, 255, 0.18);
        background: rgba(255, 255, 255, 0.06);
        color: #e2e8f0;
        font-size: 0.75rem;
        font-weight: 600;
        padding: 5px 12px;
        border-radius: 7px;
        cursor: pointer;
        transition: all 0.18s ease;
    }
    .api-copy-btn:hover {
        border-color: var(--tb-primary);
        background: rgba(255, 102, 0, 0.18);
        color: #ffffff;
    }
    .api-copy-btn.copied {
        background: #16a34a;
        border-color: #16a34a;
        color: #ffffff;
    }
    .api-pre {
        margin: 0;
        padding: 16px 18px;
        color: #e2e8f0;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 0.82rem;
        line-height: 1.65;
        overflow-x: auto;
        max-height: 460px;
    }
    .api-endpoint-card {
        background: #ffffff;
        border: 1px solid var(--tb-card-border);
        border-radius: 18px;
        padding: 26px;
        box-shadow: var(--tb-shadow);
        scroll-margin-top: 90px;
    }
</style>
@endpush

@section('content')
<section class="tb-page-hero">
    <div class="container">
        <nav aria-label="Breadcrumb">
            <ol class="tb-breadcrumb">
                <li><a href="{{ route('home') }}">Home</a></li>
                <li aria-hidden="true">/</li>
                <li>Developer API v1</li>
            </ol>
        </nav>

        <div class="row align-items-center g-4">
            <div class="col-lg-8">
                <span class="tb-section-badge" style="background: rgba(255,102,0,0.18); color: #ff9f5a;">
                    <i class="fa-solid fa-code me-1"></i> REST API v1 &bull; Sanctum Bearer Auth
                </span>
                <h1 class="display-5 fw-bold text-white mt-2 mb-3">
                    Developer <span style="color: var(--tb-primary);">API Integration</span> Guide
                </h1>
                <p class="lead mb-0" style="color: #94a3b8; max-width: 720px;">
                    Ready-to-run copy &amp; paste SDK clients and per-endpoint integration snippets in PHP (cURL), JavaScript (Fetch), Axios, Python (Requests), and cURL for all 11 routes in <code class="text-warning">routes/api.php</code>.
                </p>
            </div>
            <div class="col-lg-4 text-lg-end">
                @auth
                    <a href="{{ route('admin.api-tokens.index') }}" class="tb-btn-primary">
                        <i class="fa-solid fa-key"></i> Manage API Tokens
                    </a>
                @else
                    <a href="{{ route('login') }}" class="tb-btn-outline-light">
                        <i class="fa-solid fa-key"></i> Admin Token Portal
                    </a>
                @endauth
            </div>
        </div>
    </div>
</section>

<section class="tb-section tb-bg-light">
    <div class="container">

        {{-- Live Environment Configurator & Quick Tester --}}
        <div class="api-config-bar mb-4">
            <div class="row g-3 align-items-end">
                <div class="col-lg-4">
                    <label for="liveBaseUrl" class="form-label small fw-bold text-dark mb-1">
                        <i class="fa-solid fa-server me-1" style="color: var(--tb-primary);"></i> API Base URL
                    </label>
                    <input type="url" id="liveBaseUrl" class="form-control font-monospace small"
                           value="{{ $baseUrl }}" placeholder="https://amanprojects.com/api/v1">
                </div>
                <div class="col-lg-4">
                    <label for="liveBearerToken" class="form-label small fw-bold text-dark mb-1">
                        <i class="fa-solid fa-key me-1" style="color: var(--tb-primary);"></i> Sanctum Bearer Token (Updates Snippets Live)
                    </label>
                    <input type="text" id="liveBearerToken" class="form-control font-monospace small"
                           value="YOUR_SANCTUM_TOKEN" placeholder="Paste token e.g. 1|a8f9c0e2...">
                </div>
                <div class="col-lg-4">
                    <div class="small fw-bold text-dark mb-1">
                        <i class="fa-solid fa-globe me-1" style="color: var(--tb-primary);"></i> Default Code Language
                    </div>
                    <div class="d-flex flex-wrap gap-1" id="globalLangSwitcher">
                        @foreach($langOrder as $langKey => $meta)
                            <button type="button"
                                    class="btn btn-sm {{ $langKey === 'php' ? 'btn-dark' : 'btn-outline-secondary' }} global-lang-btn"
                                    data-lang="{{ $langKey }}">
                                <i class="{{ $meta['icon'] }} me-1"></i>{{ $meta['label'] }}
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Live API Connection Tester --}}
            <div class="mt-3 pt-3 border-top d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="small text-muted">
                    <strong>Live Quick Test:</strong> Paste a valid Bearer Token above and run a live browser request to test connectivity.
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-sm btn-outline-dark fw-semibold" onclick="runLiveApiCheck('/auth/me')">
                        <i class="fa-solid fa-user-check me-1"></i> Test GET /auth/me
                    </button>
                    <button type="button" class="btn btn-sm fw-semibold text-white" style="background: var(--tb-primary);" onclick="runLiveApiCheck('/services')">
                        <i class="fa-solid fa-bolt me-1"></i> Test GET /services
                    </button>
                </div>
            </div>
            <div id="liveTesterResult" class="mt-3 d-none">
                <div class="api-code-shell">
                    <div class="api-code-toolbar">
                        <span class="small text-white fw-semibold" id="liveTesterStatus">Response</span>
                        <button type="button" class="api-copy-btn" onclick="copyTextFromId('liveTesterJson', this)">
                            <i class="fa-regular fa-copy me-1"></i> Copy Response
                        </button>
                    </div>
                    <pre class="api-pre" id="liveTesterJson"></pre>
                </div>
            </div>
        </div>

        {{-- Full Drop-In Integration Clients (Copy & Paste) --}}
        <div class="api-endpoint-card mb-5" id="sdk-clients">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <span class="badge rounded-pill mb-1" style="background: rgba(255,102,0,0.12); color: var(--tb-primary);">
                        Drop-In SDK Clients
                    </span>
                    <h2 class="h4 fw-bold mb-1" style="color: var(--tb-dark);">Full Copy &amp; Paste API Client Libraries</h2>
                    <p class="small text-muted mb-0">Copy the client file for your stack—includes Bearer auth headers, UUIDv4 <code>X-Idempotency-Key</code> generation, and error handling.</p>
                </div>
            </div>

            <div class="api-code-shell" data-snippet-group="sdk">
                <div class="api-code-toolbar">
                    <div class="d-flex flex-wrap gap-1">
                        @foreach($sdkClients as $sdkKey => $sdk)
                            <button type="button"
                                    class="api-lang-btn {{ $sdkKey === 'php' ? 'active' : '' }}"
                                    data-target="sdk-{{ $sdkKey }}"
                                    data-switch-lang="{{ $sdkKey }}">
                                <i class="{{ $sdk['icon'] }} me-1"></i>{{ $sdk['label'] }}
                            </button>
                        @endforeach
                    </div>
                    <button type="button" class="api-copy-btn" onclick="copyActiveCode('sdk', this)">
                        <i class="fa-regular fa-copy me-1"></i> Copy Client
                    </button>
                </div>
                @foreach($sdkClients as $sdkKey => $sdk)
                    @php
                        $renderedSdk = str_replace(
                            [$basePlaceholder, $tokenPlaceholder],
                            [$baseUrl, 'YOUR_SANCTUM_TOKEN'],
                            $sdk['code']
                        );
                    @endphp
                    <div class="api-code-pane {{ $sdkKey === 'php' ? '' : 'd-none' }}" id="sdk-{{ $sdkKey }}" data-lang="{{ $sdkKey }}">
                        <div class="px-3 py-1 small text-white-50 border-bottom border-secondary border-opacity-25 font-monospace">
                            {{ $sdk['filename'] }}
                        </div>
                        <pre class="api-pre"><code class="api-code-target" data-template="{{ $sdk['code'] }}">{{ $renderedSdk }}</code></pre>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Main Reference Grid: Sidebar + 11 Endpoints --}}
        <div class="row g-4 align-items-start">
            <aside class="col-lg-3">
                <nav class="api-sidebar-nav" aria-label="API Endpoints Navigation">
                    <div class="small fw-bold text-uppercase text-muted mb-2">Jump to Section</div>
                    <a href="#sdk-clients" class="api-sidebar-link mb-2 fw-semibold">
                        <i class="fa-solid fa-box-open" style="color: var(--tb-primary);"></i> Full SDK Clients
                    </a>
                    @foreach($groups as $groupName => $groupEndpoints)
                        <div class="small fw-bold text-uppercase text-muted mt-3 mb-1" style="font-size: 0.7rem;">{{ $groupName }}</div>
                        @foreach($groupEndpoints as $ep)
                            <a href="#ep-{{ $ep['id'] }}" class="api-sidebar-link">
                                <span class="method-pill method-{{ $ep['method'] }}">{{ $ep['method'] }}</span>
                                <span class="text-truncate font-monospace">{{ $ep['display_path'] ?? $ep['path'] }}</span>
                            </a>
                        @endforeach
                    @endforeach
                    <a href="#error-handling" class="api-sidebar-link mt-3 fw-semibold">
                        <i class="fa-solid fa-triangle-exclamation text-warning"></i> Status &amp; Error Codes
                    </a>
                </nav>
            </aside>

            <div class="col-lg-9 d-flex flex-column gap-4">
                @foreach($endpoints as $ep)
                    @php
                        $groupDomId = 'ep-group-' . $ep['id'];
                        $sampleRes = json_encode($ep['response'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
                    @endphp
                    <article class="api-endpoint-card" id="ep-{{ $ep['id'] }}">
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                            <div class="d-flex align-items-center flex-wrap gap-2">
                                <span class="method-pill method-{{ $ep['method'] }} fs-6 px-3 py-1">{{ $ep['method'] }}</span>
                                <h2 class="h5 fw-bold font-monospace mb-0" style="color: var(--tb-dark);">
                                    /api/v1{{ $ep['display_path'] ?? $ep['path'] }}
                                </h2>
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                <span class="badge bg-light text-dark border">
                                    <i class="fa-solid fa-shield-halved me-1" style="color: var(--tb-primary);"></i>{{ $ep['auth'] }}
                                </span>
                                <span class="badge bg-light text-secondary border">
                                    <i class="fa-solid fa-gauge-high me-1"></i>{{ $ep['rate_limit'] }}
                                </span>
                            </div>
                        </div>

                        <p class="text-secondary mb-3">{{ $ep['summary'] }}</p>

                        @if(!empty($ep['rules']))
                            <div class="table-responsive mb-3">
                                <table class="table table-sm table-bordered align-middle mb-0 small">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Field / Param</th>
                                            <th>Type</th>
                                            <th>Requirement</th>
                                            <th>Notes</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($ep['rules'] as $rule)
                                            <tr>
                                                <td class="font-monospace fw-semibold">{{ $rule[0] }}</td>
                                                <td class="text-muted">{{ $rule[1] }}</td>
                                                <td>
                                                    <span class="badge {{ $rule[2] === 'Required' ? 'bg-danger-subtle text-danger' : 'bg-secondary-subtle text-secondary' }}">
                                                        {{ $rule[2] }}
                                                    </span>
                                                </td>
                                                <td>{{ $rule[3] }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif

                        {{-- Copy & Paste Snippets (PHP, JS Fetch, Axios, Python, cURL) --}}
                        <div class="api-code-shell mb-3" data-snippet-group="{{ $groupDomId }}">
                            <div class="api-code-toolbar">
                                <div class="d-flex flex-wrap gap-1">
                                    @foreach($langOrder as $langKey => $meta)
                                        <button type="button"
                                                class="api-lang-btn {{ $langKey === 'php' ? 'active' : '' }}"
                                                data-target="{{ $groupDomId }}-{{ $langKey }}"
                                                data-switch-lang="{{ $langKey }}">
                                            <i class="{{ $meta['icon'] }} me-1"></i>{{ $meta['label'] }}
                                        </button>
                                    @endforeach
                                </div>
                                <button type="button" class="api-copy-btn" onclick="copyActiveCode('{{ $groupDomId }}', this)">
                                    <i class="fa-regular fa-copy me-1"></i> Copy Code
                                </button>
                            </div>

                            @foreach($langOrder as $langKey => $meta)
                                @php
                                    $rawSnippet = $ep['snippets'][$langKey];
                                    $renderedSnippet = str_replace(
                                        [$basePlaceholder, $tokenPlaceholder],
                                        [$baseUrl, 'YOUR_SANCTUM_TOKEN'],
                                        $rawSnippet
                                    );
                                @endphp
                                <div class="api-code-pane {{ $langKey === 'php' ? '' : 'd-none' }}" id="{{ $groupDomId }}-{{ $langKey }}" data-lang="{{ $langKey }}">
                                    <pre class="api-pre"><code class="api-code-target" data-template="{{ $rawSnippet }}">{{ $renderedSnippet }}</code></pre>
                                </div>
                            @endforeach
                        </div>

                        <details>
                            <summary class="small fw-semibold text-dark" style="cursor: pointer;">
                                <i class="fa-solid fa-code me-1" style="color: var(--tb-primary);"></i> Sample Response ({{ $ep['response_code'] }} JSON)
                            </summary>
                            <div class="api-code-shell mt-2">
                                <div class="api-code-toolbar py-1">
                                    <span class="small text-white-50 font-monospace">HTTP {{ $ep['response_code'] }} application/json</span>
                                </div>
                                <pre class="api-pre"><code>{{ $sampleRes }}</code></pre>
                            </div>
                        </details>
                    </article>
                @endforeach

                {{-- Error Codes Reference --}}
                <div class="api-endpoint-card" id="error-handling">
                    <h2 class="h4 fw-bold mb-3" style="color: var(--tb-dark);">
                        <i class="fa-solid fa-triangle-exclamation text-warning me-2"></i> HTTP Status &amp; Error Reference
                    </h2>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered mb-0 small">
                            <thead class="table-light">
                                <tr>
                                    <th>HTTP Status</th>
                                    <th>Meaning</th>
                                    <th>Developer Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr><td class="font-monospace fw-bold">200 / 201</td><td>Success / Resource Created</td><td>Read <code>status === "success"</code> and <code>data</code> payload.</td></tr>
                                <tr><td class="font-monospace fw-bold">401</td><td>Unauthenticated / Invalid Token</td><td>Re-authenticate via <code>POST /auth/token</code> or generate a fresh token in Admin.</td></tr>
                                <tr><td class="font-monospace fw-bold">404</td><td>Lead or Resource Not Found</td><td>Verify numeric <code>{id}</code> exists and has not been soft-deleted.</td></tr>
                                <tr><td class="font-monospace fw-bold">422</td><td>Validation Error</td><td>Inspect <code>errors</code> map returned by Laravel FormRequest / Validator.</td></tr>
                                <tr><td class="font-monospace fw-bold">429</td><td>Rate Limit Exceeded</td><td>Back off exponentially; limits are <code>5/min</code> on auth &amp; <code>60/min</code> on sync/validate.</td></tr>
                                <tr><td class="font-monospace fw-bold">500</td><td>Server / Sync Transaction Failed</td><td>Check <code>error_code</code> (<code>SYNC_FAILED</code>) and retry with the same <code>X-Idempotency-Key</code>.</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
(function () {
    const BASE_TOKEN = @json($basePlaceholder);
    const AUTH_TOKEN = @json($tokenPlaceholder);
    const baseUrlInput = document.getElementById('liveBaseUrl');
    const bearerInput = document.getElementById('liveBearerToken');

    function syncSnippets() {
        const currentBase = (baseUrlInput?.value || '{{ $baseUrl }}').trim().replace(/\/+$/, '');
        const currentToken = (bearerInput?.value || 'YOUR_SANCTUM_TOKEN').trim() || 'YOUR_SANCTUM_TOKEN';

        document.querySelectorAll('.api-code-target').forEach((el) => {
            const tpl = el.dataset.template;
            if (!tpl) return;
            el.textContent = tpl
                .split(BASE_TOKEN).join(currentBase)
                .split(AUTH_TOKEN).join(currentToken);
        });
    }

    function switchGroupLang(shellEl, lang) {
        if (!shellEl) return;
        const buttons = shellEl.querySelectorAll('.api-lang-btn');
        const panes = shellEl.querySelectorAll('.api-code-pane');
        const hasMatch = Array.from(panes).some((p) => p.dataset.lang === lang);
        if (!hasMatch) return;

        buttons.forEach((b) => b.classList.toggle('active', b.dataset.switchLang === lang));
        panes.forEach((p) => p.classList.toggle('d-none', p.dataset.lang !== lang));
    }

    document.querySelectorAll('.api-code-shell .api-lang-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            const shell = btn.closest('.api-code-shell');
            switchGroupLang(shell, btn.dataset.switchLang);
        });
    });

    document.querySelectorAll('.global-lang-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            const lang = btn.dataset.lang;
            document.querySelectorAll('.global-lang-btn').forEach((b) => {
                b.classList.toggle('btn-dark', b === btn);
                b.classList.toggle('btn-outline-secondary', b !== btn);
            });
            document.querySelectorAll('.api-code-shell').forEach((shell) => switchGroupLang(shell, lang));
        });
    });

    baseUrlInput?.addEventListener('input', syncSnippets);
    bearerInput?.addEventListener('input', syncSnippets);

    function flashCopied(btn) {
        const orig = btn.innerHTML;
        btn.classList.add('copied');
        btn.innerHTML = '<i class="fa-solid fa-check me-1"></i> Copied!';
        setTimeout(() => {
            btn.classList.remove('copied');
            btn.innerHTML = orig;
        }, 1800);
    }

    window.copyActiveCode = function (groupId, btn) {
        const shell = document.querySelector(`[data-snippet-group="${groupId}"]`);
        const activePane = shell?.querySelector('.api-code-pane:not(.d-none) code');
        if (!activePane) return;
        navigator.clipboard?.writeText(activePane.textContent || '');
        flashCopied(btn);
    };

    window.copyTextFromId = function (elId, btn) {
        const el = document.getElementById(elId);
        if (!el) return;
        navigator.clipboard?.writeText(el.textContent || '');
        flashCopied(btn);
    };

    window.runLiveApiCheck = async function (path) {
        const box = document.getElementById('liveTesterResult');
        const statusEl = document.getElementById('liveTesterStatus');
        const jsonEl = document.getElementById('liveTesterJson');
        const currentBase = (baseUrlInput?.value || '{{ $baseUrl }}').trim().replace(/\/+$/, '');
        const currentToken = (bearerInput?.value || '').trim();

        box.classList.remove('d-none');
        statusEl.textContent = `Requesting GET ${currentBase}${path} ...`;
        jsonEl.textContent = 'Loading...';

        try {
            const res = await fetch(`${currentBase}${path}`, {
                method: 'GET',
                headers: {
                    Accept: 'application/json',
                    ...(currentToken && currentToken !== 'YOUR_SANCTUM_TOKEN'
                        ? { Authorization: `Bearer ${currentToken}` }
                        : {}),
                },
            });
            const data = await res.json().catch(() => ({}));
            statusEl.textContent = `HTTP ${res.status} — GET ${path}`;
            jsonEl.textContent = JSON.stringify(data, null, 2);
        } catch (err) {
            statusEl.textContent = `Request Error — GET ${path}`;
            jsonEl.textContent = String(err);
        }
    };
})();
</script>
@endpush
