<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Album;
use App\Models\Plan;
use App\Models\Post;
use App\Models\ProcessStep;
use App\Models\Project;
use App\Models\Service;
use App\Models\Skill;
use App\Models\SocialLink;
use App\Models\Stat;
use App\Models\Testimonial;
use App\Models\Video;
use App\Models\WhyChooseUs;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AdminHubApiController extends Controller
{
    public function tokensIndex(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user->isAdmin() && !$user->hasPermission('api_tokens.manage')) {
            abort(403, 'Missing permission: api_tokens.manage');
        }

        $currentId = $user->currentAccessToken()?->id;
        $tokens = $user->tokens()->latest('id')->get()->map(fn ($t) => [
            'id'           => $t->id,
            'name'         => $t->name,
            'last_used_at' => $t->last_used_at?->format('M d, Y h:i A'),
            'created_at'   => $t->created_at?->format('M d, Y h:i A'),
            'is_current'   => $currentId !== null && $t->id === $currentId,
        ])->values();

        return response()->json([
            'status' => 'success',
            'data'   => $tokens,
        ]);
    }

    public function tokensStore(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user->isAdmin() && !$user->hasPermission('api_tokens.manage')) {
            abort(403, 'Missing permission: api_tokens.manage');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:100',
        ]);

        $token = $user->createToken($validated['name'], ['leads:sync', 'leads:validate', 'leads:read']);

        return response()->json([
            'status'  => 'success',
            'message' => 'API Token generated.',
            'data'    => [
                'id'               => $token->accessToken->id,
                'name'             => $validated['name'],
                'plain_text_token' => $token->plainTextToken,
            ],
        ], 201);
    }

    public function tokensDestroy(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        if (!$user->isAdmin() && !$user->hasPermission('api_tokens.manage')) {
            abort(403, 'Missing permission: api_tokens.manage');
        }

        $token = $user->tokens()->findOrFail($id);
        $token->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Token revoked.',
        ]);
    }

    public function contentSummary(Request $request): JsonResponse
    {
        $items = [
            ['label' => 'Projects',      'count' => Project::count(),     'icon' => 'briefcase'],
            ['label' => 'Blog Posts',    'count' => Post::count(),        'icon' => 'article'],
            ['label' => 'Services',      'count' => Service::count(),     'icon' => 'layers'],
            ['label' => 'Pricing Plans', 'count' => Plan::count(),        'icon' => 'price'],
            ['label' => 'Testimonials',  'count' => Testimonial::count(), 'icon' => 'star'],
            ['label' => 'Videos',        'count' => Video::count(),       'icon' => 'video'],
            ['label' => 'Skills',        'count' => Skill::count(),       'icon' => 'code'],
            ['label' => 'Albums',        'count' => Album::count(),       'icon' => 'gallery'],
            ['label' => 'Stats',         'count' => Stat::count(),        'icon' => 'chart'],
            ['label' => 'Process Steps', 'count' => ProcessStep::count(), 'icon' => 'steps'],
            ['label' => 'Why Choose Us', 'count' => WhyChooseUs::count(), 'icon' => 'shield'],
            ['label' => 'Social Links',  'count' => SocialLink::count(),  'icon' => 'link'],
        ];

        return response()->json([
            'status' => 'success',
            'data'   => $items,
        ]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'name'     => 'required|string|max:120',
            'phone'    => 'nullable|string|max:30',
            'password' => 'nullable|string|min:6',
        ]);

        $data = ['name' => $validated['name']];
        if (array_key_exists('phone', $validated)) {
            $data['phone'] = $validated['phone'];
        }
        if (!empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }
        $user->update($data);

        return response()->json([
            'status'  => 'success',
            'message' => 'Profile updated.',
            'data'    => [
                'id'    => $user->id,
                'name'  => $user->name,
                'email' => $user->email,
                'phone' => $user->phone ?? '',
            ],
        ]);
    }
}
