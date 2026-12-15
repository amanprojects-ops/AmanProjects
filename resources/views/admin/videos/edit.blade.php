@extends('layouts.admin')

@section('title', 'Edit Video')
@section('page_title', '<span>Edit</span> Video')

@section('content')
<div class="page-header">
    <h1 class="page-title">
        <span class="title-icon"><i class="fa-solid fa-pen-to-square"></i></span>
        Edit Video
    </h1>
    <a href="{{ route('admin.videos.index') }}" class="back-link">
        <i class="fa-solid fa-arrow-left"></i> Back to Videos
    </a>
</div>

<form action="{{ route('admin.videos.update', $video) }}" method="POST" enctype="multipart/form-data">
    @csrf
    @method('PUT')
    @include('admin.videos._form')

    <div style="display:flex;gap:12px;margin-top:16px;">
        <button type="submit" class="btn-admin-primary">
            <i class="fa-solid fa-floppy-disk"></i> Update Video
        </button>
        <a href="{{ route('admin.videos.index') }}" class="btn-admin-secondary">Cancel</a>
    </div>
</form>
@endsection
