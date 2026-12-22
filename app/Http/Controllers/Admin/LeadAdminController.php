<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\Plan;
use App\Models\Proposal;
use App\Models\Service;
use App\Services\OpportunityAnalysisEngine;
use App\Services\ProposalGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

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
        $query = Lead::with(['latestAnalysis', 'proposals', 'contacts', 'socialProfiles'])
            ->active();

        // Quick smart group pills
        $quickGroup = $request->get('quick_group', 'all');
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

        $groupCounts = [
            'all'             => $totalActive,
            'hot_opportunity' => $hotOppCount,
            'in_mobile'       => $inMobileCount,
            'no_mobile'       => max(0, $totalActive - $inMobileCount),
            'no_email'        => $noEmailCount,
            'no_website'      => $noWebsiteCount,
            'audited'         => $auditedCount,
            'not_audited'     => max(0, $totalActive - $auditedCount),
        ];

        $categories = Lead::active()
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        return view('admin.leads.index', compact('leads', 'stats', 'groupCounts', 'categories', 'quickGroup'));
    }

    /**
     * Display lead detail dossier
     */
    public function show(int $id): View
    {
        $lead = Lead::with([
            'contacts',
            'socialProfiles',
            'opportunityAnalyses',
            'proposals.items.service',
            'proposals.items.plan',
            'integrationLogs',
        ])->findOrFail($id);

        $services = Service::active()->get();
        $plans = Plan::all();

        return view('admin.leads.show', compact('lead', 'services', 'plans'));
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
     * Soft delete lead
     */
    public function destroy(int $id): RedirectResponse
    {
        $lead = Lead::findOrFail($id);
        $lead->delete();

        return redirect()->route('admin.leads.index')
            ->with('success', "Lead #{$id} archived successfully.");
    }
}
