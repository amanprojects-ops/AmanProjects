<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>403 — Access Restricted | AmanProjects</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet" crossorigin="anonymous">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            min-height: 100vh;
            background: radial-gradient(ellipse at 25% 20%, rgba(255, 102, 0, 0.14), transparent 55%),
                        radial-gradient(ellipse at 80% 80%, rgba(220, 38, 38, 0.12), transparent 55%),
                        #0d1b2a;
            color: #e2e8f0;
            font-family: 'Inter', sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        .tb-err-card {
            max-width: 600px;
            width: 100%;
            background: rgba(22, 32, 50, 0.9);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 22px;
            padding: 48px 36px;
            text-align: center;
            box-shadow: 0 24px 64px rgba(0, 0, 0, 0.45);
        }
        .tb-err-icon {
            width: 72px;
            height: 72px;
            border-radius: 18px;
            margin: 0 auto 20px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: rgba(255, 102, 0, 0.16);
            color: #ff6600;
            font-size: 2rem;
        }
        .tb-err-code {
            font-family: 'Poppins', sans-serif;
            font-size: 1rem;
            font-weight: 700;
            color: #ff8533;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            margin-bottom: 8px;
        }
        .tb-err-title {
            font-family: 'Poppins', sans-serif;
            font-size: 1.75rem;
            color: #ffffff;
            margin-bottom: 12px;
        }
        .tb-err-desc {
            color: #94a3b8;
            font-size: 0.98rem;
            line-height: 1.7;
            margin-bottom: 28px;
        }
        .tb-err-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            justify-content: center;
        }
        .tb-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 24px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.94rem;
            text-decoration: none;
            transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
        }
        .tb-btn-primary {
            background: linear-gradient(135deg, #ff6600, #ff8533);
            color: #ffffff;
            box-shadow: 0 6px 20px rgba(255, 102, 0, 0.38);
        }
        .tb-btn-outline {
            border: 2px solid rgba(255, 255, 255, 0.2);
            color: #ffffff;
        }
        .tb-btn-outline:hover {
            border-color: #ff6600;
            background: rgba(255, 102, 0, 0.12);
        }
    </style>
</head>
<body>
    <main class="tb-err-card">
        <div class="tb-err-icon"><i class="fa-solid fa-shield-halved"></i></div>
        <div class="tb-err-code">Error 403</div>
        <h1 class="tb-err-title">Access Forbidden</h1>
        <p class="tb-err-desc">
            You do not have permission to view this resource. If you believe this is unexpected, please sign in with an authorized account or contact support.
        </p>
        <div class="tb-err-actions">
            <a href="{{ url('/') }}" class="tb-btn tb-btn-primary">
                <i class="fa-solid fa-house"></i> Back to Home
            </a>
            <a href="{{ url('/login') }}" class="tb-btn tb-btn-outline">
                <i class="fa-solid fa-right-to-bracket"></i> Admin Login
            </a>
        </div>
    </main>
</body>
</html>
