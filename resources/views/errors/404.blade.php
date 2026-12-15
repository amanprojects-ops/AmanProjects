<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, follow">
    <title>404 — Page Not Found | AmanProjects</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet" crossorigin="anonymous">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            min-height: 100vh;
            background: radial-gradient(ellipse at 25% 20%, rgba(255, 102, 0, 0.14), transparent 55%),
                        radial-gradient(ellipse at 80% 80%, rgba(0, 102, 204, 0.14), transparent 55%),
                        #0d1b2a;
            color: #e2e8f0;
            font-family: 'Inter', sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        .tb-err-card {
            max-width: 620px;
            width: 100%;
            background: rgba(22, 32, 50, 0.88);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 22px;
            padding: 48px 36px;
            text-align: center;
            box-shadow: 0 24px 64px rgba(0, 0, 0, 0.45);
        }
        .tb-err-code {
            font-family: 'Poppins', sans-serif;
            font-size: clamp(4.5rem, 12vw, 7rem);
            font-weight: 800;
            line-height: 1;
            background: linear-gradient(135deg, #ff6600, #ff9f5a);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 14px;
        }
        .tb-err-title {
            font-family: 'Poppins', sans-serif;
            font-size: 1.65rem;
            color: #ffffff;
            margin-bottom: 12px;
        }
        .tb-err-desc {
            color: #94a3b8;
            font-size: 1rem;
            line-height: 1.7;
            margin-bottom: 30px;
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
        .tb-btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 26px rgba(255, 102, 0, 0.55);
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
        <div class="tb-err-code">404</div>
        <h1 class="tb-err-title">Page Not Found</h1>
        <p class="tb-err-desc">
            The page you are looking for may have moved, been renamed, or does not exist. Explore our services, tutorials, or head back to the homepage.
        </p>
        <div class="tb-err-actions">
            <a href="{{ url('/') }}" class="tb-btn tb-btn-primary">
                <i class="fa-solid fa-house"></i> Go to Homepage
            </a>
            <a href="{{ url('/services') }}" class="tb-btn tb-btn-outline">
                <i class="fa-solid fa-layer-group"></i> Explore Services
            </a>
            <a href="{{ url('/contact') }}" class="tb-btn tb-btn-outline">
                <i class="fa-solid fa-envelope"></i> Contact Us
            </a>
        </div>
    </main>
</body>
</html>
