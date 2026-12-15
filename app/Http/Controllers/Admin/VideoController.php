<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\FileHelper;
use App\Http\Controllers\Controller;
use App\Http\Controllers\HomeController;
use App\Http\Requests\Admin\VideoRequest;
use App\Models\Service;
use App\Models\Video;
use App\Traits\HandlesFileUploads;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class VideoController extends Controller
{
    use HandlesFileUploads;

    public function index(): View
    {
        $videos = Video::with('service')
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->paginate(15);

        return view('admin.videos.index', compact('videos'));
    }

    public function create(): View
    {
        $video = new Video(['is_active' => true, 'sort_order' => 0]);
        $services = Service::orderBy('sort_order')->orderBy('title')->get();

        return view('admin.videos.create', compact('video', 'services'));
    }

    public function store(VideoRequest $request): RedirectResponse
    {
        $data = $this->prepareData($request);

        if (strlen($data['youtube_id']) < 5) {
            return back()->withInput()->withErrors(['youtube_id' => 'Please enter a valid YouTube Video ID or URL.']);
        }

        Video::create($data);
        HomeController::flushCache('ap_videos');
        HomeController::flushCache('ap_featured_videos');

        return redirect()->route('admin.videos.index')->with('success', 'Video added successfully.');
    }

    public function edit(Video $video): View
    {
        $services = Service::orderBy('sort_order')->orderBy('title')->get();

        return view('admin.videos.edit', compact('video', 'services'));
    }

    public function update(VideoRequest $request, Video $video): RedirectResponse
    {
        $data = $this->prepareData($request, $video);

        if (strlen($data['youtube_id']) < 5) {
            return back()->withInput()->withErrors(['youtube_id' => 'Please enter a valid YouTube Video ID or URL.']);
        }

        $video->update($data);
        HomeController::flushCache('ap_videos');
        HomeController::flushCache('ap_featured_videos');

        return redirect()->route('admin.videos.index')->with('success', 'Video updated successfully.');
    }

    public function destroy(Video $video): RedirectResponse
    {
        if (!empty($video->thumbnail)) {
            $this->deleteFile($video->thumbnail);
        }

        $video->delete();
        HomeController::flushCache('ap_videos');
        HomeController::flushCache('ap_featured_videos');

        return redirect()->route('admin.videos.index')->with('success', 'Video deleted successfully.');
    }

    protected function prepareData(VideoRequest $request, ?Video $video = null): array
    {
        $data = $request->validated();
        $data['youtube_id'] = Video::extractYoutubeId($data['youtube_id'] ?? '');
        $data['is_featured'] = $request->boolean('is_featured');
        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        if (!empty($data['slug'])) {
            $data['slug'] = Str::slug($data['slug']);
        }

        if ($request->boolean('remove_thumbnail') && $video && !empty($video->thumbnail)) {
            $this->deleteFile($video->thumbnail);
            $data['thumbnail'] = null;
        }

        if ($request->hasFile('thumbnail')) {
            if ($video && !empty($video->thumbnail)) {
                $this->deleteFile($video->thumbnail);
            }
            $data['thumbnail'] = FileHelper::uploadPublicPath($request->file('thumbnail'), 'uploads/videos');
        }

        return $data;
    }
}
