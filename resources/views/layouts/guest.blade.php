<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>XPlay Login</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        :root {
            --border: rgba(240, 192, 64, 0.18);
        }

        body {
            background: linear-gradient(135deg, #000000, #1a1a1a);
            min-height: 100vh;
        }

        .sidebar-header {
            padding: 12px 0 18px;
            margin-bottom: 20px;
            border-bottom: 1px solid var(--border);
        }

        .meters-eyebrow-sidebar {
            font-size: 40px;
            font-weight: 700;
            letter-spacing: 0.08em;
            line-height: 1.1;
            color: #f8fafc;
        }

        .meters-eyebrow-sidebar .brand-accent {
            color: #38bdf8;
        }
    </style>
    @stack('styles')
</head>
<body>

@hasSection('content')
    @yield('content')
@else
    {{ $slot ?? '' }}
@endif

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
