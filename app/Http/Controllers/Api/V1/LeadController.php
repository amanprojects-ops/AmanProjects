<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\SyncLeadRequest;
use App\Models\IntegrationLog;
use App\Models\Lead;
use App\Models\LeadCallLog;
use App\Models\LeadContact;
use App\Models\LeadOptOut;
use App\Models\LeadSocialProfile;
use App\Models\Proposal;
use App\Models\Setting;
use App\Models\SyncBatch;
use App\Models\User;
use App\Services\LeadValidationService;
use App\Services\OpportunityAnalysisEngine;
use App\Services\ProposalGenerator;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Database\UniqueConstraintViolationException;
use Symfony\Component\HttpFoundation\Response;

class LeadController extends Controller
{
    public function __construct(
        protected LeadValidationService $validator,
        protected OpportunityAnalysisEngine $analysisEngine,
        protected ProposalGenerator $proposalGenerator
    ) {}

    /**
     * Idempotent Lead Sync Endpoint (Rule 5, 6, 7)
     */
    public function sync(SyncLeadRequest $request): JsonResponse
    {
        $idempotencyKey = $request->header('X-Idempotency-Key') ?: Str::uuid()->toString();
        $payload = $request->all();
        $payloadHash = hash('sha256', json_encode($payload));
        $user = $request->user();

        // 1. Check existing batch by Idempotency Key (Rule 6)
        $meta = $payload['batch_metadata'] ?? [];
        $existingBatch = SyncBatch::where('idempotency_key', $idempotencyKey)->first();
        $batch = null;

        if ($existingBatch) {
            if ($existingBatch->status === 'completed' && !empty($existingBatch->response_cache)) {
                if ($existingBatch->payload_hash === $payloadHash) {
                    return response()->json($existingBatch->response_cache);
                }

                return response()->json([
                    'status'     => 'error',
                    'error_code' => 'IDEMPOTENCY_CONFLICT',
                    'message'    => 'This X-Idempotency-Key was already completed with a different payload.',
                ], 409);
            }

            if ($existingBatch->status === 'processing') {
                return response()->json([
                    'status'     => 'error',
                    'error_code' => 'SYNC_IN_PROGRESS',
                    'message'    => 'A sync batch with this X-Idempotency-Key is currently processing. Please retry shortly.',
                ], 409);
            }

            // Previous attempt failed before completing — safely reuse the existing batch record
            $existingBatch->update([
                'user_id'          => $user?->id,
                'payload_hash'     => $payloadHash,
                'client_name'      => $meta['client_name'] ?? 'LeadHarvest',
                'client_version'   => $meta['client_version'] ?? '1.9.1',
                'total_records'    => count($payload['leads']),
                'inserted_records' => 0,
                'updated_records'  => 0,
                'skipped_records'  => 0,
                'failed_records'   => 0,
                'status'           => 'processing',
                'response_cache'   => null,
            ]);
            $batch = $existingBatch;
        } else {
            // 2. Initialize Sync Batch (guard against concurrent duplicate key race)
            try {
                $batch = SyncBatch::create([
                    'user_id'         => $user?->id,
                    'idempotency_key' => $idempotencyKey,
                    'payload_hash'    => $payloadHash,
                    'client_name'     => $meta['client_name'] ?? 'LeadHarvest',
                    'client_version'  => $meta['client_version'] ?? '1.9.1',
                    'total_records'   => count($payload['leads']),
                    'status'          => 'processing',
                ]);
            } catch (UniqueConstraintViolationException $e) {
                return response()->json([
                    'status'     => 'error',
                    'error_code' => 'SYNC_IN_PROGRESS',
                    'message'    => 'Duplicate sync request detected for this X-Idempotency-Key. Please retry with a new key.',
                ], 409);
            }
        }

        // Safely parse ISO8601 captured_at into Carbon for MySQL strict mode
        $capturedAt = now();
        if (!empty($meta['captured_at'])) {
            try {
                $capturedAt = Carbon::parse($meta['captured_at']);
            } catch (\Throwable $e) {
                $capturedAt = now();
            }
        }

        $inserted = 0;
        $updated = 0;
        $skipped = 0;
        $failed = 0;
        $results = [];

        DB::beginTransaction();
        try {
            foreach ($payload['leads'] as $item) {
                $businessName = trim($item['business_name']);
                $website = trim($item['website'] ?? '');
                $phone = trim($item['primary_phone'] ?? '');
                $email = trim($item['primary_email'] ?? '');
                $placeId = !empty($item['google_place_id']) ? trim($item['google_place_id']) : null;

                $domain = '';
                if (!empty($website)) {
                    $parsed = parse_url($website, PHP_URL_HOST);
                    $domain = strtolower(preg_replace('/^www\./i', '', $parsed ?: $website));
                }

                // Check permanent opt-out / deleted-lead blocklist (Rule 15 + anti-zombie re-sync)
                if (LeadOptOut::isBlacklisted($email, $domain, $phone, $placeId, $businessName, $item['address'] ?? null)) {
                    $skipped++;
                    $results[] = [
                        'business_name'   => $businessName,
                        'google_place_id' => $placeId,
                        'address'         => $item['address'] ?? null,
                        'action'          => 'skipped_blocked',
                        'message'         => 'Lead was previously deleted, opted-out, or blocked.',
                    ];
                    continue;
                }

                // Deduplication query (include soft-deleted leads so UNIQUE google_place_id never fails)
                $existingLead = null;
                if (!empty($placeId)) {
                    $existingLead = Lead::withTrashed()->where('google_place_id', $placeId)->first();
                }
                if ($existingLead && $existingLead->trashed()) {
                    LeadOptOut::blockLead($existingLead, 'Archived lead skipped on re-sync', $request->ip());
                    $skipped++;
                    $results[] = [
                        'lead_id'         => $existingLead->id,
                        'business_name'   => $businessName,
                        'google_place_id' => $placeId,
                        'address'         => $item['address'] ?? null,
                        'action'          => 'skipped_archived',
                        'message'         => 'Lead was previously archived in admin panel.',
                    ];
                    continue;
                }
                if (!$existingLead && !empty($domain) && !empty($phone)) {
                    $cleanPhone = preg_replace('/[^\d+]/', '', $phone);
                    $existingLead = Lead::withTrashed()->where('normalized_domain', $domain)
                        ->where('primary_phone', 'like', "%{$cleanPhone}%")
                        ->first();
                }
                // Fallback match for no-phone/no-email leads (e.g. Govt schools/colleges)
                if (!$existingLead && $businessName !== '') {
                    $existingQuery = Lead::withTrashed()->whereRaw('LOWER(business_name) = ?', [strtolower($businessName)]);
                    if (!empty($item['address'])) {
                        $addrPrefix = mb_substr(trim((string) $item['address']), 0, 30);
                        $existingQuery->where('address', 'like', "{$addrPrefix}%");
                    }
                    $existingLead = $existingQuery->first();
                    if ($existingLead && $existingLead->trashed()) {
                        $skipped++;
                        $results[] = [
                            'lead_id'         => $existingLead->id,
                            'business_name'   => $businessName,
                            'google_place_id' => $placeId,
                            'address'         => $item['address'] ?? null,
                            'action'          => 'skipped_archived',
                            'message'         => 'Lead was previously archived in admin panel.',
                        ];
                        continue;
                    }
                }

                // Never revive or overwrite leads already marked Work Done / Not Interested / Do Not Contact
                if ($existingLead && in_array($existingLead->status, ['won', 'lost', 'disqualified'], true)) {
                    $skipped++;
                    $results[] = [
                        'lead_id'         => $existingLead->id,
                        'business_name'   => $existingLead->business_name,
                        'google_place_id' => $placeId,
                        'address'         => $item['address'] ?? null,
                        'action'          => 'skipped_closed',
                        'message'         => "Lead marked {$existingLead->status} — preserved without overwriting.",
                    ];
                    continue;
                }

                if ($existingLead) {
                    // Enrich missing fields and update fresh rating/review metadata
                    $updates = [
                        'rating'       => $item['rating'] ?? $existingLead->rating,
                        'review_count' => $item['review_count'] ?? $existingLead->review_count,
                        'address'      => $existingLead->address ?: ($item['address'] ?? null),
                        'category'     => $existingLead->category ?: ($item['category'] ?? null),
                        'website'      => $existingLead->website ?: ($website ?: null),
                        'normalized_domain' => $existingLead->normalized_domain ?: ($domain ?: null),
                        'primary_phone' => $existingLead->primary_phone ?: ($phone ?: null),
                        'primary_email' => $existingLead->primary_email ?: ($email ?: null),
                    ];
                    $existingLead->update($updates);

                    // Also append any newly discovered contacts & social profiles safely
                    if (!empty($item['contacts']) && is_array($item['contacts'])) {
                        foreach ($item['contacts'] as $c) {
                            $cType = $c['type'];
                            $cVal = trim($c['value']);
                            $normVal = $cType === 'email' ? strtolower($cVal) : preg_replace('/[^\d+]/', '', $cVal);
                            $valRes = ($cType === 'email')
                                ? $this->validator->validateEmail($cVal, false)
                                : $this->validator->validatePhone($cVal);

                            LeadContact::firstOrCreate([
                                'lead_id'          => $existingLead->id,
                                'type'             => $cType,
                                'normalized_value' => $normVal,
                            ], [
                                'value'              => $cVal,
                                'is_primary'         => !empty($c['is_primary']),
                                'is_offline_valid'   => $valRes['overall_valid'] ?? false,
                                'validation_details' => $valRes,
                            ]);
                        }
                    }

                    if (!empty($item['social_profiles']) && is_array($item['social_profiles'])) {
                        foreach ($item['social_profiles'] as $sp) {
                            LeadSocialProfile::firstOrCreate([
                                'lead_id'  => $existingLead->id,
                                'platform' => $sp['platform'],
                            ], [
                                'profile_url' => $sp['profile_url'],
                            ]);
                        }
                    }

                    $updated++;
                    $results[] = [
                        'lead_id'       => $existingLead->id,
                        'business_name' => $existingLead->business_name,
                        'action'        => 'updated',
                    ];
                    continue;
                }

                // Create New Lead
                $lead = Lead::create([
                    'business_name'     => $businessName,
                    'category'          => $item['category'] ?? null,
                    'website'           => $website ?: null,
                    'normalized_domain' => $domain ?: null,
                    'primary_phone'     => $phone ?: null,
                    'primary_email'     => $email ?: null,
                    'address'           => $item['address'] ?? null,
                    'latitude'          => $item['latitude'] ?? null,
                    'longitude'         => $item['longitude'] ?? null,
                    'google_place_id'   => $placeId,
                    'google_cid'        => $item['google_cid'] ?? null,
                    'rating'            => $item['rating'] ?? 0.00,
                    'review_count'      => $item['review_count'] ?? 0,
                    'provenance_source' => $item['provenance_source'] ?? 'extension_assisted',
                    'provenance_url'    => $item['provenance_url'] ?? null,
                    'captured_at'       => $capturedAt,
                    'assigned_user_id'  => $user?->id,
                ]);

                // Store Contacts
                if (!empty($item['contacts']) && is_array($item['contacts'])) {
                    foreach ($item['contacts'] as $c) {
                        $cType = $c['type'];
                        $cVal = trim($c['value']);
                        $normVal = $cType === 'email' ? strtolower($cVal) : preg_replace('/[^\d+]/', '', $cVal);

                        // Validate offline
                        $valRes = ($cType === 'email')
                            ? $this->validator->validateEmail($cVal, false)
                            : $this->validator->validatePhone($cVal);

                        LeadContact::firstOrCreate([
                            'lead_id'          => $lead->id,
                            'type'             => $cType,
                            'normalized_value' => $normVal,
                        ], [
                            'value'              => $cVal,
                            'is_primary'         => !empty($c['is_primary']),
                            'is_offline_valid'   => $valRes['overall_valid'] ?? false,
                            'validation_details' => $valRes,
                        ]);
                    }
                }

                // Store Social Profiles
                if (!empty($item['social_profiles']) && is_array($item['social_profiles'])) {
                    foreach ($item['social_profiles'] as $sp) {
                        LeadSocialProfile::firstOrCreate([
                            'lead_id'  => $lead->id,
                            'platform' => $sp['platform'],
                        ], [
                            'profile_url' => $sp['profile_url'],
                        ]);
                    }
                }

                $inserted++;
                $results[] = [
                    'lead_id'       => $lead->id,
                    'business_name' => $lead->business_name,
                    'action'        => 'inserted',
                    'status'        => 'new',
                ];
            }

            $batch->update([
                'status'           => 'completed',
                'inserted_records' => $inserted,
                'updated_records'  => $updated,
                'skipped_records'  => $skipped,
                'failed_records'   => $failed,
            ]);

            DB::commit();

            // Log integration success (Rule 7)
            IntegrationLog::create([
                'sync_batch_id' => $batch->id,
                'event'         => 'batch_sync_completed',
                'level'         => 'info',
                'message'       => "Batch synced {$inserted} inserted, {$updated} updated, {$skipped} skipped.",
            ]);

            $responsePayload = [
                'status' => 'success',
                'data'   => [
                    'sync_batch_id'   => $batch->id,
                    'idempotency_key' => $idempotencyKey,
                    'summary'         => [
                        'total'     => count($payload['leads']),
                        'inserted'  => $inserted,
                        'updated'   => $updated,
                        'skipped'   => $skipped,
                        'failed'    => $failed,
                    ],
                    'results'         => $results,
                ],
            ];

            // Cache response for idempotent replays
            $batch->update(['response_cache' => $responsePayload]);

            return response()->json($responsePayload);
        } catch (\Throwable $e) {
            DB::rollBack();

            $batch->update(['status' => 'failed']);

            IntegrationLog::create([
                'sync_batch_id' => $batch->id,
                'event'         => 'batch_sync_failed',
                'level'         => 'error',
                'message'       => $e->getMessage(),
                'error_code'    => 'SYNC_TRANSACTION_FAILED',
            ]);

            return response()->json([
                'status'     => 'error',
                'error_code' => 'SYNC_FAILED',
                'message'    => 'An error occurred while processing lead synchronization: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * List leads with smart filters, RBAC scoping, searching, and pagination
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $canViewAll = $user->isAdmin() || $user->hasPermission('leads.view_all');
        $canAssign = $user->isAdmin() || $user->hasPermission('leads.assign');
        $canDelete = $user->isAdmin() || $user->hasPermission('leads.delete');

        $relations = ['latestAnalysis', 'proposals', 'contacts', 'socialProfiles', 'assignedUser:id,name'];
        if (Schema::hasTable('lead_call_schedules')) {
            $relations[] = 'nextCallSchedule';
        }

        $baseScope = Lead::active();
        if (!$canViewAll) {
            $baseScope->where('assigned_user_id', $user->id);
        }

        $query = Lead::with($relations)->active();
        if (!$canViewAll) {
            $query->where('assigned_user_id', $user->id);
        }

        if ($canViewAll && $request->filled('assigned_to')) {
            if ($request->assigned_to === 'unassigned') {
                $query->whereNull('assigned_user_id');
            } else {
                $query->where('assigned_user_id', (int) $request->assigned_to);
            }
        }

        $quickGroup = $request->get('quick_group', 'all');
        $closedStatuses = ['won', 'lost', 'disqualified'];
        $hasLabelCols = Schema::hasColumn('leads', 'crm_label');

        if ($quickGroup === 'all_incl_closed') {
            // Show every lead (active + closed + DNC) so marked leads are never hidden/lost
        } elseif ($quickGroup === 'stage_new') {
            if ($hasLabelCols) {
                $query->where(function ($q) {
                    $q->whereIn('crm_label', ['new_unseen', 'viewed_not_called'])
                      ->orWhere(function ($s) {
                          $s->whereNull('crm_label')->where('status', 'new');
                      });
                });
            } else {
                $query->where('status', 'new');
            }
        } elseif ($quickGroup === 'stage_active') {
            if ($hasLabelCols) {
                $query->where(function ($q) {
                    $q->whereIn('crm_label', ['called_talked', 'callback_scheduled', 'on_hold', 'no_answer', 'interested'])
                      ->orWhere(function ($s) {
                          $s->whereNull('crm_label')->whereIn('status', ['analyzed', 'verified', 'contacted', 'proposal_sent']);
                      });
                });
            } else {
                $query->whereIn('status', ['analyzed', 'verified', 'contacted', 'proposal_sent']);
            }
        } elseif ($quickGroup === 'stage_won') {
            $query->where(function ($q) use ($hasLabelCols) {
                $q->where('status', 'won');
                if ($hasLabelCols) {
                    $q->orWhere('crm_label', 'work_done');
                }
            });
        } elseif ($quickGroup === 'stage_dead') {
            $query->where(function ($q) use ($hasLabelCols) {
                $q->whereIn('status', ['lost', 'disqualified']);
                if ($hasLabelCols) {
                    $q->orWhereIn('crm_label', ['not_interested', 'dnc']);
                }
            });
        } elseif ($quickGroup === 'closed_dnc') {
            $query->whereIn('status', $closedStatuses);
        } elseif ($quickGroup === 'do_not_contact') {
            $query->where('status', 'disqualified');
        } elseif ($quickGroup === 'won') {
            $query->where('status', 'won');
        } elseif ($quickGroup === 'lost') {
            $query->where('status', 'lost');
        } elseif ($hasLabelCols && str_starts_with($quickGroup, 'label_')) {
            $labelMap = [
                'label_new_unseen' => 'new_unseen',
                'label_viewed'     => 'viewed_not_called',
                'label_called'     => 'called_talked',
                'label_callback'   => 'callback_scheduled',
                'label_on_hold'    => 'on_hold',
                'label_no_answer'  => 'no_answer',
                'label_interested' => 'interested',
            ];
            if (isset($labelMap[$quickGroup])) {
                $query->where('crm_label', $labelMap[$quickGroup]);
            }
        } else {
            // Default active working queue hides Work Done / Not Interested / DNC unless explicitly filtered by status
            if (!$request->filled('status')) {
                $query->whereNotIn('status', $closedStatuses);
            }
            if ($quickGroup === 'hot_opportunity') {
                $query->where(fn ($w) => $w->whereNull('website')->orWhere('website', ''))
                      ->whereNotNull('primary_phone')->where('primary_phone', '!=', '');
            } elseif ($quickGroup === 'in_mobile') {
                $this->applyIndianMobileScope($query, true);
            } elseif ($quickGroup === 'no_mobile') {
                $this->applyIndianMobileScope($query, false);
            } elseif ($quickGroup === 'no_email') {
                $query->where(fn ($q) => $q->whereNull('primary_email')->orWhere('primary_email', ''));
            } elseif ($quickGroup === 'no_website') {
                $query->where(fn ($q) => $q->whereNull('website')->orWhere('website', ''));
            } elseif ($quickGroup === 'audited') {
                $query->has('latestAnalysis');
            } elseif ($quickGroup === 'not_audited') {
                $query->doesntHave('latestAnalysis');
            }
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('category')) {
            $query->where('category', 'like', "%{$request->category}%");
        }

        if ($request->filled('search')) {
            $term = trim($request->search);
            $query->where(function ($q) use ($term) {
                $q->where('business_name', 'like', "%{$term}%")
                  ->orWhere('primary_phone', 'like', "%{$term}%")
                  ->orWhere('primary_email', 'like', "%{$term}%")
                  ->orWhere('website', 'like', "%{$term}%")
                  ->orWhere('address', 'like', "%{$term}%")
                  ->orWhere('category', 'like', "%{$term}%");
            });
        }

        switch ($request->get('sort', 'newest')) {
            case 'oldest':
                $query->oldest('id');
                break;
            case 'rating_desc':
                $query->orderByDesc('rating')->orderByDesc('review_count');
                break;
            case 'reviews_desc':
                $query->orderByDesc('review_count')->orderByDesc('rating');
                break;
            case 'name_asc':
                $query->orderBy('business_name');
                break;
            default:
                $query->latest('id');
                break;
        }

        $perPage = min(100, max(5, intval($request->get('per_page', 15))));
        $leads = $query->paginate($perPage);

        $leads->getCollection()->transform(function (Lead $lead) {
            $arr = $lead->toArray();
            $arr['is_indian_mobile'] = $this->isIndianMobile($lead->primary_phone)
                || $lead->contacts->contains(fn ($c) => in_array($c->type, ['mobile', 'whatsapp']));
            $arr['whatsapp_url'] = $this->buildWhatsappUrl($lead->primary_phone);
            $arr['maps_url'] = $this->buildGoogleMapsUrl($lead);
            $arr['assigned_name'] = $lead->assignedUser?->name;
            $arr['overall_score'] = $lead->latestAnalysis?->overall_score;
            $arr['next_call_label'] = ($lead->relationLoaded('nextCallSchedule') && $lead->nextCallSchedule)
                ? $lead->nextCallSchedule->scheduled_at?->format('M d, h:i A')
                : null;
            $arr['next_call_overdue'] = ($lead->relationLoaded('nextCallSchedule') && $lead->nextCallSchedule)
                ? (bool) $lead->nextCallSchedule->is_overdue
                : false;
            $arr['crm_label'] = ($lead->crm_label ?? null) ?: Lead::labelForStatus($lead->status ?? 'new');
            $arr['viewed_at'] = $lead->viewed_at?->toIso8601String();
            $arr['last_called_at'] = $lead->last_called_at?->toIso8601String();
            $arr['last_called_label'] = $lead->last_called_at?->format('M d, h:i A');
            $arr['last_call_duration_sec'] = $lead->last_call_duration_sec !== null ? (int) $lead->last_call_duration_sec : null;
            $arr['call_count'] = (int) ($lead->call_count ?? 0);
            $arr['last_remark'] = $lead->last_remark ?? '';
            return $arr;
        });

        $payload = $leads->toArray();
        $payload['permissions'] = [
            'can_view_all' => $canViewAll,
            'can_assign'   => $canAssign,
            'can_delete'   => $canDelete,
        ];
        if ($canAssign) {
            $payload['staff_list'] = User::orderBy('name')->get(['id', 'name', 'email']);
        }
        $payload['summary_counts'] = [
            'total'   => (clone $baseScope)->count(),
            'hot'     => (clone $baseScope)->where(fn ($w) => $w->whereNull('website')->orWhere('website', ''))->whereNotNull('primary_phone')->where('primary_phone', '!=', '')->count(),
            'audited' => (clone $baseScope)->has('latestAnalysis')->count(),
        ];

        return response()->json([
            'status' => 'success',
            'data'   => $payload,
        ]);
    }

    /**
     * Retrieve single lead dossier
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $relations = [
            'contacts',
            'socialProfiles',
            'opportunityAnalyses',
            'latestAnalysis',
            'proposals.items',
            'proposals.approver:id,name',
            'assignedUser:id,name,email',
            'integrationLogs',
        ];
        if (Schema::hasTable('lead_call_schedules')) {
            $relations[] = 'callSchedules.user:id,name';
        }
        if (Schema::hasTable('lead_call_logs')) {
            $relations[] = 'callLogs.user:id,name';
        }

        $lead = Lead::with($relations)->findOrFail($id);
        $this->authorizeLeadView($request, $lead);

        $data = $lead->toArray();
        $data['whatsapp_url'] = $this->buildWhatsappUrl($lead->primary_phone);
        $data['maps_url'] = $this->buildGoogleMapsUrl($lead);
        $data['is_indian_mobile'] = $this->isIndianMobile($lead->primary_phone)
            || $lead->contacts->contains(fn ($c) => in_array($c->type, ['mobile', 'whatsapp']));
        $data['assigned_name'] = $lead->assignedUser?->name;
        $data['crm_label'] = ($lead->crm_label ?? null) ?: Lead::labelForStatus($lead->status ?? 'new');
        $data['viewed_at'] = $lead->viewed_at?->toIso8601String();
        $data['last_called_at'] = $lead->last_called_at?->toIso8601String();
        $data['last_called_label'] = $lead->last_called_at?->format('M d, Y h:i A');
        $data['last_call_duration_sec'] = $lead->last_call_duration_sec !== null ? (int) $lead->last_call_duration_sec : null;
        $data['call_count'] = (int) ($lead->call_count ?? 0);
        $data['last_remark'] = $lead->last_remark ?? '';

        if ($lead->relationLoaded('callLogs')) {
            $data['call_logs'] = $lead->callLogs->map(fn ($l) => [
                'id'                 => $l->id,
                'direction'          => $l->direction,
                'label'              => $l->label ?? '',
                'started_at'         => $l->started_at?->toIso8601String(),
                'started_at_label'   => ($l->started_at ?: $l->created_at)?->format('M d, Y h:i A'),
                'duration_seconds'   => (int) $l->duration_seconds,
                'duration_formatted' => $l->formatted_duration,
                'remark'             => $l->remark ?? '',
                'next_callback_at'   => $l->next_callback_at?->format('M d, Y h:i A'),
                'user_name'          => $l->user?->name ?? 'Team',
            ])->values();
        } else {
            $data['call_logs'] = [];
        }

        if ($lead->relationLoaded('callSchedules')) {
            $data['call_schedules'] = $lead->callSchedules->map(fn ($s) => [
                'id'                   => $s->id,
                'lead_id'              => $s->lead_id,
                'business_name'        => $lead->business_name,
                'phone'                => $lead->primary_phone ?? '',
                'scheduled_date'       => $s->scheduled_date?->format('Y-m-d'),
                'scheduled_date_label' => $s->formatted_date,
                'scheduled_time'       => $s->scheduled_time ? Carbon::parse($s->scheduled_time)->format('H:i') : '',
                'scheduled_time_label' => $s->formatted_time,
                'scheduled_at_label'   => $s->scheduled_at?->format('M d, Y h:i A'),
                'remind_before_minutes'=> (int) $s->remind_before_minutes,
                'priority'             => $s->priority,
                'call_type'            => $s->call_type,
                'status'               => $s->status,
                'notes'                => $s->notes ?? '',
                'outcome'              => $s->outcome ?? '',
                'is_overdue'           => (bool) $s->is_overdue,
                'assigned_name'        => $s->user?->name ?? '',
            ])->values();
        }

        return response()->json([
            'status' => 'success',
            'data'   => $data,
        ]);
    }

    /**
     * Update lead status / label (with optional remark note; never wipes lead details)
     */
    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $lead = Lead::findOrFail($id);
        $this->authorizeLeadView($request, $lead);

        $validated = $request->validate([
            'status'           => 'nullable|string|in:new,analyzed,verified,contacted,proposal_sent,won,lost,disqualified',
            'crm_label'        => 'nullable|string|in:' . implode(',', Lead::CRM_LABELS),
            'remark'           => 'nullable|string|max:2000',
            'duration_seconds' => 'nullable|integer|min:0|max:86400',
            'direction'        => 'nullable|string|in:outbound,inbound',
        ]);

        if (empty($validated['status']) && empty($validated['crm_label'])) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Please provide a status or label.',
            ], 422);
        }

