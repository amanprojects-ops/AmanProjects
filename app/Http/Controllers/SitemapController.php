<?php

namespace App\Http\Controllers;

use App\Models\AlbumImage;
use App\Models\Category;
use App\Models\Post;
use App\Models\Project;
use App\Models\Service;
use App\Models\Setting;
use App\Models\Video;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function index(): Response
    {
        $categories  = Category::all();
        $projects    = Project::published()->get();
        $blogs       = Post::where('status', 'published')->get();
        $albumImages = AlbumImage::with('album.project')->get();
        $services    = Service::active()->get();
        $videos      = Video::active()->get();

        return response()
            ->view('sitemap.index', compact('categories', 'projects', 'blogs', 'albumImages', 'services', 'videos'))
            ->header('Content-Type', 'text/xml; charset=utf-8');
    }

    public function categories(): Response
    {
        $categories = Category::all();
        return response()
            ->view('sitemap.categories', compact('categories'))
            ->header('Content-Type', 'text/xml; charset=utf-8');
    }

    public function projects(): Response
    {
        $projects = Project::published()->get();
        return response()
            ->view('sitemap.projects', compact('projects'))
            ->header('Content-Type', 'text/xml; charset=utf-8');
    }

    public function blogs(): Response
    {
        $blogs = Post::where('status', 'published')->get();
        return response()
            ->view('sitemap.blogs', compact('blogs'))
            ->header('Content-Type', 'text/xml; charset=utf-8');
    }

    public function images(): Response
    {
        $projects    = Project::published()->whereNotNull('thumbnail_image')->get();
        $blogs       = Post::where('status', 'published')->whereNotNull('featured_image')->get();
        $albumImages = AlbumImage::with('album.project')->get();

        return response()
            ->view('sitemap.images', compact('projects', 'blogs', 'albumImages'))
            ->header('Content-Type', 'text/xml; charset=utf-8');
    }

    public function videos(): Response
    {
        $videos = Video::with('service')->active()->get();
        return response()
            ->view('sitemap.videos', compact('videos'))
            ->header('Content-Type', 'text/xml; charset=utf-8');
    }

    public function local(): Response
    {
        $settings = Setting::getMany([
            'site_name'              => config('app.name', 'AmanProjects'),
            'local_business_address' => 'Saharsa, Bihar, India',
            'local_business_phone'   => '',
            'local_business_email'   => '',
            'local_business_lat'     => '25.8835',
            'local_business_lng'     => '86.6006',
        ]);

        return response()
            ->view('sitemap.local', compact('settings'))
            ->header('Content-Type', 'text/xml; charset=utf-8');
    }

    public function feed(): Response
    {
        $settings = Setting::getMany([
            'site_name'        => 'AmanProjects',
            'site_title'       => 'AmanProjects — Software, SaaS & Tech Tutorials',
            'meta_description' => 'Latest articles, tutorials, and project updates from AmanProjects.',
        ]);

        $posts  = Post::with('categories')->where('status', 'published')->latest('published_at')->take(20)->get();
        $videos = Video::with('service')->active()->take(15)->get();

        return response()
            ->view('sitemap.feed', compact('settings', 'posts', 'videos'))
            ->header('Content-Type', 'application/rss+xml; charset=utf-8');
    }
}
