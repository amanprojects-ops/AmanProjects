<div class="row g-4">
    <div class="col-lg-8">
        <div class="form-section mb-4">
            <div class="form-section-header">
                <h3><i class="fa-solid fa-video text-primary"></i> Video Details</h3>
            </div>
            <div class="form-section-body" style="display:grid;gap:16px;">
                <div>
                    <label for="youtube_id" class="form-label-custom">YouTube Video ID or URL <span style="color:#ef4444;">*</span></label>
                    <input type="text" name="youtube_id" id="youtube_id" required
                           value="{{ old('youtube_id', $video->youtube_id ?? '') }}"
                           class="form-control-custom"
                           placeholder="e.g. dQw4w9WgXcQ or https://youtube.com/watch?v=dQw4w9WgXcQ">
                    <small class="text-muted" style="font-size:12px;">Supports full YouTube URLs, Shorts URLs, or 11-character video ID.</small>
                    @error('youtube_id')<p class="form-error">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="title" class="form-label-custom">Video Title <span style="color:#ef4444;">*</span></label>
                    <input type="text" name="title" id="title" required maxlength="300"
                           value="{{ old('title', $video->title ?? '') }}"
                           class="form-control-custom" placeholder="e.g. Laravel SaaS Architecture Tutorial in Hindi">
                    @error('title')<p class="form-error">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="slug" class="form-label-custom">URL Slug <small style="color:#94a3b8;">(auto-generated if blank)</small></label>
                    <input type="text" name="slug" id="slug" maxlength="320"
                           value="{{ old('slug', $video->slug ?? '') }}"
                           class="form-control-custom" placeholder="laravel-saas-architecture-tutorial">
                    @error('slug')<p class="form-error">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="description" class="form-label-custom">Description</label>
                    <textarea name="description" id="description" rows="4" class="form-control-custom"
                              placeholder="Explain what viewers will learn in this video...">{{ old('description', $video->description ?? '') }}</textarea>
                    @error('description')<p class="form-error">{{ $message }}</p>@enderror
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                    <div>
                        <label for="service_id" class="form-label-custom">Service / Category</label>
                        <select name="service_id" id="service_id" class="form-control-custom">
                            <option value="">-- General / None --</option>
                            @foreach($services as $svc)
                                <option value="{{ $svc->id }}" {{ (int) old('service_id', $video->service_id ?? 0) === (int) $svc->id ? 'selected' : '' }}>
                                    {{ $svc->title }}
                                </option>
                            @endforeach
                        </select>
                        @error('service_id')<p class="form-error">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="duration" class="form-label-custom">Duration <small style="color:#94a3b8;">(e.g. 15:30)</small></label>
                        <input type="text" name="duration" id="duration" maxlength="20"
                               value="{{ old('duration', $video->duration ?? '') }}"
                               class="form-control-custom" placeholder="15:30">
                        @error('duration')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="form-section">
            <div class="form-section-header">
                <h3><i class="fa-solid fa-magnifying-glass text-primary"></i> SEO Meta Tags (VideoObject)</h3>
            </div>
            <div class="form-section-body" style="display:grid;gap:16px;">
                <div>
                    <label for="meta_title" class="form-label-custom">Meta Title</label>
                    <input type="text" name="meta_title" id="meta_title" maxlength="255"
                           value="{{ old('meta_title', $video->meta_title ?? '') }}"
                           class="form-control-custom" placeholder="Optional SEO title">
                </div>
                <div>
                    <label for="meta_description" class="form-label-custom">Meta Description</label>
                    <textarea name="meta_description" id="meta_description" rows="2" class="form-control-custom"
                              placeholder="Optional search snippet summary...">{{ old('meta_description', $video->meta_description ?? '') }}</textarea>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="form-section mb-4">
            <div class="form-section-header">
                <h3><i class="fa-solid fa-image text-primary"></i> Thumbnail Preview</h3>
            </div>
            <div class="form-section-body" style="display:grid;gap:14px;">
                <div class="text-center p-2 bg-dark rounded-3">
                    <img id="ytPreviewImg"
                         src="{{ !empty($video->youtube_id) ? $video->thumbnail_url : '' }}"
                         alt="Video Thumbnail Preview"
                         style="width:100%;max-height:190px;object-fit:cover;border-radius:8px;{{ empty($video->youtube_id) ? 'display:none;' : '' }}">
                    <div id="ytPreviewEmpty" class="text-white-50 py-4" style="{{ !empty($video->youtube_id) ? 'display:none;' : '' }}">
                        <i class="fa-brands fa-youtube fa-2x d-block mb-2"></i>
                        Enter YouTube ID to preview
                    </div>
                </div>

                <div>
                    <label for="thumbnail" class="form-label-custom">Custom Thumbnail <small style="color:#94a3b8;">(optional override)</small></label>
                    <input type="file" name="thumbnail" id="thumbnail" class="form-control" accept="image/*">
                    @if(!empty($video->thumbnail))
                        <div class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" name="remove_thumbnail" value="1" id="remove_thumbnail">
                            <label class="form-check-label text-danger" for="remove_thumbnail" style="font-size:12px;">Remove custom thumbnail</label>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="form-section">
            <div class="form-section-header">
                <h3><i class="fa-solid fa-sliders text-primary"></i> Visibility &amp; Ordering</h3>
            </div>
            <div class="form-section-body" style="display:grid;gap:14px;">
                <div>
                    <label for="sort_order" class="form-label-custom">Sort Order</label>
                    <input type="number" name="sort_order" id="sort_order" min="0"
                           value="{{ old('sort_order', $video->sort_order ?? 0) }}"
                           class="form-control-custom">
                </div>

                <label style="display:flex;align-items:center;gap:10px;cursor:pointer;">
                    <input type="hidden" name="is_featured" value="0">
                    <input type="checkbox" name="is_featured" value="1" {{ old('is_featured', $video->is_featured ?? false) ? 'checked' : '' }}
                           style="width:18px;height:18px;accent-color:#6366f1;">
                    <span style="font-weight:600;font-size:14px;color:#1e293b;">Featured on Homepage</span>
                </label>

                <label style="display:flex;align-items:center;gap:10px;cursor:pointer;">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', $video->is_active ?? true) ? 'checked' : '' }}
                           style="width:18px;height:18px;accent-color:#6366f1;">
                    <span style="font-weight:600;font-size:14px;color:#1e293b;">Active &amp; Published</span>
                </label>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const ytInput = document.getElementById('youtube_id');
    const img = document.getElementById('ytPreviewImg');
    const empty = document.getElementById('ytPreviewEmpty');

    function extractId(val) {
        val = val.trim();
        const match = val.match(/(?:youtube\.com\/(?:watch\?v=|embed\/|shorts\/|live\/)|youtu\.be\/)([a-zA-Z0-9_-]{11})/i);
        if (match && match[1]) return match[1];
        return val.replace(/[^a-zA-Z0-9_-]/g, '');
    }

    if (ytInput && img) {
        ytInput.addEventListener('input', function () {
            const id = extractId(this.value);
            if (id.length >= 11) {
                img.src = 'https://img.youtube.com/vi/' + id.substring(0, 11) + '/hqdefault.jpg';
                img.style.display = 'block';
                if (empty) empty.style.display = 'none';
            }
        });
    }
});
</script>
@endpush
