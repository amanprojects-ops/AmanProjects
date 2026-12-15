<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    @php
        $siteName = $settings['site_name'] ?? 'AmanProjects';
        $message = $settings['maintenance_message'] ?? 'We are upgrading our platform for faster speed and new features. We will be back online shortly.';
    @endphp
    <title>Scheduled Maintenance — {{ $siteName }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet" crossorigin="anonymous">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            min-height: 100vh;
            background: radial-gradient(ellipse at 25% 20%, rgba(255, 102, 0, 0.15), transparent 55%),
                        radial-gradient(ellipse at 80% 80%, rgba(0, 102, 204, 0.14), transparent 55%),
                        #0d1b2a;
            color: #e2e8f0;
            font-family: 'Inter', sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        .tb-maint-card {
            max-width: 620px;
            width: 100%;
            background: rgba(22, 32, 50, 0.9);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 22px;
            padding: 48px 36px;
            text-align: center;
            box-shadow: 0 24px 64px rgba(0, 0, 0, 0.45);
        }
        .tb-maint-icon {
            width: 78px;
            height: 78px;
            border-radius: 20px;
            margin: 0 auto 22px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #ff6600, #ff8533);
            color: #ffffff;
            font-size: 2rem;
            box-shadow: 0 10px 28px rgba(255, 102, 0, 0.4);
        }
        .tb-maint-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(255, 102, 0, 0.16);
            color: #ff9f5a;
            border: 1px solid rgba(255, 102, 0, 0.35);
            padding: 6px 14px;
            border-radius: 50px;
            font-size: 0.78rem;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            margin-bottom: 16px;
        }
        .tb-maint-title {
            font-family: 'Poppins', sans-serif;
            font-size: 1.9rem;
            color: #ffffff;
            margin-bottom: 14px;
        }
        .tb-maint-desc {
            color: #94a3b8;
            font-size: 1rem;
            line-height: 1.75;
            margin-bottom: 28px;
        }
        .tb-maint-links {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            justify-content: center;
        }
        .tb-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 11px 22px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.9rem;
            text-decoration: none;
            border: 2px solid rgba(255, 255, 255, 0.18);
            color: #ffffff;
            transition: all 0.25s ease;
        }
        .tb-btn:hover {
            border-color: #ff6600;
            background: rgba(255, 102, 0, 0.14);
        }
        .tb-btn-primary {
            border-color: transparent;
            background: linear-gradient(135deg, #ff6600, #ff8533);
        }
    </style>
</head>
<body>
    <main class="tb-maint-card">
        <div class="tb-maint-icon"><i class="fa-solid fa-screwdriver-wrench"></i></div>
        <div>
            <span class="tb-maint-badge">
                <i class="fa-solid fa-circle-dot"></i> Maintenance Mode
            </span>
        </div>
        <h1 class="tb-maint-title">{{ $siteName }} is Upgrading</h1>
        <p class="tb-maint-desc">{{ $message }}</p>
        <div class="tb-maint-links">
            @if(!empty($settings['contact_email']))
                <a href="mailto:{{ $settings['contact_email'] }}" class="tb-btn tb-btn-primary">
                    <i class="fa-solid fa-envelope"></i> Email Support
                </a>
            @endif
            <a href="{{ url('/login') }}" class="tb-btn">
                <i class="fa-solid fa-lock"></i> Admin Login
            </a>
        </div>
    </main>
</body>
</html>
