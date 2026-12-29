@extends('layouts.admin')

@section('title', 'Android App Releases')
@section('page_title', '<span>Android App</span> Releases')

@section('content')

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h1 class="page-title mb-1" style="display:flex; align-items:center; gap:10px;">
            <span class="title-icon" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); width:42px; height:42px; border-radius:12px; display:inline-flex; align-items:center; justify-content:center;">
                <i class="fa-brands fa-android text-white"></i>
            </span>
            Android App Releases (APK)
        </h1>
        <p class="text-muted mb-0" style="font-size:13.5px;">
            Upload signed release APKs with version info. The active release is linked directly on the Admin Login page.
        </p>
    </div>

    <div class="d-flex align-items-center gap-2 flex-wrap">
        @if($activeRelease)
            <a href="{{ route('app.download') }}" class="btn btn-outline-success btn-sm px-3 py-2" style="border-radius:8px; font-weight:600; display:flex; align-items:center; gap:6px;">
                <i class="fa-solid fa-download"></i> Test Public Download
            </a>
        @else
            <span class="btn btn-outline-secondary btn-sm px-3 py-2 disabled" aria-disabled="true" style="border-radius:8px; font-weight:600; display:flex; align-items:center; gap:6px; opacity:.55;">
                <i class="fa-solid fa-download"></i> Test Public Download
            </span>
        @endif
        <button type="button" class="btn btn-outline-secondary btn-sm px-3 py-2" style="border-radius:8px; font-weight:600; display:flex; align-items:center; gap:6px;" onclick="copyDownloadUrl()">
            <i class="fa-regular fa-copy"></i> Copy Download URL
        </button>
    </div>
</div>

@if($errors->any())
    <div class="alert alert-danger border-0 shadow-sm mb-4" style="border-radius:12px;">
        <div class="fw-bold mb-1"><i class="fa-solid fa-triangle-exclamation me-1"></i> Please fix the following:</div>
        <ul class="mb-0 ps-3">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- Active Release Banner --}}
<div class="card border-0 shadow-sm mb-4" style="border-radius:14px; overflow:hidden; background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); color:#f8fafc;">
    <div class="card-body p-4">
        @if($activeRelease)
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
                <div class="d-flex align-items-start gap-3">
                    <div style="width:52px; height:52px; border-radius:14px; background:rgba(16,185,129,0.2); color:#34d399; display:flex; align-items:center; justify-content:center; font-size:26px; flex-shrink:0;">
                        <i class="fa-brands fa-android"></i>
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                            <span class="badge bg-success"><i class="fa-solid fa-circle-check me-1"></i> Active on Login Page</span>
                            <span class="badge" style="background:rgba(148,163,184,0.2); color:#e2e8f0;">v{{ $activeRelease->version_name }}</span>
                            <span class="badge" style="background:rgba(99,102,241,0.25); color:#c7d2fe;">Build #{{ $activeRelease->version_code }}</span>
                        </div>
                        <h5 class="mb-1 fw-bold text-white">{{ $activeRelease->download_filename }}</h5>
                        <div class="small" style="color:#94a3b8;">
                            {{ $activeRelease->formatted_size }}
                            &middot; {{ number_format($activeRelease->download_count) }} downloads
                            &middot; Uploaded {{ $activeRelease->created_at?->diffForHumans() }}
                            @if($activeRelease->uploader)
                                by {{ $activeRelease->uploader->name }}
                            @endif
                        </div>
                        @if($activeRelease->sha256_checksum)
                            <div class="small font-monospace mt-1" style="color:#64748b; word-break:break-all;">
                                SHA-256: {{ $activeRelease->sha256_checksum }}
                            </div>
                        @endif
                    </div>
                </div>
                <div class="d-flex gap-2 flex-shrink-0">
                    <a href="{{ route('admin.app-releases.download', $activeRelease) }}" class="btn btn-success px-3 py-2 fw-semibold" style="border-radius:10px;">
                        <i class="fa-solid fa-download me-1"></i> Download APK
                    </a>
                </div>
            </div>
        @else
            <div class="d-flex align-items-center gap-3">
                <div style="width:48px; height:48px; border-radius:12px; background:rgba(148,163,184,0.15); color:#94a3b8; display:flex; align-items:center; justify-content:center; font-size:22px; flex-shrink:0;">
                    <i class="fa-brands fa-android"></i>
                </div>
                <div>
                    <h6 class="mb-1 fw-bold text-white">No Active Release APK Uploaded Yet</h6>
                    <p class="mb-0 small" style="color:#94a3b8;">Upload your first signed release APK below. Once active, the download button will automatically appear on the Admin Login page.</p>
                </div>
            </div>
        @endif
    </div>