        $newLabel = $validated['crm_label'] ?? Lead::labelForStatus($validated['status']);
        $newStatus = $validated['status'] ?? Lead::statusForLabel($newLabel);

        $updates = ['status' => $newStatus];
        if (Schema::hasColumn('leads', 'crm_label')) {
            $updates['crm_label'] = $newLabel;
        }
        if (isset($validated['remark']) && Schema::hasColumn('leads', 'last_remark')) {
            $remark = trim($validated['remark']);
            if ($remark !== '') {
                $updates['last_remark'] = $remark;
            }
        }
        $lead->update($updates);

        // Record remark / status change in call log history so details are never lost
        if (!empty($validated['remark']) && Schema::hasTable('lead_call_logs')) {
            LeadCallLog::create([
                'lead_id'          => $lead->id,
                'user_id'          => $request->user()?->id,
                'direction'        => $validated['direction'] ?? 'outbound',
                'label'            => $newLabel,
                'started_at'       => now(),
                'duration_seconds' => (int) ($validated['duration_seconds'] ?? 0),
                'remark'           => trim($validated['remark']),
            ]);
        }

        if ($newStatus === 'disqualified') {
            LeadOptOut::blockLead($lead, trim($validated['remark'] ?? 'Marked Do Not Contact (details preserved)'), $request->ip());
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Lead updated to ' . ucfirst(str_replace('_', ' ', $newLabel)) . '.',
            'data'    => [
                'status'    => $lead->status,
                'crm_label' => $newLabel,
            ],
        ]);
    }

    /**
     * Mark a lead as viewed (first-time unseen leads become viewed_not_called)
     */
    public function markViewed(Request $request, int $id): JsonResponse
    {
        $lead = Lead::findOrFail($id);
        $this->authorizeLeadView($request, $lead);

        if (Schema::hasColumn('leads', 'viewed_at')) {
            $updates = [];
            if (!$lead->viewed_at) {
                $updates['viewed_at'] = now();
            }
            if (Schema::hasColumn('leads', 'crm_label') && (empty($lead->crm_label) || $lead->crm_label === 'new_unseen') && $lead->status === 'new') {
                $updates['crm_label'] = 'viewed_not_called';
            }
            if (!empty($updates)) {
                $lead->update($updates);
            }
        }

        return response()->json([
            'status' => 'success',
            'data'   => [
                'crm_label' => ($lead->crm_label ?? null) ?: Lead::labelForStatus($lead->status ?? 'new'),
                'viewed_at' => $lead->viewed_at?->toIso8601String(),
            ],
        ]);
    }

    /**
     * Store a call log with duration, outcome label, callback time, and remark note.
     */
    public function storeCallLog(Request $request, int $id): JsonResponse
    {
        $lead = Lead::findOrFail($id);
        $this->authorizeLeadView($request, $lead);

        $validated = $request->validate([
            'direction'        => 'nullable|string|in:outbound,inbound',
            'label'            => 'required|string|in:' . implode(',', Lead::CRM_LABELS),
            'duration_seconds' => 'nullable|integer|min:0|max:86400',
            'started_at'       => 'nullable|date',
            'remark'           => 'nullable|string|max:2000',
            'next_callback_at' => 'nullable|date',
        ]);

        $startedAt = !empty($validated['started_at']) ? Carbon::parse($validated['started_at']) : now();
        $duration = (int) ($validated['duration_seconds'] ?? 0);
        $label = $validated['label'];
        $remark = trim($validated['remark'] ?? '');
        $nextCallback = !empty($validated['next_callback_at']) ? Carbon::parse($validated['next_callback_at']) : null;

        $log = null;
        if (Schema::hasTable('lead_call_logs')) {
            $log = LeadCallLog::create([
                'lead_id'          => $lead->id,
                'user_id'          => $request->user()?->id,
                'direction'        => $validated['direction'] ?? 'outbound',
                'label'            => $label,
                'started_at'       => $startedAt,
                'duration_seconds' => $duration,
                'remark'           => $remark !== '' ? $remark : null,
                'next_callback_at' => $nextCallback,
            ]);
        }

        $newStatus = Lead::statusForLabel($label);
        $updates = ['status' => $newStatus];
        if (Schema::hasColumn('leads', 'crm_label')) {
            $updates['crm_label'] = $label;
            $updates['viewed_at'] = $lead->viewed_at ?: now();
            $updates['last_called_at'] = $startedAt;
            $updates['last_call_duration_sec'] = $duration;
            $updates['call_count'] = ((int) ($lead->call_count ?? 0)) + 1;
            if ($remark !== '') {
                $updates['last_remark'] = $remark;
            }
        }
        $lead->update($updates);

        if ($label === 'dnc') {
            LeadOptOut::blockLead($lead, $remark !== '' ? $remark : 'Marked DNC via call wrap-up (details preserved)', $request->ip());
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Call log saved & lead labeled as ' . ucfirst(str_replace('_', ' ', $label)) . '.',
            'data'    => [
                'log'  => $log,
                'lead' => [
                    'status'                 => $lead->status,
                    'crm_label'              => $lead->crm_label ?? $label,
                    'call_count'             => (int) ($lead->call_count ?? 1),
                    'last_call_duration_sec' => $duration,
                    'last_called_at'         => $startedAt->toIso8601String(),
                    'last_remark'            => $lead->last_remark ?? $remark,
                ],
            ],
        ], 201);
    }

    /**
     * Lightweight phone-to-business directory for offline instant Android Caller ID caching.
     */
    public function callerDirectory(Request $request): JsonResponse
    {
        $selectCols = ['id', 'business_name', 'category', 'status', 'primary_phone', 'assigned_user_id'];
        if (Schema::hasColumn('leads', 'crm_label')) {
            $selectCols = array_merge($selectCols, ['crm_label', 'call_count', 'last_remark']);
        }

        $leads = Lead::active()
            ->with(['assignedUser:id,name', 'contacts:id,lead_id,type,value,normalized_value'])
            ->where(function ($q) {
                $q->where(fn ($p) => $p->whereNotNull('primary_phone')->where('primary_phone', '!=', ''))
                  ->orWhereHas('contacts', fn ($c) => $c->whereIn('type', ['phone', 'mobile', 'whatsapp']));
            })
            ->latest('id')
            ->limit(2000)
            ->get($selectCols);

        $entries = [];
        foreach ($leads as $lead) {
            $phones = [];
            if (!empty($lead->primary_phone)) {
                $phones[] = $lead->primary_phone;
            }
            foreach ($lead->contacts as $c) {
                if (in_array($c->type, ['phone', 'mobile', 'whatsapp'], true) && !empty($c->value)) {
                    $phones[] = $c->value;
                }
            }
            foreach (array_unique($phones) as $rawPhone) {
                $key = $this->phoneLookupKey($rawPhone);
                if (strlen($key) < 7 || isset($entries[$key])) {
                    continue;
                }
                $entries[$key] = [
                    'lead_id'       => $lead->id,
                    'business_name' => $lead->business_name,
                    'category'      => $lead->category ?? '',
                    'status'        => $lead->status ?? 'new',
                    'crm_label'     => ($lead->crm_label ?? null) ?: Lead::labelForStatus($lead->status ?? 'new'),
                    'call_count'    => (int) ($lead->call_count ?? 0),
                    'last_remark'   => $lead->last_remark ?? '',
                    'phone'         => $rawPhone,
                    'assigned_name' => $lead->assignedUser?->name ?? '',
                ];
            }
        }

        return response()->json([
            'status' => 'success',
            'data'   => [
                'count'   => count($entries),
                'entries' => array_values($entries),
            ],
        ]);
    }

    /**
     * Real-time phone lookup for incoming calls or SMS (matches primary_phone & lead_contacts).
     */
    public function lookupPhone(Request $request): JsonResponse
    {
        $raw = (string) $request->query('phone', '');
        $key = $this->phoneLookupKey($raw);
        if (strlen($key) < 7) {
            return response()->json([
                'status' => 'success',
                'data'   => null,
            ]);
        }

        $lead = Lead::active()
            ->with(['assignedUser:id,name'])
            ->where(function ($q) use ($key) {
                $q->whereRaw("REPLACE(REPLACE(REPLACE(REPLACE(primary_phone, ' ', ''), '-', ''), '+91', ''), '(', '') LIKE ?", ["%{$key}"])
                  ->orWhereHas('contacts', function ($c) use ($key) {
                      $c->whereIn('type', ['phone', 'mobile', 'whatsapp'])
                        ->where('normalized_value', 'like', "%{$key}");
                  });
            })
            ->latest('id')
            ->first();

        if (!$lead) {
            return response()->json([
                'status' => 'success',
                'data'   => null,
            ]);
        }

        return response()->json([
            'status' => 'success',
            'data'   => [
                'lead_id'       => $lead->id,
                'business_name' => $lead->business_name,
                'category'      => $lead->category ?? '',
                'status'        => $lead->status ?? 'new',
                'crm_label'     => ($lead->crm_label ?? null) ?: Lead::labelForStatus($lead->status ?? 'new'),
                'call_count'    => (int) ($lead->call_count ?? 0),
                'last_remark'   => $lead->last_remark ?? '',
                'phone'         => $lead->primary_phone ?? $raw,
                'assigned_name' => $lead->assignedUser?->name ?? '',
            ],
        ]);
    }

    private function phoneLookupKey(?string $raw): string
    {
        $digits = preg_replace('/\D/', '', (string) $raw);
        if (strlen($digits) >= 10) {
            return substr($digits, -10);
        }
        return $digits;
    }

    /**
     * Bulk assign leads to a staff member (leads.assign)
     */
    public function bulkAssign(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user->isAdmin() && !$user->hasPermission('leads.assign')) {
            abort(403, 'Missing permission: leads.assign');
        }

        $validated = $request->validate([
            'lead_ids'         => 'required|array|min:1',
            'lead_ids.*'       => 'integer|exists:leads,id',
            'assigned_user_id' => 'nullable|integer|exists:users,id',
        ]);

        $updatedCount = Lead::whereIn('id', $validated['lead_ids'])->update([
            'assigned_user_id' => $validated['assigned_user_id'] ?? null,
        ]);
        $targetCount = count($validated['lead_ids']);

        return response()->json([
            'status'  => 'success',
            'message' => "{$targetCount} lead(s) assigned successfully ({$updatedCount} updated).",
        ]);
    }

    /**
     * Bulk archive or permanently delete leads (leads.delete)
     */
    public function bulkDestroy(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user->isAdmin() && !$user->hasPermission('leads.delete')) {
            abort(403, 'Missing permission: leads.delete');
        }

        $validated = $request->validate([
            'lead_ids'   => 'required|array|min:1',
            'lead_ids.*' => 'integer',
            'permanent'  => 'nullable|boolean',
        ]);

        $leadsToDelete = Lead::withTrashed()->whereIn('id', $validated['lead_ids'])->get();
        foreach ($leadsToDelete as $l) {
            LeadOptOut::blockLead($l, 'Bulk deleted via mobile app (blocked from re-sync)', $request->ip());
        }

        if (!empty($validated['permanent'])) {
            $count = Lead::withTrashed()->whereIn('id', $validated['lead_ids'])->forceDelete();
        } else {
            $count = Lead::whereIn('id', $validated['lead_ids'])->delete();
        }

        return response()->json([
            'status'  => 'success',
            'message' => "{$count} lead(s) deleted & permanently blocked from re-sync.",
        ]);
    }

    /**
     * Delete single lead (archive or permanent)
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        if (!$user->isAdmin() && !$user->hasPermission('leads.delete')) {
            abort(403, 'Missing permission: leads.delete');
        }

        $lead = Lead::withTrashed()->findOrFail($id);
        LeadOptOut::blockLead($lead, 'Deleted via mobile app (blocked from re-sync)', $request->ip());
        if ($request->boolean('permanent')) {
            $lead->forceDelete();
        } else {
            $lead->delete();
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Lead deleted & permanently blocked from future syncs.',
        ]);
    }

    /**
     * Approve a draft proposal (leads.proposals.approve)
     */
    public function approveProposal(Request $request, int $id, int $proposalId): JsonResponse
    {
        $user = $request->user();
        if (!$user->isAdmin() && !$user->hasPermission('leads.proposals.approve')) {
            abort(403, 'Missing permission: leads.proposals.approve');
        }

        $lead = Lead::findOrFail($id);
        $proposal = Proposal::where('lead_id', $lead->id)->findOrFail($proposalId);

        if ($proposal->status === 'approved') {
            return response()->json([
                'status'  => 'success',
                'message' => 'Proposal is already approved.',
                'data'    => $proposal,
            ]);
        }

        $proposal->update([
            'status'              => 'approved',
            'approved_by_user_id' => $user->id,
            'approved_at'         => now(),
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => "Proposal {$proposal->proposal_number} approved.",
            'data'    => $proposal,
        ]);
    }

    /**
     * Stream generated Digital Audit PDF for native Android viewer
     */
    public function auditPdf(Request $request, int $id): Response
    {
        $lead = Lead::with(['latestAnalysis', 'contacts', 'socialProfiles', 'proposals.items'])->findOrFail($id);
        $this->authorizeLeadView($request, $lead);

        $analysis = $lead->latestAnalysis ?: $this->analysisEngine->analyze($lead);
        $siteName = Setting::where('key', 'site_name')->value('value') ?: config('app.name', 'AmanProjects');

        $pdf = Pdf::loadView('admin.leads.audit-pdf', [
            'lead'       => $lead,
            'analysis'   => $analysis,
            'siteName'   => $siteName,
            'mapsUrl'    => $this->buildGoogleMapsUrl($lead),
            'generatedAt'=> now(),
        ])->setPaper('a4', 'portrait');

        $safeSlug = Str::slug($lead->business_name ?: 'lead-' . $lead->id);
        return $pdf->download("audit-{$safeSlug}-{$lead->id}.pdf");
    }

    private function authorizeLeadView(Request $request, Lead $lead): void
    {
        $user = $request->user();
        if ($user->isAdmin() || $user->hasPermission('leads.view_all')) {
            return;
        }
        if ((int) $lead->assigned_user_id !== (int) $user->id) {
            abort(403, 'You do not have permission to access this lead.');
        }
    }

    private function isIndianMobile(?string $raw): bool
    {
        if (empty($raw)) {
            return false;
        }
        $digits = preg_replace('/\D/', '', $raw);
        if (str_starts_with($digits, '0091') && strlen($digits) >= 14) {
            $digits = substr($digits, 4);
        } elseif (str_starts_with($digits, '91') && strlen($digits) >= 12 && strlen($digits) <= 13) {
            $digits = substr($digits, 2);
        }
        if (str_starts_with($digits, '0') && strlen($digits) === 11) {
            $digits = substr($digits, 1);
        }
        return (bool) preg_match('/^[6-9]\d{9}$/', $digits);
    }

    private function applyIndianMobileScope($query, bool $mustHaveMobile = true): void
    {
        $matcher = function ($q) {
            $q->whereHas('contacts', fn ($c) => $c->whereIn('type', ['mobile', 'whatsapp']))
              ->orWhere(function ($p) {
                  $prefixes = ['+91 6%', '+91 7%', '+91 8%', '+91 9%', '+916%', '+917%', '+918%', '+919%', '06%', '07%', '08%', '09%', '6%', '7%', '8%', '9%'];
                  foreach ($prefixes as $idx => $pat) {
                      $idx === 0 ? $p->where('primary_phone', 'like', $pat) : $p->orWhere('primary_phone', 'like', $pat);
                  }
              });
        };
        if ($mustHaveMobile) {
            $query->where($matcher);
        } else {
            $query->where(fn ($outer) => $outer->whereNull('primary_phone')->orWhere('primary_phone', '')->orWhereNot($matcher));
        }
    }

    private function buildWhatsappUrl(?string $phone): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);
        if (strlen($digits) === 10 && preg_match('/^[6-9]/', $digits)) {
            return 'https://wa.me/91' . $digits;
        }
        if (str_starts_with($digits, '91') && strlen($digits) === 12) {
            return 'https://wa.me/' . $digits;
        }
        if (str_starts_with($digits, '0') && strlen($digits) === 11 && preg_match('/^0[6-9]/', $digits)) {
            return 'https://wa.me/91' . substr($digits, 1);
        }
        return null;
    }

    private function buildGoogleMapsUrl(Lead $lead): string
    {
        if (!empty($lead->provenance_url) && str_contains(strtolower($lead->provenance_url), 'google')) {
            return $lead->provenance_url;
        }
        $q = trim(($lead->business_name ?? '') . ' ' . ($lead->address ?? ''));
        return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($q ?: 'India');
    }

    /**
     * Validate phone / email batch
     */
    public function validateContact(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'items'         => 'required|array|min:1|max:50',
            'items.*.type'  => 'required|string|in:email,phone,mobile,whatsapp',
            'items.*.value' => 'required|string|max:255',
        ]);

        $results = $this->validator->validateBatch($validated['items']);

        return response()->json([
            'status' => 'success',
            'data'   => [
                'results' => $results,
            ],
        ]);
    }

    /**
     * Run digital opportunity analysis for a lead
     */
    public function analyze(int $id): JsonResponse
    {
        $lead = Lead::findOrFail($id);
        $analysis = $this->analysisEngine->analyze($lead);

        // Update lead status to analyzed
        if ($lead->status === 'new') {
            $lead->update(['status' => 'analyzed']);
        }

        return response()->json([
            'status' => 'success',
            'data'   => $analysis,
        ]);
    }

    /**
     * Generate draft proposal for an analyzed lead
     */
    public function createProposal(Request $request, int $id): JsonResponse
    {
        $lead = Lead::findOrFail($id);

        $overrides = $request->validate([
            'title'           => 'nullable|string|max:255',
            'currency'        => 'nullable|string|size:3',
            'discount_amount' => 'nullable|numeric|min:0',
            'tax_amount'      => 'nullable|numeric|min:0',
            'items'           => 'nullable|array',
            'items.*.service_id' => 'required_with:items|exists:services,id',
            'items.*.plan_id'    => 'nullable|exists:plans,id',
            'items.*.item_title' => 'required_with:items|string|max:255',
            'items.*.unit_price' => 'required_with:items|numeric|min:0',
            'items.*.quantity'   => 'nullable|integer|min:1',
        ]);

        $proposal = $this->proposalGenerator->generateDraftFromAnalysis($lead, null, $overrides);

        return response()->json([
            'status' => 'success',
            'data'   => $proposal,
        ], 201);
    }

    /**
     * Opt out prospect and scrub identifiable details (Rule 15)
     */
    public function optOut(Request $request, int $id): JsonResponse
    {
        $lead = Lead::findOrFail($id);
        $reason = $request->input('reason', 'Operator opt-out request');

        // 1. Create blacklist records
        LeadOptOut::create([
            'email_hash'      => !empty($lead->primary_email) ? hash('sha256', strtolower($lead->primary_email)) : null,
            'domain_hash'     => !empty($lead->normalized_domain) ? hash('sha256', $lead->normalized_domain) : null,
            'phone_hash'      => !empty($lead->primary_phone) ? hash('sha256', preg_replace('/[^\d+]/', '', $lead->primary_phone)) : null,
            'reason'          => $reason,
            'requested_by_ip' => $request->ip(),
            'opted_out_at'    => now(),
        ]);

        // 2. Scrub identifiable personal data
        $lead->update([
            'business_name' => '[Opted Out Lead #' . $lead->id . ']',
            'primary_phone' => null,
            'primary_email' => null,
            'address'       => null,
            'is_opted_out'  => true,
            'status'        => 'disqualified',
        ]);

        // 3. Delete sub-contacts
        $lead->contacts()->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Lead successfully opted out and personally identifiable records scrubbed.',
            'data'    => [
                'lead_id'      => $lead->id,
                'is_opted_out' => true,
            ],
        ]);
    }
}
