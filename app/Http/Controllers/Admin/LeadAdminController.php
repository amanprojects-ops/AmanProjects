<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\LeadOptOut;
use App\Models\Plan;
use App\Models\Proposal;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use App\Services\OpportunityAnalysisEngine;
use App\Services\ProposalGenerator;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class LeadAdminController extends Controller
{
    public function __construct(
        protected OpportunityAnalysisEngine $analysisEngine,
        protected ProposalGenerator $proposalGenerator
    ) {}

    /**
     * Check whether a lead has a valid Indian mobile number (portable PHP check).
     */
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

    /**
     * Portable SQL condition matching likely Indian mobile leads (MySQL + SQLite safe).
     */
    private function applyIndianMobileScope($query, bool $mustHaveMobile = true): void
    {
        $matcher = function ($q) {
            $q->whereHas('contacts', function ($c) {
                $c->whereIn('type', ['mobile', 'whatsapp']);
            })->orWhere(function ($p) {
                $prefixes = ['+91 6%', '+91 7%', '+91 8%', '+91 9%', '+916%', '+917%', '+918%', '+919%', '06%', '07%', '08%', '09%', '6%', '7%', '8%', '9%'];
                foreach ($prefixes as $idx => $pat) {
                    if ($idx === 0) {
                        $p->where('primary_phone', 'like', $pat);
                    } else {
                        $p->orWhere('primary_phone', 'like', $pat);
                    }
                }
            });
        };

        if ($mustHaveMobile) {
            $query->where($matcher);
        } else {
            $query->where(function ($outer) use ($matcher) {
                $outer->whereNull('primary_phone')
                    ->orWhere('primary_phone', '')
                    ->orWhereNot($matcher);
            });
        }
    }

    /**
     * Display listing of leads as collapsible cards with smart filters
     */
    public function index(Request $request): View
    {
        $currentUser = $request->user();
        $canViewAllLeads = $currentUser && ($currentUser->isAdmin() || $currentUser->hasPermission('leads.view_all'));
        $canAssignLeads = $currentUser && ($currentUser->isAdmin() || $currentUser->hasPermission('leads.assign'));
        $canDeleteLeads = $currentUser && ($currentUser->isAdmin() || $currentUser->hasPermission('leads.delete'));

        $hasCallSchedulesTable = Schema::hasTable('lead_call_schedules');
        $withRelations = ['latestAnalysis', 'proposals', 'contacts', 'socialProfiles', 'assignedUser:id,name'];
        if ($hasCallSchedulesTable) {
            $withRelations[] = 'nextCallSchedule';
        }
        $query = Lead::with($withRelations)->active();

        if (!$canViewAllLeads && $currentUser) {
            $query->where('assigned_user_id', $currentUser->id);
        }

        if ($canViewAllLeads && $request->filled('assigned_to')) {
            if ($request->assigned_to === 'unassigned') {
                $query->whereNull('assigned_user_id');
            } else {
                $query->where('assigned_user_id', (int) $request->assigned_to);
            }
        }

        // Quick smart group pills
        $quickGroup = $request->get('quick_group', 'all');
        $closedStatuses = ['won', 'lost', 'disqualified'];
        if ($quickGroup === 'closed_dnc') {
            $query->whereIn('status', $closedStatuses);
        } elseif ($quickGroup === 'do_not_contact') {
            $query->where('status', 'disqualified');
        } elseif ($quickGroup === 'won') {
            $query->where('status', 'won');
        } elseif ($quickGroup === 'lost') {
            $query->where('status', 'lost');
        } else {
            if (!$request->filled('status')) {
                $query->whereNotIn('status', $closedStatuses);
            }
            if ($quickGroup === 'hot_opportunity') {
                $query->where(function ($w) {
                    $w->whereNull('website')->orWhere('website', '');
                })->whereNotNull('primary_phone')->where('primary_phone', '!=', '');
            } elseif ($quickGroup === 'in_mobile') {
                $this->applyIndianMobileScope($query, true);
            } elseif ($quickGroup === 'no_mobile') {
                $this->applyIndianMobileScope($query, false);
            } elseif ($quickGroup === 'no_email') {
                $query->where(function ($q) {
                    $q->whereNull('primary_email')->orWhere('primary_email', '');
                });
            } elseif ($quickGroup === 'no_website') {
                $query->where(function ($q) {
                    $q->whereNull('website')->orWhere('website', '');
                });
            } elseif ($quickGroup === 'audited') {
                $query->has('latestAnalysis');
            } elseif ($quickGroup === 'not_audited') {
                $query->doesntHave('latestAnalysis');
            }
        }

        // Combinable smart filters
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('phone_filter')) {
            switch ($request->phone_filter) {
                case 'has_phone':
                    $query->whereNotNull('primary_phone')->where('primary_phone', '!=', '');
                    break;
                case 'in_mobile':
                    $this->applyIndianMobileScope($query, true);
                    break;
                case 'no_mobile':
                    $this->applyIndianMobileScope($query, false);
                    break;
                case 'no_phone':
                    $query->where(function ($q) {
                        $q->whereNull('primary_phone')->orWhere('primary_phone', '');
                    });
                    break;
            }
        }

        if ($request->filled('email_filter')) {
            if ($request->email_filter === 'has_email') {
                $query->whereNotNull('primary_email')->where('primary_email', '!=', '');
            } elseif ($request->email_filter === 'no_email') {
                $query->where(function ($q) {
                    $q->whereNull('primary_email')->orWhere('primary_email', '');
                });
            }
        }

        if ($request->filled('website_filter')) {
            if ($request->website_filter === 'has_website') {
                $query->whereNotNull('website')->where('website', '!=', '');
            } elseif ($request->website_filter === 'no_website') {
                $query->where(function ($q) {
                    $q->whereNull('website')->orWhere('website', '');
                });
            }
        }

        if ($request->filled('rating_min')) {
            $query->where('rating', '>=', (float) $request->rating_min);
        }

        if ($request->filled('audit_filter')) {
            if ($request->audit_filter === 'audited') {
                $query->has('latestAnalysis');
            } elseif ($request->audit_filter === 'not_audited') {
                $query->doesntHave('latestAnalysis');
            } elseif ($request->audit_filter === 'high_score') {
                $query->whereHas('latestAnalysis', function ($a) {
                    $a->where('overall_score', '>=', 70);
                });
            }
        }

        if ($request->filled('search')) {
            $term = $request->search;
            $query->where(function ($q) use ($term) {
                $q->where('business_name', 'like', "%{$term}%")
                  ->orWhere('primary_phone', 'like', "%{$term}%")
                  ->orWhere('primary_email', 'like', "%{$term}%")
                  ->orWhere('website', 'like', "%{$term}%")
                  ->orWhere('normalized_domain', 'like', "%{$term}%")
                  ->orWhere('address', 'like', "%{$term}%")
                  ->orWhere('category', 'like', "%{$term}%");
            });
        }

        // Sorting
        $sort = $request->get('sort', 'newest');
        switch ($sort) {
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

        $perPage = in_array((int) $request->get('per_page', 15), [15, 30, 50], true)
            ? (int) $request->get('per_page', 15)
            : 15;

        $leads = $query->paginate($perPage)->withQueryString();

        // Compute clean display metadata per lead for crisp card badges
        $leads->getCollection()->transform(function ($lead) {
            $phone = $lead->primary_phone ?? '';
            $isMobile = $lead->contacts->contains(fn ($c) => in_array($c->type, ['mobile', 'whatsapp']))
                || $this->isIndianMobile($phone);
            $digits = preg_replace('/\D/', '', $phone);
            if (strlen($digits) === 10 && preg_match('/^[6-9]/', $digits)) {
                $waDigits = '91' . $digits;
            } elseif (str_starts_with($digits, '91') && strlen($digits) === 12) {
                $waDigits = $digits;
            } elseif (str_starts_with($digits, '0') && strlen($digits) === 11 && preg_match('/^0[6-9]/', $digits)) {
                $waDigits = '91' . substr($digits, 1);
            } else {
                $waDigits = null;
            }

            $lead->setAttribute('is_indian_mobile', $isMobile);
            $lead->setAttribute('whatsapp_url', $isMobile && $waDigits ? 'https://wa.me/' . $waDigits : null);
            return $lead;
        });

        // Compute KPI & Quick Group counts
        $totalActive = Lead::active()->count();
        $inMobileCount = Lead::active()->tap(fn ($q) => $this->applyIndianMobileScope($q, true))->count();
        $noEmailCount = Lead::active()->where(fn ($q) => $q->whereNull('primary_email')->orWhere('primary_email', ''))->count();
        $noWebsiteCount = Lead::active()->where(fn ($q) => $q->whereNull('website')->orWhere('website', ''))->count();
        $auditedCount = Lead::active()->has('latestAnalysis')->count();
        $hotOppCount = Lead::active()
            ->where(fn ($w) => $w->whereNull('website')->orWhere('website', ''))
            ->whereNotNull('primary_phone')->where('primary_phone', '!=', '')
            ->count();

        $stats = [
            'total'       => $totalActive,
            'new'         => Lead::active()->where('status', 'new')->count(),
            'analyzed'    => $auditedCount,
            'proposals'   => Proposal::count(),
            'in_mobile'   => $inMobileCount,
            'no_mobile'   => max(0, $totalActive - $inMobileCount),
            'no_email'    => $noEmailCount,
            'no_website'  => $noWebsiteCount,
        ];

        $closedStatuses = ['won', 'lost', 'disqualified'];
        $wonCount = Lead::active()->where('status', 'won')->count();
        $lostCount = Lead::active()->where('status', 'lost')->count();
        $dncCount = Lead::active()->where('status', 'disqualified')->count();
        $activeWorkingCount = Lead::active()->whereNotIn('status', $closedStatuses)->count();

        $groupCounts = [
            'all'             => $activeWorkingCount,
            'hot_opportunity' => $hotOppCount,
            'in_mobile'       => $inMobileCount,
            'no_mobile'       => max(0, $totalActive - $inMobileCount),
            'no_email'        => $noEmailCount,
            'no_website'      => $noWebsiteCount,
            'audited'         => $auditedCount,
            'not_audited'     => max(0, $totalActive - $auditedCount),
            'won'             => $wonCount,
            'lost'            => $lostCount,
            'do_not_contact'  => $dncCount,
            'closed_dnc'      => $wonCount + $lostCount + $dncCount,
        ];

        $categories = Lead::active()
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        $teamMembers = $canViewAllLeads
            ? User::with('roles')->orderBy('name')->get(['id', 'name', 'email'])
            : collect();

        return view('admin.leads.index', compact(
            'leads',
            'stats',
            'groupCounts',
            'categories',
            'quickGroup',
            'teamMembers',
            'canViewAllLeads',
            'canAssignLeads',
            'canDeleteLeads'
        ));
    }

    /**
     * Validate and return a safe HTTP(S) URL (blocks javascript:, data:, etc.).
     */
    private function sanitizeHttpUrl(?string $raw): ?string
    {
        if (empty($raw)) {
            return null;
        }
        $url = trim($raw);
        if (!preg_match('/^https?:\/\//i', $url)) {
            return null;
        }
        return filter_var($url, FILTER_VALIDATE_URL) ? $url : null;
    }

    /**
     * Allow only genuine Google Maps URLs for provenance links.
     */
    private function sanitizeGoogleMapsUrl(?string $raw): ?string
    {
        $url = $this->sanitizeHttpUrl($raw);
        if (!$url) {
            return null;
        }
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $path = strtolower((string) parse_url($url, PHP_URL_PATH));

        $isGoogleMapsHost =
            (bool) preg_match('/^(www\.)?maps\.google\.[a-z.]+$/', $host) ||
            in_array($host, ['goo.gl', 'maps.app.goo.gl', 'g.page', 'g.co'], true) ||
            ((bool) preg_match('/^(www\.)?google\.[a-z.]+$/', $host) && str_starts_with($path, '/maps'));

        return $isGoogleMapsHost ? $url : null;
    }

    /**
     * Build safe Google Maps profile links, embed URL, and quick contact URLs from stored lead data.
     */
    private function buildGoogleMapsProfileData(Lead $lead): array
    {
        $hasCoords = $lead->latitude !== null && $lead->longitude !== null
            && (float) $lead->latitude >= -90 && (float) $lead->latitude <= 90
            && (float) $lead->longitude >= -180 && (float) $lead->longitude <= 180;

        $lat = $hasCoords ? (float) $lead->latitude : null;
        $lng = $hasCoords ? (float) $lead->longitude : null;
        $coordStr = $hasCoords ? "{$lat},{$lng}" : null;

        $queryParts = array_filter([trim($lead->business_name ?? ''), trim($lead->address ?? '')]);
        $textQuery = implode(', ', $queryParts);

        $trustedProvenance = $this->sanitizeGoogleMapsUrl($lead->provenance_url);

        if ($trustedProvenance) {
            $openUrl = $trustedProvenance;
        } elseif (!empty($lead->google_place_id) && !empty($textQuery)) {
            $openUrl = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($textQuery)
                . '&query_place_id=' . rawurlencode($lead->google_place_id);
        } elseif ($coordStr) {
            $openUrl = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($coordStr);
        } elseif (!empty($textQuery)) {
            $openUrl = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($textQuery);
        } else {
            $openUrl = null;
        }

        $destination = $coordStr ?: $textQuery;
        $directionsUrl = $destination
            ? 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($destination)
            : null;

        $reviewsUrl = !empty($textQuery)
            ? 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($textQuery . ' reviews')
            : $openUrl;

        $embedQuery = $coordStr ?: $textQuery;
        $embedUrl = $embedQuery
            ? 'https://maps.google.com/maps?q=' . rawurlencode($embedQuery) . '&t=&z=15&ie=UTF8&iwloc=&output=embed'
            : null;

        $phone = $lead->primary_phone ?? '';
        $isMobile = $lead->contacts->contains(fn ($c) => in_array($c->type, ['mobile', 'whatsapp']))
            || $this->isIndianMobile($phone);
        $digits = preg_replace('/\D/', '', $phone);
        $waDigits = null;
        if (strlen($digits) === 10 && preg_match('/^[6-9]/', $digits)) {
            $waDigits = '91' . $digits;
        } elseif (str_starts_with($digits, '91') && strlen($digits) === 12) {
            $waDigits = $digits;
        } elseif (str_starts_with($digits, '0') && strlen($digits) === 11 && preg_match('/^0[6-9]/', $digits)) {
            $waDigits = '91' . substr($digits, 1);
        }

        return [
            'has_coords'     => $hasCoords,
            'coord_str'      => $coordStr,
            'open_url'       => $openUrl,
            'directions_url' => $directionsUrl,
            'reviews_url'    => $reviewsUrl,
            'embed_url'      => $embedUrl,
            'is_trusted_src' => (bool) $trustedProvenance,
            'safe_website'   => $this->sanitizeHttpUrl($lead->website),
            'is_in_mobile'   => $isMobile,
            'whatsapp_url'   => ($isMobile && $waDigits) ? 'https://wa.me/' . $waDigits : null,
            'tel_href'       => $phone ? 'tel:' . preg_replace('/[^\d+]/', '', $phone) : null,
        ];
    }

    /**
     * Display lead detail dossier & safe Google Maps profile view
     */
    public function show(int $id): View
    {
        $hasCallSchedulesTable = Schema::hasTable('lead_call_schedules');
        $withShow = [
            'contacts',
            'socialProfiles',
            'opportunityAnalyses',
            'proposals.items.service',
            'proposals.items.plan',
            'integrationLogs',
        ];
        if ($hasCallSchedulesTable) {
            $withShow[] = 'callSchedules';
        }
        $lead = Lead::with($withShow)->findOrFail($id);

        $currentUser = request()->user();
        if ($currentUser && !$currentUser->isAdmin() && !$currentUser->hasPermission('leads.view_all')) {
            if ((int) $lead->assigned_user_id !== (int) $currentUser->id) {
                abort(403, 'You can only view leads assigned to you.');
            }
        }

        $services = Service::active()->get();
        $plans = Plan::all();
        $googleMaps = $this->buildGoogleMapsProfileData($lead);
        $savedAudits = $this->listSavedAudits($lead->id);

        return view('admin.leads.show', compact('lead', 'services', 'plans', 'googleMaps', 'savedAudits', 'hasCallSchedulesTable'));
    }

    /**
     * Trigger opportunity gap analysis
     */
    public function analyze(int $id): RedirectResponse
    {
        $lead = Lead::findOrFail($id);
        $analysis = $this->analysisEngine->analyze($lead);

        if ($lead->status === 'new') {
            $lead->update(['status' => 'analyzed']);
        }

        return redirect()->route('admin.leads.show', $id)
            ->with('success', "Opportunity Audit completed! Score: {$analysis->overall_score}/100");
    }

    /**
     * Build safe branding metadata for generated audit PDFs
     */
    private function buildAuditBrandInfo(): array
    {
        try {
            return [
                'name'    => Setting::get('site_name', 'AmanProjects'),
                'email'   => Setting::get('local_business_email', 'contact@amanprojects.com'),
                'phone'   => Setting::get('whatsapp_number', ''),
                'website' => url('/'),
            ];
        } catch (\Throwable $e) {
            return [
                'name'    => 'AmanProjects',
                'email'   => 'contact@amanprojects.com',
                'phone'   => '',
                'website' => url('/'),
            ];
        }
    }

    /**
     * List saved audit PDF files for a lead from private storage
     */
    private function listSavedAudits(int $leadId): array
    {
        $dir = "audits/{$leadId}";
        $disk = Storage::disk('local');
        if (!$disk->exists($dir)) {
            return [];
        }

        $files = [];
        foreach ($disk->files($dir) as $path) {
            $name = basename($path);
            if (!preg_match('/^[a-zA-Z0-9._-]+\.pdf$/', $name)) {
                continue;
            }
            $files[] = [
                'name'       => $name,
                'size_kb'    => round($disk->size($path) / 1024, 1),
                'updated_at' => $disk->lastModified($path),
            ];
        }

        usort($files, fn ($a, $b) => $b['updated_at'] <=> $a['updated_at']);
        return $files;
    }

    /**
     * Validate audit PDF filename to prevent path traversal
     */
    private function sanitizeAuditFilename(string $filename): string
    {
        $clean = basename($filename);
        if (!preg_match('/^[a-zA-Z0-9._-]+\.pdf$/', $clean)) {
            abort(404);
        }
        return $clean;
    }

    /**
     * Build A4 DomPDF instance for a lead's digital audit report
     */
    private function buildAuditPdf(Lead $lead, $analysis)
    {
        $brand = $this->buildAuditBrandInfo();
        $generatedAt = now();

        return Pdf::loadView('admin.leads.audit-pdf', compact('lead', 'analysis', 'brand', 'generatedAt'))
            ->setPaper('a4', 'portrait')
            ->setOption('isRemoteEnabled', false);
    }

    /**
     * Generate & preview/download the latest Digital Audit PDF
     */
    public function auditPdf(Request $request, int $id): Response
    {
        $lead = Lead::with(['latestAnalysis'])->findOrFail($id);
        $analysis = $lead->latestAnalysis ?: $this->analysisEngine->analyze($lead);
        if ($lead->status === 'new') {
            $lead->update(['status' => 'analyzed']);
        }

        $slug = Str::slug($lead->business_name) ?: "lead-{$lead->id}";
        $filename = "digital-audit-{$slug}-{$lead->id}.pdf";
        $pdf = $this->buildAuditPdf($lead, $analysis);

        if ($request->boolean('download')) {
            return $pdf->download($filename);
        }

        return $pdf->stream($filename);
    }

    /**
     * Generate and save a timestamped Digital Audit PDF copy to private storage
     */
    public function saveAuditPdf(int $id): RedirectResponse
    {
        $lead = Lead::with(['latestAnalysis'])->findOrFail($id);
        $analysis = $lead->latestAnalysis ?: $this->analysisEngine->analyze($lead);
        if ($lead->status === 'new') {
            $lead->update(['status' => 'analyzed']);
        }

        $slug = Str::limit(Str::slug($lead->business_name) ?: "lead-{$lead->id}", 40, '');
        $filename = "audit-{$slug}-score{$analysis->overall_score}-" . now()->format('Ymd-His') . '.pdf';
        $relativePath = "audits/{$lead->id}/{$filename}";

        $pdf = $this->buildAuditPdf($lead, $analysis);
        Storage::disk('local')->put($relativePath, $pdf->output());

        return redirect()->route('admin.leads.show', $id)
            ->with('success', "Digital Audit PDF saved as \"{$filename}\".");
    }

    /**
     * Securely stream or download a saved Digital Audit PDF
     */
    public function downloadSavedAudit(Request $request, int $id, string $filename): Response
    {
        $lead = Lead::findOrFail($id);
        $cleanName = $this->sanitizeAuditFilename($filename);
        $relativePath = "audits/{$lead->id}/{$cleanName}";

        $disk = Storage::disk('local');
        if (!$disk->exists($relativePath)) {
            abort(404, 'Saved audit report not found.');
        }

        if ($request->boolean('download')) {
            return $disk->download($relativePath, $cleanName, ['Content-Type' => 'application/pdf']);
        }

        return response()->file($disk->path($relativePath), [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $cleanName . '"',
        ]);
    }

    /**
     * Delete a saved Digital Audit PDF copy
     */
    public function deleteSavedAudit(int $id, string $filename): RedirectResponse
    {
        $lead = Lead::findOrFail($id);
        $cleanName = $this->sanitizeAuditFilename($filename);
        $relativePath = "audits/{$lead->id}/{$cleanName}";

        $disk = Storage::disk('local');
        if ($disk->exists($relativePath)) {
            $disk->delete($relativePath);
        }

        return redirect()->route('admin.leads.show', $id)
            ->with('success', "Saved audit PDF \"{$cleanName}\" removed.");
    }

    /**
     * Generate or customize proposal draft
     */
    public function storeProposal(Request $request, int $id): RedirectResponse
    {
        $lead = Lead::findOrFail($id);

        $validated = $request->validate([
            'title'           => 'required|string|max:255',
            'currency'        => 'required|string|size:3',
            'discount_amount' => 'nullable|numeric|min:0',
            'tax_amount'      => 'nullable|numeric|min:0',
            'service_id'      => 'required|exists:services,id',
            'plan_id'         => 'nullable|exists:plans,id',
            'unit_price'      => 'required|numeric|min:0',
            'terms'           => 'nullable|string',
        ]);

        $overrides = [
            'title'                => $validated['title'],
            'currency'             => $validated['currency'],
            'discount_amount'      => $validated['discount_amount'] ?? 0,
            'tax_amount'           => $validated['tax_amount'] ?? 0,
            'terms_and_conditions' => $validated['terms'] ?? null,
            'items'                => [
                [
                    'service_id' => $validated['service_id'],
                    'plan_id'    => $validated['plan_id'] ?? null,
                    'item_title' => $validated['title'],
                    'unit_price' => $validated['unit_price'],
                    'quantity'   => 1,
                ]
            ],
        ];

        $proposal = $this->proposalGenerator->generateDraftFromAnalysis($lead, null, $overrides);

        return redirect()->route('admin.leads.show', $id)
            ->with('success', "Proposal #{$proposal->proposal_number} drafted successfully! Human approval required before dispatch.");
    }

    /**
     * Approve proposal (Rule 14 Gatekeeper)
     */
    public function approveProposal(Request $request, int $id, int $proposalId): RedirectResponse
    {
        $proposal = Proposal::where('lead_id', $id)->findOrFail($proposalId);
        $this->proposalGenerator->approveProposal($proposal, $request->user());

        return redirect()->route('admin.leads.show', $id)
            ->with('success', "Proposal #{$proposal->proposal_number} approved! Dispatch link unlocked.");
    }

    /**
     * Quick 1-click lead label / status mark (Baat Hui, Kaam Hua, Not Interested, DNC, etc.)
     */
    public function updateStatus(Request $request, int $id): RedirectResponse
    {
        $lead = Lead::findOrFail($id);
        $actor = $request->user();
        if ($actor && !$actor->isAdmin() && !$actor->hasPermission('leads.view_all') && (int) $lead->assigned_user_id !== (int) $actor->id) {
            abort(403, 'You do not have permission to update this lead.');
        }

        $validated = $request->validate([
            'status' => 'required|string|in:new,analyzed,verified,contacted,proposal_sent,won,lost,disqualified',
        ]);

        $lead->update(['status' => $validated['status']]);
        if ($validated['status'] === 'disqualified') {
            LeadOptOut::blockLead($lead, 'Marked Do Not Contact from admin panel', $request->ip());
        }

        $labels = [
            'new'           => 'New (Reopened)',
            'analyzed'      => 'Analyzed',
            'verified'      => 'Verified / Interested',
            'contacted'     => 'Baat Hui (Contacted)',
            'proposal_sent' => 'Proposal Sent',
            'won'           => 'Kaam Hua (Won)',
            'lost'          => 'Baat Nahi Bani (Lost)',
            'disqualified'  => 'Do Not Contact (DNC & Blocked)',
        ];
        $label = $labels[$validated['status']] ?? ucfirst($validated['status']);

        return back()->with('success', "Lead \"{$lead->business_name}\" marked as: {$label}.");
    }

    /**
     * Archive (soft delete) or permanently delete a single lead
     */
    public function destroy(Request $request, int $id): RedirectResponse
    {
        $actor = $request->user();
        if ($actor && !$actor->isAdmin() && !$actor->hasPermission('leads.delete')) {
            abort(403, 'You do not have permission to delete leads.');
        }

        $lead = Lead::withTrashed()->findOrFail($id);
        LeadOptOut::blockLead($lead, 'Deleted from admin panel (blocked from re-sync)', $request->ip());
        $isPermanent = $request->input('delete_mode') === 'permanent' || $request->boolean('permanent');

        if ($isPermanent) {
            $name = $lead->business_name;
            $lead->forceDelete();

            return redirect()->route('admin.leads.index')
                ->with('success', "Lead \"{$name}\" (#{$id}) permanently deleted & blocked from re-sync.");
        }

        $lead->delete();

        return redirect()->route('admin.leads.index')
            ->with('success', "Lead #{$id} archived & blocked from future re-sync.");
    }

    /**
     * Bulk archive (soft delete) or permanently delete selected leads safely
     */
    public function bulkDestroy(Request $request): RedirectResponse
    {
        $actor = $request->user();
        if ($actor && !$actor->isAdmin() && !$actor->hasPermission('leads.delete')) {
            abort(403, 'You do not have permission to delete leads.');
        }

        $validated = $request->validate([
            'lead_ids'    => 'required|array|min:1|max:200',
            'lead_ids.*'  => 'integer|distinct',
            'delete_mode' => 'nullable|in:archive,permanent',
        ]);

        $ids = $validated['lead_ids'];
        $mode = $validated['delete_mode'] ?? 'archive';

        $affected = DB::transaction(function () use ($ids, $mode, $request) {
            $leads = Lead::withTrashed()->whereIn('id', $ids)->get();
            $count = 0;
            foreach ($leads as $lead) {
                LeadOptOut::blockLead($lead, 'Bulk deleted from admin panel (blocked from re-sync)', $request->ip());
                if ($mode === 'permanent') {
                    $lead->forceDelete();
                } else {
                    if (!$lead->trashed()) {
                        $lead->delete();
                    }
                }
                $count++;
            }
            return $count;
        });

        $verb = $mode === 'permanent' ? 'permanently deleted' : 'archived';

        return redirect()->route('admin.leads.index')
            ->with('success', "{$affected} lead(s) {$verb} & blocked from future re-sync.");
    }

    /**
     * Bulk assign selected leads to a team staff member (or unassign)
     */
    public function bulkAssign(Request $request): RedirectResponse
    {
        $actor = $request->user();
        if ($actor && !$actor->isAdmin() && !$actor->hasPermission('leads.assign')) {
            abort(403, 'You do not have permission to assign leads.');
        }

        $validated = $request->validate([
            'lead_ids'         => 'required|array|min:1|max:200',
            'lead_ids.*'       => 'integer|distinct',
            'assigned_user_id' => 'nullable|exists:users,id',
        ]);

        $assigneeId = $validated['assigned_user_id'] ?? null;
        $updated = Lead::whereIn('id', $validated['lead_ids'])
            ->update(['assigned_user_id' => $assigneeId]);

        if ($assigneeId) {
            $assigneeName = User::find($assigneeId)?->name ?? 'Staff';
            return back()->with('success', "{$updated} lead(s) assigned to {$assigneeName}.");
        }

        return back()->with('success', "{$updated} lead(s) unassigned.");
    }
}