</div>

<div class="row g-4">
    {{-- Upload Form --}}
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm" style="border-radius:14px;">
            <div class="card-header bg-white border-bottom py-3 px-4">
                <h5 class="mb-0 fw-bold text-dark" style="font-size:15px;">
                    <i class="fa-solid fa-cloud-arrow-up text-success me-2"></i> Upload New Release APK
                </h5>
            </div>
            <div class="card-body p-4">
                <form action="{{ route('admin.app-releases.store') }}" method="POST" enctype="multipart/form-data" id="apkUploadForm">
                    @csrf

                    <div class="row g-3 mb-3">
                        <div class="col-7">
                            <label for="version_name" class="form-label fw-semibold small text-secondary">Version Name <span class="text-danger">*</span></label>
                            <input type="text" name="version_name" id="version_name" class="form-control @error('version_name') is-invalid @enderror" value="{{ old('version_name', $activeRelease ? '' : '1.0.0') }}" placeholder="e.g. 1.0.1" required>
                        </div>
                        <div class="col-5">
                            <label for="version_code" class="form-label fw-semibold small text-secondary">Version Code <span class="text-danger">*</span></label>
                            <input type="number" name="version_code" id="version_code" class="form-control @error('version_code') is-invalid @enderror" value="{{ old('version_code', $nextVersionCode) }}" min="1" required>
                        </div>
                        <div class="col-12 mt-1">
                            <small class="text-muted">Must match the APK's <code>versionName</code> &amp; <code>versionCode</code> in <code>build.gradle.kts</code> so current users don't get false update alerts.</small>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="apk_file" class="form-label fw-semibold small text-secondary">Signed Release APK File (<code>.apk</code>) <span class="text-danger">*</span></label>
                        <input type="file" name="apk_file" id="apk_file" accept=".apk,application/vnd.android.package-archive" class="form-control @error('apk_file') is-invalid @enderror" required onchange="validateApkSelection(this)">
                        <div class="d-flex justify-content-between align-items-center mt-1 flex-wrap gap-1">
                            <small class="text-muted">Chunked upload active (supports up to 100 MB; server single-POST: <strong>{{ $serverLimits['upload_max_filesize'] }}</strong>)</small>
                            <small id="apkFileInfo" class="fw-semibold text-success"></small>
                        </div>
                    </div>

                    <div id="apkUploadErrorBox" class="alert alert-danger py-2 px-3 small mb-3" style="display:none; border-radius:10px;"></div>

                    <div id="apkUploadProgressWrap" class="mb-3" style="display:none;">
                        <div class="d-flex justify-content-between small fw-semibold mb-1">
                            <span id="apkUploadStatusText" class="text-dark">Preparing upload...</span>
                            <span id="apkUploadPercent" class="text-success">0%</span>
                        </div>
                        <div class="progress" style="height:8px; border-radius:999px;">
                            <div id="apkUploadProgressBar" class="progress-bar progress-bar-striped progress-bar-animated bg-success" role="progressbar" style="width: 0%;"></div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="release_notes" class="form-label fw-semibold small text-secondary">Release Notes (Optional)</label>
                        <textarea name="release_notes" id="release_notes" rows="3" class="form-control @error('release_notes') is-invalid @enderror" placeholder="What changed in this version? (e.g. Bug fixes, performance improvements...)">{{ old('release_notes') }}</textarea>
                    </div>

                    <div class="form-check form-switch mb-4">
                        <input type="hidden" name="set_active" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" id="set_active" name="set_active" value="1" {{ old('set_active', '1') ? 'checked' : '' }}>
                        <label class="form-check-label small fw-semibold text-dark" for="set_active">
                            Set as active download on Admin Login page immediately
                        </label>
                    </div>

                    <button type="submit" class="btn btn-success w-100 py-2 fw-semibold" style="border-radius:10px;" id="apkUploadBtn">
                        <i class="fa-solid fa-upload me-1"></i> Upload Release APK
                    </button>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm mt-3" style="border-radius:14px; background:#f8fafc;">
            <div class="card-body p-3 small text-muted">
                <div class="fw-bold text-dark mb-1"><i class="fa-solid fa-link text-primary me-1"></i> Public Download Endpoint</div>
                <code id="publicApkDownloadUrl" style="word-break:break-all;">{{ route('app.download') }}</code>
            </div>
        </div>
    </div>

    {{-- Release History Table --}}
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm" style="border-radius:14px; overflow:hidden;">
            <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                <h5 class="mb-0 fw-bold text-dark" style="font-size:15px;">
                    <i class="fa-solid fa-clock-rotate-left text-primary me-2"></i> Release History
                </h5>
                <span class="badge bg-light text-dark border">{{ $releases->count() }} {{ Str::plural('release', $releases->count()) }}</span>
            </div>
            <div class="card-body p-0">
                @if($releases->isEmpty())
                    <div class="text-center py-5 px-3 text-muted">
                        <i class="fa-brands fa-android fa-3x mb-2 opacity-25"></i>
                        <div class="fw-semibold">No APK releases uploaded yet</div>
                        <small>Use the form on the left to upload your first signed release APK.</small>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" style="font-size:13.5px;">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Version</th>
                                    <th>Size</th>
                                    <th>Downloads</th>
                                    <th>Status</th>
                                    <th class="text-end pe-4">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($releases as $release)
                                    <tr>
                                        <td class="ps-4 py-3">
                                            <div class="fw-bold text-dark">v{{ $release->version_name }} <span class="text-muted fw-normal small">(#{{ $release->version_code }})</span></div>
                                            <div class="text-muted small">{{ $release->created_at?->format('d M Y, h:i A') }}</div>
                                            @if($release->release_notes)
                                                <div class="small text-secondary mt-1" style="max-width:260px;">{{ Str::limit($release->release_notes, 90) }}</div>
                                            @endif
                                            @if(!$release->fileExists())
                                                <span class="badge bg-danger mt-1">File missing on disk</span>
                                            @endif
                                        </td>
                                        <td class="text-nowrap">{{ $release->formatted_size }}</td>
                                        <td class="text-nowrap fw-semibold">{{ number_format($release->download_count) }}</td>
                                        <td>
                                            @if($release->is_active)
                                                <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i> Active</span>
                                            @else
                                                <span class="badge bg-secondary">Archived</span>
                                            @endif
                                        </td>
                                        <td class="text-end pe-4 text-nowrap">
                                            <div class="d-inline-flex gap-1">
                                                @if(!$release->is_active && $release->fileExists())
                                                    <form action="{{ route('admin.app-releases.activate', $release) }}" method="POST" class="d-inline">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="submit" class="btn btn-sm btn-outline-success" title="Set as Active">
                                                            <i class="fa-solid fa-star"></i>
                                                        </button>
                                                    </form>
                                                @endif

                                                @if($release->fileExists())
                                                    <a href="{{ route('admin.app-releases.download', $release) }}" class="btn btn-sm btn-outline-primary" title="Download APK">
                                                        <i class="fa-solid fa-download"></i>
                                                    </a>
                                                @endif

                                                <form action="{{ route('admin.app-releases.destroy', $release) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete release v{{ $release->version_name }} and remove its APK file from server?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Release">
                                                        <i class="fa-solid fa-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
    function validateApkSelection(input) {
        const info = document.getElementById('apkFileInfo');
        if (!info) return;
        info.className = 'fw-semibold text-success';
        info.textContent = '';

        if (!input.files || !input.files[0]) return;
        const file = input.files[0];
        if (!file.name.toLowerCase().endsWith('.apk')) {
            info.className = 'fw-semibold text-danger';
            info.textContent = 'Select a .apk file only';
            return;
        }
        const mb = (file.size / (1024 * 1024)).toFixed(2);
        info.textContent = file.name + ' (' + mb + ' MB)';
    }

    function copyDownloadUrl() {
        const el = document.getElementById('publicApkDownloadUrl');
        if (!el) return;
        const url = el.textContent.trim();
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(url).then(function () {
                if (window.AdminSwal) {
                    window.AdminSwal.toast('success', 'Download URL copied!');
                } else {
                    alert('Copied: ' + url);
                }
            });
        } else {
            prompt('Copy download URL:', url);
        }
    }

    function showApkError(msg) {
        const box = document.getElementById('apkUploadErrorBox');
        if (!box) {
            alert(msg);
            return;
        }
        box.textContent = msg;
        box.style.display = 'block';
    }

    function hideApkError() {
        const box = document.getElementById('apkUploadErrorBox');
        if (box) {
            box.textContent = '';
            box.style.display = 'none';
        }
    }

    function generateUploadId() {
        if (window.crypto && window.crypto.randomUUID) {
            return window.crypto.randomUUID().replace(/-/g, '');
        }
        return 'up_' + Date.now().toString(36) + '_' + Math.random().toString(36).slice(2, 12);
    }

    document.getElementById('apkUploadForm')?.addEventListener('submit', async function (e) {
        e.preventDefault();
        hideApkError();

        const fileInput = document.getElementById('apk_file');
        const versionName = (document.getElementById('version_name')?.value || '').trim();
        const versionCode = (document.getElementById('version_code')?.value || '').trim();
        const releaseNotes = document.getElementById('release_notes')?.value || '';
        const setActive = document.getElementById('set_active')?.checked ? '1' : '0';
        const btn = document.getElementById('apkUploadBtn');
        const progressWrap = document.getElementById('apkUploadProgressWrap');
        const progressBar = document.getElementById('apkUploadProgressBar');
        const statusText = document.getElementById('apkUploadStatusText');
        const percentText = document.getElementById('apkUploadPercent');

        const file = fileInput?.files?.[0];
        if (!file) {
            showApkError('Please select a signed .apk file to upload.');
            return;
        }
        if (!file.name.toLowerCase().endsWith('.apk')) {
            showApkError('Only .apk release files are allowed.');
            return;
        }
        if (!versionName) {
            showApkError('Please enter a version name (e.g. 1.0.0).');
            return;
        }
        if (!versionCode || Number(versionCode) < 1) {
            showApkError('Please enter a valid version code (1 or higher).');
            return;
        }

        // Upload in 512 KB chunks so even shared hosting with upload_max_filesize=2M succeeds cleanly.
        const chunkSize = 512 * 1024;
        const totalChunks = Math.max(1, Math.ceil(file.size / chunkSize));
        const uploadId = generateUploadId();
        const chunkUrl = "{{ route('admin.app-releases.chunk') }}";
        const csrfToken = "{{ csrf_token() }}";

        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Uploading APK...';
        }
        if (progressWrap) progressWrap.style.display = 'block';
        if (progressBar) {
            progressBar.classList.remove('bg-danger');
            progressBar.classList.add('bg-success', 'progress-bar-striped', 'progress-bar-animated');
            progressBar.style.width = '0%';
        }
        if (percentText) percentText.textContent = '0%';

        try {
            for (let i = 0; i < totalChunks; i++) {
                const start = i * chunkSize;
                const end = Math.min(file.size, start + chunkSize);
                const blob = file.slice(start, end);

                if (statusText) {
                    statusText.textContent = totalChunks > 1
                        ? `Uploading part ${i + 1} of ${totalChunks}...`
                        : 'Uploading APK...';
                }

                const fd = new FormData();
                fd.append('_token', csrfToken);
                fd.append('upload_id', uploadId);
                fd.append('chunk_index', String(i));
                fd.append('total_chunks', String(totalChunks));
                fd.append('original_filename', file.name);
                fd.append('version_name', versionName);
                fd.append('version_code', versionCode);
                fd.append('release_notes', releaseNotes);
                fd.append('set_active', setActive);
                fd.append('chunk', blob, 'chunk.part');

                const resp = await fetch(chunkUrl, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    credentials: 'same-origin',
                    body: fd,
                });

                const rawText = await resp.text();
                let data = null;
                try {
                    data = JSON.parse(rawText);
                } catch (_) {
                    throw new Error(`Server returned unexpected response (HTTP ${resp.status}). Please try again.`);
                }

                if (!resp.ok || !data.success) {
                    const validationMsg = data.errors
                        ? Object.values(data.errors).flat().join(' ')
                        : null;
                    throw new Error(validationMsg || data.message || `Upload failed (HTTP ${resp.status}).`);
                }

                const pct = Math.round(((i + 1) / totalChunks) * 100);
                if (progressBar) progressBar.style.width = pct + '%';
                if (percentText) percentText.textContent = pct + '%';

                if (data.completed) {
                    if (statusText) statusText.textContent = 'Upload complete! Refreshing...';
                    window.location.href = data.redirect || window.location.href;
                    return;
                }
            }
        } catch (err) {
            showApkError(err.message || 'APK upload failed. Please try again.');
            if (statusText) statusText.textContent = 'Upload failed';
            if (progressBar) {
                progressBar.classList.remove('bg-success', 'progress-bar-animated');
                progressBar.classList.add('bg-danger');
            }
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-upload me-1"></i> Upload Release APK';
            }
        }
    });
</script>
@endpush
