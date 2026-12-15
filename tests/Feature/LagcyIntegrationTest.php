<?php

use App\Models\Category;
use App\Models\Contact;
use App\Models\Post;
use App\Models\Project;
use App\Models\Role;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use App\Models\Video;
use Illuminate\Support\Facades\Hash;

function seedLagcyFixtures(): array
{
    Setting::set('site_name', 'AmanProjects');
    Setting::set('site_tagline', 'Custom Software, SaaS & Tech Solutions');
    Setting::set('videos_enabled', '1');

    $adminRole = Role::firstOrCreate(
        ['name' => 'admin'],
        ['description' => 'Administrator']
    );

    $user = User::create([
        'name' => 'Aman Admin',
        'username' => 'amanadmin',
        'full_name' => 'Aman Kumar',
        'email' => 'admin@example.com',
        'password' => Hash::make('secret123'),
    ]);
    $user->roles()->attach($adminRole->id);

    $service = Service::create([
        'title' => 'SaaS Development',
        'title_hi' => 'SaaS प्लेटफॉर्म डेवलपमेंट',
        'slug' => 'saas-development-in-saharsa',
        'tagline' => 'Cloud-native multi-tenant SaaS systems',
        'badge' => 'SaaS Engineering',
        'desc' => 'Scalable SaaS engineering for startups.',
        'description_hi' => 'स्टार्टअप के लिए स्केलेबल SaaS सॉल्यूशंस।',
        'content' => '<h2>Cloud Architecture</h2><p>Built with Laravel and modern queues.</p>',
        'icon' => 'cloud',
        'accent_color' => '#ff6600',
        'is_active' => true,
        'sort_order' => 1,
    ]);

    $video = Video::create([
        'service_id' => $service->id,
        'title' => 'Multi-Tenant SaaS Architecture Walkthrough',
        'slug' => 'multi-tenant-saas-architecture-walkthrough',
        'description' => 'Step-by-step architecture overview in Hindi and English.',
        'youtube_id' => 'dQw4w9WgXcQ',
        'duration' => '12:34',
        'is_featured' => true,
        'is_active' => true,
        'sort_order' => 1,
        'published_at' => now(),
    ]);

    $project = Project::create([
        'title' => 'Saharsa FinTech Portal',
        'slug' => 'saharsa-fintech-portal',
        'description' => 'High-speed payment reconciliation and analytics portal.',
        'tech_stack_tags' => 'Laravel, MySQL, Bootstrap 5',
        'github_link' => 'https://github.com/example/fintech',
        'live_demo_link' => 'https://example.com',
        'featured' => true,
        'status' => 'published',
    ]);

    $category = Category::create([
        'name' => 'Backend Engineering',
        'slug' => 'backend-engineering',
    ]);

    $post = Post::create([
        'user_id' => $user->id,
        'title' => 'Zero-Downtime Laravel Migrations Guide',
        'slug' => 'zero-downtime-laravel-migrations-guide',
        'content' => '<h2>Safe Schema Upgrades</h2><p>Always check column existence before adding columns.</p>',
        'meta_description' => 'How to run additive Laravel database migrations safely.',
        'status' => 'published',
        'published_at' => now(),
    ]);
    $post->categories()->attach($category->id);

    return compact('user', 'service', 'video', 'project', 'category', 'post');
}

function extractSchemaTypes(string $html): array
{
    preg_match_all('/<script type="application\/ld\+json">(.*?)<\/script>/s', $html, $matches);
    $types = [];
    foreach ($matches[1] as $jsonRaw) {
        $decoded = json_decode($jsonRaw, true);
        expect($decoded)->toBeArray();
        if (isset($decoded['@type'])) {
            $types[] = $decoded['@type'];
        }
        if (isset($decoded['@graph']) && is_array($decoded['@graph'])) {
            foreach ($decoded['@graph'] as $node) {
                if (isset($node['@type'])) {
                    $types[] = $node['@type'];
                }
            }
        }
    }

    return $types;
}

test('all public pages render cleanly with lagcy design and zero tailwind cdn', function () {
    $fx = seedLagcyFixtures();

    $urls = [
        '/',
        '/services',
        '/services/' . $fx['service']->slug,
        '/' . $fx['service']->slug,
        '/videos',
        '/videos?cat=' . $fx['service']->id,
        '/videos/' . $fx['video']->slug,
        '/project',
        '/project/' . $fx['project']->slug,
        '/blog',
        '/blog?q=Laravel',
        '/blog/' . $fx['post']->slug,
        '/category/' . $fx['category']->slug,
        '/about',
        '/contact',
        '/terms',
        '/privacy',
    ];

    foreach ($urls as $url) {
        $response = $this->get($url);
        $response->assertStatus(200);
        $response->assertSee('lagcy-theme.css', false);
        $response->assertDontSee('cdn.tailwindcss.com', false);
    }

    $this->get('/non-existent-url-check-404')
        ->assertStatus(404)
        ->assertSee('Page Not Found')
        ->assertDontSee('cdn.tailwindcss.com', false);
});

test('structured json-ld schema renders validly for services, videos, projects, and blog posts', function () {
    $fx = seedLagcyFixtures();

    $serviceTypes = extractSchemaTypes($this->get('/' . $fx['service']->slug)->assertOk()->getContent());
    expect($serviceTypes)->toContain('Service', 'BreadcrumbList');

    $videoTypes = extractSchemaTypes($this->get('/videos/' . $fx['video']->slug)->assertOk()->getContent());
    expect($videoTypes)->toContain('VideoObject', 'BreadcrumbList');

    $projectTypes = extractSchemaTypes($this->get('/project/' . $fx['project']->slug)->assertOk()->getContent());
    expect($projectTypes)->toContain('SoftwareApplication', 'BreadcrumbList');

    $postTypes = extractSchemaTypes($this->get('/blog/' . $fx['post']->slug)->assertOk()->getContent());
    expect($postTypes)->toContain('BlogPosting', 'BreadcrumbList');
});

