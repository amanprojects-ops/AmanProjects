<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Digital Opportunity Audit — {{ $lead->business_name }}</title>
    <style>
        @page {
            margin: 22mm 16mm 20mm 16mm;
        }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 10.5px;
            color: #1e293b;
            line-height: 1.5;
            margin: 0;
            padding: 0;
        }
        .header-banner {
            background-color: #1e1b4b;
            color: #ffffff;
            padding: 18px 20px;
            border-radius: 8px;
            margin-bottom: 16px;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
        }
        .brand-name {
            font-size: 16px;
            font-weight: bold;
            color: #ffffff;
            margin: 0;
        }
        .brand-sub {
            font-size: 9px;
            color: #c7d2fe;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            margin-top: 2px;
        }
        .report-title {
            font-size: 19px;
            font-weight: bold;
            color: #ffffff;
            margin: 10px 0 4px 0;
        }
        .report-meta {
            font-size: 9px;
            color: #e0e7ff;
        }
        .score-box {
            background-color: #4f46e5;
            border: 2px solid #818cf8;
            border-radius: 8px;
            padding: 10px 14px;
            text-align: center;
            width: 108px;
        }
        .score-num {
            font-size: 26px;
            font-weight: bold;
            color: #ffffff;
            line-height: 1.1;
        }
        .score-label {
            font-size: 8px;
            color: #e0e7ff;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-top: 3px;
        }
        .section {
            margin-bottom: 16px;
        }
        .section-title {
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #312e81;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 4px;
            margin: 0 0 10px 0;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #e2e8f0;
        }
        .info-table td {
            padding: 7px 10px;
            border: 1px solid #e2e8f0;
            vertical-align: top;
            font-size: 9.8px;
        }
        .info-table .lbl {
            width: 22%;
            background-color: #f8fafc;
            color: #475569;
            font-weight: bold;
        }
        .info-table .val {
            width: 28%;
            color: #0f172a;
        }
        .kpi-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 8px 0;
            margin: 0 -8px;
        }
        .kpi-cell {
            width: 25%;
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 10px;
            text-align: center;
        }
        .kpi-lbl {
            font-size: 8.5px;
            color: #64748b;
            text-transform: uppercase;
            font-weight: bold;
        }
        .kpi-val {
            font-size: 18px;
            font-weight: bold;
            margin: 3px 0 6px 0;
        }
        .bar-bg {
            width: 100%;
            height: 6px;
            background-color: #e2e8f0;
            border-radius: 3px;
            overflow: hidden;
        }
        .bar-fill {
            height: 6px;
            border-radius: 3px;
        }
        .summary-box {
            background-color: #eef2ff;
            border-left: 4px solid #4f46e5;
            padding: 10px 14px;
            border-radius: 4px;
            font-size: 10px;
            color: #1e1b4b;
        }
        .gap-table {
            width: 100%;
            border-collapse: collapse;
        }
        .gap-table td {
            padding: 8px 10px;
            border: 1px solid #e2e8f0;
            vertical-align: top;
        }
        .sev-badge {
            display: inline-block;
            padding: 2px 7px;
            border-radius: 10px;
            font-size: 8px;
            font-weight: bold;
            text-transform: uppercase;
            color: #ffffff;
        }
        .sev-critical { background-color: #dc2626; }
        .sev-high { background-color: #d97706; }
        .sev-medium { background-color: #0284c7; }
        .sev-low { background-color: #64748b; }

        .rec-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #cbd5e1;
        }
        .rec-table th {
            background-color: #f1f5f9;
            color: #334155;
            font-size: 9px;
            text-transform: uppercase;
            padding: 8px 10px;
            border: 1px solid #cbd5e1;
            text-align: left;
        }
        .rec-table td {
            padding: 8px 10px;
            border: 1px solid #e2e8f0;
            font-size: 9.8px;
            vertical-align: top;
        }
        .price-cell {
            text-align: right;
            font-weight: bold;
            color: #1e1b4b;
            white-space: nowrap;
        }
        .total-row td {
            background-color: #eef2ff;
            font-weight: bold;
            color: #1e1b4b;
        }
        .cta-box {
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 12px 14px;
            font-size: 9.5px;
        }
        .footer {
            position: fixed;
            bottom: -14mm;
            left: 0;
            right: 0;
            font-size: 8px;
            color: #64748b;
            border-top: 1px solid #e2e8f0;
            padding-top: 5px;
        }
        .footer table { width: 100%; border-collapse: collapse; }
    </style>
</head>
<body>
    @php
        $overall = (int) ($analysis->overall_score ?? 0);
        $web = min(100, max(0, (int) ($analysis->web_score ?? 0)));
        $mobile = min(100, max(0, (int) ($analysis->mobile_score ?? 0)));
        $seo = min(100, max(0, (int) ($analysis->seo_score ?? 0)));
        $brandScore = min(100, max(0, (int) ($analysis->reputation_score ?? 0)));
        $totalEst = 0;

        $parseSafePrice = function ($raw) {
            if (is_int($raw) || is_float($raw)) return (float) $raw;
            if (is_string($raw)) {
                $clean = str_replace(',', '', trim($raw));
                if (preg_match('/\d+(?:\.\d+)?/', $clean, $m)) {
                    return (float) $m[0];
                }
            }
            return 0.0;
        };
    @endphp

    {{-- Header Banner --}}
    <div class="header-banner">
        <table class="header-table">
            <tr>
                <td style="vertical-align: top;">
                    <div class="brand-name">{{ $brand['name'] ?? 'AmanProjects' }}</div>
                    <div class="brand-sub">Digital Opportunity &amp; Growth Audit Report</div>
                    <div class="report-title">{{ $lead->business_name }}</div>
                    <div class="report-meta">
                        Report ID: AUDIT-{{ $lead->id }}-{{ $analysis->id ?? 'NEW' }}
                        &nbsp;|&nbsp; Generated: {{ $generatedAt->format('M d, Y h:i A') }}
                        @if($lead->category)
                            &nbsp;|&nbsp; {{ $lead->category }}
                        @endif
                    </div>
                </td>
                <td style="width: 120px; vertical-align: middle; text-align: right;">
                    <div class="score-box">
                        <div class="score-num">{{ $overall }}</div>
                        <div class="score-label">Opportunity / 100</div>
                    </div>
                </td>
            </tr>
        </table>
    </div>

    {{-- Business Profile Snapshot --}}
    <div class="section">
        <div class="section-title">1. Business Profile Snapshot</div>
        <table class="info-table">
            <tr>
                <td class="lbl">Business Name</td>
                <td class="val"><strong>{{ $lead->business_name }}</strong></td>
                <td class="lbl">Category</td>
                <td class="val">{{ $lead->category ?? 'General Business' }}</td>
            </tr>
            <tr>
                <td class="lbl">Phone Number</td>
                <td class="val">{{ $lead->primary_phone ?? 'Not Listed' }}</td>
                <td class="lbl">Email Address</td>
                <td class="val">{{ $lead->primary_email ?? 'Not Listed' }}</td>
            </tr>
            <tr>
                <td class="lbl">Website</td>
                <td class="val">{{ $lead->website ?: 'No Website Found (Opportunity)' }}</td>
                <td class="lbl">Google Rating</td>
                <td class="val">
                    @if((float) $lead->rating > 0)
                        {{ number_format((float) $lead->rating, 1) }} / 5.0 ({{ number_format((int) $lead->review_count) }} reviews)
                    @else
                        No Reviews Recorded
                    @endif
                </td>
            </tr>
            <tr>
                <td class="lbl">Address</td>
                <td class="val" colspan="3">{{ $lead->address ?? 'Not Available' }}</td>
            </tr>
        </table>
    </div>

    {{-- Opportunity Scores --}}
    <div class="section">
        <div class="section-title">2. Digital Opportunity Breakdown</div>
        <table class="kpi-table">
            <tr>
                <td class="kpi-cell">
                    <div class="kpi-lbl">Web Need</div>
                    <div class="kpi-val" style="color: #dc2626;">{{ $web }}%</div>
                    <div class="bar-bg"><div class="bar-fill" style="width: {{ $web }}%; background-color: #dc2626;"></div></div>
                </td>
                <td class="kpi-cell">
                    <div class="kpi-lbl">Mobile App Fit</div>
                    <div class="kpi-val" style="color: #4f46e5;">{{ $mobile }}%</div>
                    <div class="bar-bg"><div class="bar-fill" style="width: {{ $mobile }}%; background-color: #4f46e5;"></div></div>
                </td>
                <td class="kpi-cell">
                    <div class="kpi-lbl">SEO Need</div>
                    <div class="kpi-val" style="color: #d97706;">{{ $seo }}%</div>
                    <div class="bar-bg"><div class="bar-fill" style="width: {{ $seo }}%; background-color: #d97706;"></div></div>
                </td>
                <td class="kpi-cell">
                    <div class="kpi-lbl">Brand &amp; Trust</div>
                    <div class="kpi-val" style="color: #0284c7;">{{ $brandScore }}%</div>
                    <div class="bar-bg"><div class="bar-fill" style="width: {{ $brandScore }}%; background-color: #0284c7;"></div></div>
                </td>
            </tr>
        </table>
    </div>

    {{-- Executive Summary --}}
    @if(!empty($analysis->executive_summary))
    <div class="section">
        <div class="section-title">3. Executive Assessment</div>
        <div class="summary-box">
            {{ $analysis->executive_summary }}
        </div>
    </div>
    @endif

    {{-- Identified Deficiencies --}}
    <div class="section">
        <div class="section-title">4. Identified Digital Gaps &amp; Deficiencies</div>
        @if(!empty($analysis->identified_gaps))
            <table class="gap-table">
                @foreach($analysis->identified_gaps as $gap)
                    @php
                        $sev = strtolower($gap['severity'] ?? 'medium');
                        $sevCls = in_array($sev, ['critical', 'high', 'medium', 'low'], true) ? 'sev-' . $sev : 'sev-medium';
                    @endphp
                    <tr>
                        <td style="width: 82px; text-align: center;">
                            <span class="sev-badge {{ $sevCls }}">{{ strtoupper($sev) }}</span>
                        </td>
                        <td>
                            <strong style="color: #0f172a;">{{ $gap['title'] ?? ($gap['code'] ?? 'Digital Gap') }}</strong>
                            @if(!empty($gap['description']))
                                <div style="color: #475569; font-size: 9.2px; margin-top: 2px;">{{ $gap['description'] }}</div>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </table>
        @else
            <div style="color: #64748b; font-size: 9.5px; padding: 6px 0;">No critical deficiencies recorded in this audit.</div>
        @endif
    </div>

    {{-- Recommended Solutions --}}
    <div class="section">
        <div class="section-title">5. Recommended Digital Solutions</div>
        @if(!empty($analysis->recommended_services))
            <table class="rec-table">
                <thead>
                    <tr>
                        <th style="width: 28%;">Service &amp; Plan</th>
                        <th style="width: 54%;">Impact &amp; Rationale</th>
                        <th style="width: 18%; text-align: right;">Est. Price</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($analysis->recommended_services as $rec)
                        @php
                            $priceVal = $parseSafePrice($rec['standard_price'] ?? 0);
                            $totalEst += $priceVal;
                        @endphp
                        <tr>
                            <td>
                                <strong>{{ $rec['service_title'] ?? 'Digital Service' }}</strong>
                                <div style="font-size: 8.5px; color: #64748b;">Plan: {{ $rec['plan_name'] ?? 'Standard' }}</div>
                            </td>
                            <td style="color: #334155;">{{ $rec['rationale'] ?? 'Tailored digital growth implementation.' }}</td>
                            <td class="price-cell">
                                @if($priceVal > 0)
                                    ₹{{ number_format($priceVal) }}
                                @else
                                    Custom
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    @if($totalEst > 0)
                        <tr class="total-row">
                            <td colspan="2" style="text-align: right;">Estimated Combined Investment:</td>
                            <td class="price-cell">₹{{ number_format($totalEst) }}</td>
                        </tr>
                    @endif
                </tbody>
            </table>
        @else
            <div style="color: #64748b; font-size: 9.5px; padding: 6px 0;">No specific catalog recommendations generated yet.</div>
        @endif
    </div>

    {{-- Next Steps --}}
    <div class="section">
        <div class="cta-box">
            <strong style="color: #1e1b4b;">Prepared By {{ $brand['name'] ?? 'AmanProjects' }}</strong>
            &nbsp;— Ready to upgrade {{ $lead->business_name }}'s online presence, capture more local customers, and increase conversions?<br>
            <span style="color: #475569;">
                Email: {{ $brand['email'] ?? 'contact@amanprojects.com' }}
                @if(!empty($brand['phone'])) &nbsp;|&nbsp; Phone/WhatsApp: {{ $brand['phone'] }} @endif
                @if(!empty($brand['website'])) &nbsp;|&nbsp; Web: {{ $brand['website'] }} @endif
            </span>
        </div>
    </div>

    <div class="footer">
        <table>
            <tr>
                <td>Confidential Audit Report — {{ $brand['name'] ?? 'AmanProjects' }} &bull; Analyzer v{{ $analysis->analyzer_version ?? '1.0' }}</td>
                <td style="text-align: right;">Generated for {{ $lead->business_name }}</td>
            </tr>
        </table>
    </div>
</body>
</html>
