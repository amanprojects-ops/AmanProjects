@extends('layouts.admin')

@section('title', 'Videos Library')
@section('page_title', '<span>Videos</span> Library')

@section('content')
<div class="page-header">
    <h1 class="page-title">
        <span class="title-icon"><i class="fa-solid fa-video"></i></span>
        Videos Library
    </h1>
    <div style="display:flex;gap:10px;align-items:center;">
        <a href="{{ route('videos.index') }}" target="_blank" class="btn-admin-secondary" style="padding:10px 18px;border-radius:10px;">
            <i class="fa-solid fa-arrow-up-right-from-square"></i> Public Library
        </a>
        <a href="{{ route('admin.videos.create') }}" class="btn-admin-primary">
            <i class="fa-solid fa-plus"></i> Add Video
        </a>
    </div>
</div>

<div class="admin-card">
    <div class="admin-table-wrapper">
        <table class="admin-table">
            <thead>
                <tr>
                    <th style="width:110px;">Thumbnail</th>
                    <th>Title &amp; YouTube ID</th>
                    <th>Service / Category</th>
                    <th>Duration</th>
                    <th>Featured</th>
                    <th>Status</th>
                    <th style="text-align:right;width:210px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($videos as $video)
                    <tr>
                        <td>
                            <img src="{{ $video->thumbnail_url }}" alt="{{ $video->title }}"
                                 style="width:96px;height:54px;object-fit:cover;border-radius:8px;border:1px solid #e2e8f0;">
                        </td>
                        <td>
                            <div style="font-weight:600;color:#1e293b;font-size:14px;">{{ Str::limit($video->title, 55) }}</div>
                            <div style="font-family:monospace;font-size:12px;color:#6366f1;margin-top:2px;">
                                YT: {{ $video->youtube_id }}
                            </div>
                        </td>
                        <td style="font-size:13px;color:#475569;">
                            {{ $video->service?->title ?? 'General' }}
                        </td>
                        <td style="font-size:13px;color:#64748b;">
                            {{ $video->duration ?: '—' }}
                        </td>
                        <td>
                            @if($video->is_featured)
                                <span class="status-badge published"><i class="fa-solid fa-star"></i> Featured</span>
                            @else
                                <span class="status-badge inactive">Standard</span>
                            @endif
                        </td>
                        <td>
                            @if($video->is_active)
                                <span class="status-badge active">Active</span>
                            @else
                                <span class="status-badge inactive">Hidden</span>
                            @endif
                        </td>
                        <td style="text-align:right;white-space:nowrap;">
                            <div style="display:inline-flex;gap:6px;">
                                <a href="{{ route('videos.show', $video->slug) }}" target="_blank" class="btn-admin-view" title="View Live">
                                    <i class="fa-solid fa-play"></i>
                                </a>
                                <a href="{{ route('admin.videos.edit', $video) }}" class="btn-admin-edit">
                                    <i class="fa-solid fa-pen-to-square"></i> Edit
                                </a>
                                <form action="{{ route('admin.videos.destroy', $video) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this video?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-admin-delete">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <div class="empty-state">
                                <i class="fa-solid fa-video"></i>
                                <p>No videos added yet. Click "Add Video" to publish your first tutorial or showcase video.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($videos->hasPages())
    <div style="margin-top:20px;">
        {{ $videos->links() }}
    </div>
@endif
@endsection