test('legacy _lagcy and plural urls redirect with 301 without broken links', function () {
    $fx = seedLagcyFixtures();

    $this->get('/projects')
        ->assertStatus(301)
        ->assertRedirect('/project');

    $this->get('/projects/' . $fx['project']->slug)
        ->assertStatus(301)
        ->assertRedirect(route('project.show', ['slug' => $fx['project']->slug]));

    $this->get('/services.php?cat=SaaS')
        ->assertStatus(301)
        ->assertRedirect('/services?cat=SaaS');

    $this->get('/contact.php')
        ->assertStatus(301)
        ->assertRedirect('/contact');
});

test('contact endpoint supports ajax json and form submission with phone and nullable subject', function () {
    seedLagcyFixtures();

    $this->postJson('/contact-handler.php', [
        'name' => 'Ravi Kumar',
        'email' => 'ravi@example.com',
        'phone' => '+91 9876543210',
        'message' => 'Need a custom SaaS billing dashboard built in Laravel.',
    ])->assertOk()->assertJson(['success' => true]);

    $this->post('/contact', [
        'name' => 'Priya Verma',
        'email' => 'priya@example.com',
        'phone' => '9123456789',
        'subject' => 'Web Portal Inquiry',
        'message' => 'Looking for a fast business website with local SEO.',
    ])->assertRedirect();

    expect(Contact::count())->toBe(2);
    expect(Contact::where('email', 'ravi@example.com')->first()->phone)->toBe('+91 9876543210');
});

test('seo sitemaps, rss feed, and ai discovery endpoints return expected responses', function () {
    seedLagcyFixtures();

    foreach ([
        '/sitemap.xml',
        '/sitemap-categories.xml',
        '/sitemap-projects.xml',
        '/sitemap-blogs.xml',
        '/sitemap-images.xml',
        '/sitemap-videos.xml',
        '/sitemap-local.xml',
        '/feed.xml',
        '/rss.xml',
    ] as $xmlUrl) {
        $res = $this->get($xmlUrl)->assertOk();
        expect($res->headers->get('Content-Type'))->toContain('xml');
    }

    $this->get('/llms.txt')
        ->assertOk()
        ->assertSee('AmanProjects')
        ->assertSee('SaaS Development');

    $this->get('/llms-full.txt')
        ->assertOk()
        ->assertSee('Multi-Tenant SaaS Architecture Walkthrough')
        ->assertSee('Saharsa FinTech Portal');
});

test('authenticated admin can create, update, and delete videos', function () {
    $fx = seedLagcyFixtures();

    $this->actingAs($fx['user']);

    $this->get('/admin/videos')->assertOk();

    $this->post('/admin/videos', [
        'service_id' => $fx['service']->id,
        'title' => 'New Admin Tutorial',
        'youtube_id' => 'https://www.youtube.com/watch?v=9bZkp7q19f0',
        'description' => 'Tutorial added from admin panel.',
        'duration' => '08:15',
        'is_featured' => '1',
        'is_active' => '1',
        'sort_order' => 2,
    ])->assertRedirect(route('admin.videos.index'))
      ->assertSessionHasNoErrors();

    $created = Video::where('youtube_id', '9bZkp7q19f0')->first();
    expect($created)->not->toBeNull();

    $this->put('/admin/videos/' . $created->id, [
        'service_id' => $fx['service']->id,
        'title' => 'Updated Admin Tutorial',
        'youtube_id' => '9bZkp7q19f0',
        'duration' => '09:00',
        'is_active' => '1',
        'sort_order' => 3,
    ])->assertRedirect(route('admin.videos.index'))
      ->assertSessionHasNoErrors();

    expect($created->fresh()->title)->toBe('Updated Admin Tutorial');

    $this->delete('/admin/videos/' . $created->id)
        ->assertRedirect(route('admin.videos.index'));

    expect(Video::find($created->id))->toBeNull();
});

test('developer api integration docs render all 11 endpoints with php, js, axios, and python snippets', function () {
    seedLagcyFixtures();

    $catalogEndpoints = \App\Support\ApiDocsCatalog::endpoints();
    expect(count($catalogEndpoints))->toBe(11);

    $response = $this->get('/api-docs')->assertOk();
    $response->assertSee('lagcy-theme.css', false);
    $response->assertSee('/api/v1/auth/token', false);
    $response->assertSee('/api/v1/auth/me', false);
    $response->assertSee('/api/v1/auth/revoke', false);
    $response->assertSee('/api/v1/services', false);
    $response->assertSee('/api/v1/leads/sync', false);
    $response->assertSee('/api/v1/leads/{id}/proposals', false);
    $response->assertSee('/api/v1/leads/{id}/opt-out', false);
    $response->assertSee('AmanProjectsClient', false);
    $response->assertSee('curl_init(', false);
    $response->assertSee('await fetch(', false);
    $response->assertSee('axios.create(', false);
    $response->assertSee('import requests', false);
});

test('admin api tokens page renders copy-paste quick integration snippets', function () {
    $fx = seedLagcyFixtures();

    $this->actingAs($fx['user'])
        ->get('/admin/api-tokens')
        ->assertOk()
        ->assertSee('AmanProjectsClient.php', false)
        ->assertSee('amanprojects-client.js', false)
        ->assertSee('amanprojects-axios.js', false)
        ->assertSee('amanprojects_client.py', false);
});
