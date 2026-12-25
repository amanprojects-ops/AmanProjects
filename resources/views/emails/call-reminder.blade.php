<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Call Reminder</title>
</head>
<body style="margin:0;padding:24px;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#1e293b;">
    @php
        $lead = $schedule->lead;
        $isOverdue = $schedule->is_overdue;
        $bannerColor = $isOverdue ? '#dc2626' : '#4f46e5';
        $leadUrl = route('admin.leads.show', $schedule->lead_id);
        $listUrl = route('admin.call-schedules.index');
    @endphp
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:580px;margin:0 auto;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8f0;">
        <tr>
            <td style="background:{{ $bannerColor }};color:#ffffff;padding:20px 24px;">
                <div style="font-size:12px;text-transform:uppercase;letter-spacing:0.6px;opacity:0.9;">
                    {{ $isOverdue ? 'Overdue Follow-Up Alert' : 'Upcoming Customer Call Reminder' }}
                </div>
                <div style="font-size:20px;font-weight:bold;margin-top:4px;">
                    {{ $lead?->business_name ?? "Lead #{$schedule->lead_id}" }}
                </div>
            </td>
        </tr>
        <tr>
            <td style="padding:22px 24px;font-size:14px;line-height:1.55;">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="6" style="border-collapse:collapse;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;margin-bottom:16px;">
                    <tr>
                        <td style="color:#64748b;width:36%;"><strong>Scheduled Time:</strong></td>
                        <td style="color:#0f172a;font-weight:bold;">{{ $schedule->scheduled_at?->format('l, M d, Y · h:i A') }}</td>
                    </tr>
                    <tr>
                        <td style="color:#64748b;"><strong>Phone Number:</strong></td>
                        <td style="color:#0f172a;">{{ $lead?->primary_phone ?? 'Not listed' }}</td>
                    </tr>
                    <tr>
                        <td style="color:#64748b;"><strong>Call Type / Priority:</strong></td>
                        <td style="color:#0f172a;text-transform:capitalize;">{{ str_replace('_', ' ', $schedule->call_type) }} &bull; {{ $schedule->priority }}</td>
                    </tr>
                    @if($lead?->address)
                    <tr>
                        <td style="color:#64748b;"><strong>Location:</strong></td>
                        <td style="color:#0f172a;">{{ $lead->address }}</td>
                    </tr>
                    @endif
                </table>

                @if($schedule->notes)
                <div style="background:#eef2ff;border-left:4px solid #4f46e5;padding:12px 14px;border-radius:4px;margin-bottom:18px;font-size:13.5px;color:#1e1b4b;">
                    <strong>Customer Note:</strong><br>
                    {{ $schedule->notes }}
                </div>
                @endif

                <div style="text-align:left;">
                    @if($schedule->tel_href)
                        <a href="{{ $schedule->tel_href }}" style="display:inline-block;padding:10px 16px;background:#4f46e5;color:#ffffff;text-decoration:none;border-radius:8px;font-weight:bold;font-size:13px;margin-right:8px;margin-bottom:8px;">Call Now</a>
                    @endif
                    @if($schedule->whatsapp_url)
                        <a href="{{ $schedule->whatsapp_url }}" style="display:inline-block;padding:10px 16px;background:#16a34a;color:#ffffff;text-decoration:none;border-radius:8px;font-weight:bold;font-size:13px;margin-right:8px;margin-bottom:8px;">WhatsApp</a>
                    @endif
                    <a href="{{ $leadUrl }}" style="display:inline-block;padding:10px 16px;background:#f1f5f9;color:#0f172a;text-decoration:none;border-radius:8px;font-weight:bold;font-size:13px;border:1px solid #cbd5e1;margin-bottom:8px;">Open Lead Dossier</a>
                </div>
            </td>
        </tr>
        <tr>
            <td style="padding:14px 24px;background:#f8fafc;border-top:1px solid #e2e8f0;font-size:12px;color:#64748b;">
                Manage all follow-ups at <a href="{{ $listUrl }}" style="color:#4f46e5;">Call Reminders Dashboard</a>.
            </td>
        </tr>
    </table>
</body>
</html>
