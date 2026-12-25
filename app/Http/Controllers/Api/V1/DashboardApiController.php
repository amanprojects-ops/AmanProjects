<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Album;
use App\Models\Contact;
use App\Models\Lead;
use App\Models\LeadCallSchedule;
use App\Models\Plan;
use App\Models\Post;
use App\Models\Project;
use App\Models\Service;
use App\Models\Skill;
use App\Models\Testimonial;
use App\Models\User;
use App\Models\Video;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class DashboardApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $canViewAllLeads = $user->isAdmin() || $user->hasPermission('leads.view_all');
        $canViewAllCalls = $user->isAdmin() || $user->hasPermission('calls.view_all');
        $canManageContacts = $user->isAdmin() || $user->hasPermission('contacts.manage');

        $leadQuery = Lead::active();
        if (!$canViewAllLeads) {
            $leadQuery->where('assigned_user_id', $user->id);
        }

        $totalLeads = (clone $leadQuery)->count();
        $hotOpportunities = (clone $leadQuery)
            ->where(fn ($q) => $q->whereNull('website')->orWhere('website', ''))
            ->whereNotNull('primary_phone')->where('primary_phone', '!=', '')
            ->count();
        $auditedLeads = (clone $leadQuery)->has('latestAnalysis')->count();
        $newLeads = (clone $leadQuery)->where('status', 'new')->count();

        $callStats = [
            'overdue' => 0,
            'today' => 0,
            'tomorrow' => 0,
            'upcoming' => 0,
            'completed_today' => 0,
        ];
        $dueReminders = [];

        if (Schema::hasTable('lead_call_schedules')) {
            $baseCall = LeadCallSchedule::with('lead:id,business_name,primary_phone,assigned_user_id')
                ->whereHas('lead', fn ($q) => $q->whereNull('deleted_at'));
            if (!$canViewAllCalls) {
                $baseCall->where(function ($sub) use ($user) {
                    $sub->where('user_id', $user->id)
                        ->orWhereHas('lead', fn ($lq) => $lq->where('assigned_user_id', $user->id));
                });
            }

            $callStats = [
                'overdue' => (clone $baseCall)->overdue()->count(),
                'today' => (clone $baseCall)->pending()->whereDate('scheduled_date', today())->count(),
                'tomorrow' => (clone $baseCall)->pending()->whereDate('scheduled_date', today()->addDay())->count(),
                'upcoming' => (clone $baseCall)->pending()->whereDate('scheduled_date', '>', today())->count(),
                'completed_today' => (clone $baseCall)->where('status', 'completed')->whereDate('completed_at', today())->count(),
            ];

            $dueReminders = (clone $baseCall)
                ->pending()
                ->whereDate('scheduled_date', '<=', today())
                ->orderBy('scheduled_at')
                ->limit(6)
                ->get()
                ->map(fn (LeadCallSchedule $s) => [
                    'id'            => $s->id,
                    'lead_id'       => $s->lead_id,
                    'business_name' => $s->lead?->business_name ?? 'Lead',
                    'phone'         => $s->lead?->primary_phone ?? '',
                    'whatsapp_url'  => $s->whatsapp_url,
                    'scheduled_date'=> $s->scheduled_date?->format('Y-m-d'),
                    'scheduled_time'=> $s->formatted_time,
                    'scheduled_at'  => $s->scheduled_at?->format('M d, h:i A'),
                    'is_overdue'    => $s->is_overdue,
                    'priority'      => $s->priority,
                    'call_type'     => $s->call_type,
                    'notes'         => $s->notes ?? '',
                ])
                ->values();
        }

        $unreadContacts = $canManageContacts ? Contact::where('read', false)->count() : 0;
        $recentContacts = $canManageContacts
            ? Contact::latest()->limit(5)->get(['id', 'name', 'email', 'phone', 'subject', 'message', 'read', 'replied_at', 'created_at'])
            : [];

        $recentLeads = (clone $leadQuery)
            ->with(['latestAnalysis:id,lead_id,overall_score', 'assignedUser:id,name'])
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(fn (Lead $lead) => [
                'id'            => $lead->id,
                'business_name' => $lead->business_name,
                'category'      => $lead->category,
                'status'        => $lead->status,
                'primary_phone' => $lead->primary_phone,
                'rating'        => (float) $lead->rating,
                'review_count'  => (int) $lead->review_count,
                'website'       => $lead->website,
                'overall_score' => $lead->latestAnalysis?->overall_score,
                'assigned_name' => $lead->assignedUser?->name,
            ]);

        return response()->json([
            'status' => 'success',
            'data'   => [
                'kpis' => [
                    'total_leads'       => $totalLeads,
                    'new_leads'         => $newLeads,
                    'hot_opportunities' => $hotOpportunities,
                    'audited_leads'     => $auditedLeads,
                    'overdue_calls'     => $callStats['overdue'],
                    'today_calls'       => $callStats['today'],
                    'upcoming_calls'    => $callStats['upcoming'],
                    'completed_today'   => $callStats['completed_today'],
                    'unread_contacts'   => $unreadContacts,
                    'team_users'        => ($user->isAdmin() || $user->hasPermission('users.manage')) ? User::count() : null,
                    'projects'          => Project::count(),
                    'posts'             => Post::count(),
                    'services'          => Service::count(),
                ],
                'call_stats'      => $callStats,
                'due_reminders'   => $dueReminders,
                'recent_leads'    => $recentLeads,
                'recent_contacts' => $recentContacts,
                'content_counts'  => [
                    'projects'     => Project::count(),
                    'posts'        => Post::count(),
                    'services'     => Service::count(),
                    'plans'        => Plan::count(),
                    'testimonials' => Testimonial::count(),
                    'videos'       => Video::count(),
                    'skills'       => Skill::count(),
                    'albums'       => Album::count(),
                ],
            ],
        ]);
    }
}
