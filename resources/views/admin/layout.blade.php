<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin – @yield('title', 'Dashboard')</title>
    <style>
        /* Premium dark‑mode friendly design */
        :root {
            --primary: hsl(210, 70%, 55%);
            --bg: hsl(210, 20%, 10%);
            --card: hsl(210, 20%, 15%);
            --text: hsl(0, 0%, 90%);
            --border: hsl(210, 10%, 30%);
        }
        body {
            margin: 0;
            font-family: 'Inter', system-ui, sans-serif;
            background: var(--bg);
            color: var(--text);
        }
        a { color: var(--primary); text-decoration: none; }
        a:hover { text-decoration: underline; }
        .sidebar {
            position: fixed;
            top: 0; left: 0;
            height: 100vh;
            width: 240px;
            background: var(--card);
            padding: 2rem 1rem;
            box-shadow: 2px 0 6px rgba(0,0,0,0.4);
        }
        .sidebar a {
            display: block;
            padding: 0.75rem 1rem;
            margin-bottom: 0.5rem;
            border-radius: 6px;
            transition: background 0.2s;
        }
        .sidebar a:hover, .sidebar a.active {
            background: var(--primary);
            color: #fff;
        }
        .main {
            margin-left: 260px; /* sidebar + gap */
            padding: 2rem;
        }
        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }
        header h1 {
            font-size: 1.75rem;
            margin: 0;
        }
        .card {
            background: var(--card);
            border-radius: 8px;
            padding: 1.5rem;
            box-shadow: 0 2px 6px rgba(0,0,0,0.3);
        }
        .btn {
            display: inline-block;
            background: var(--primary);
            color: #fff;
            padding: 0.5rem 1rem;
            border-radius: 4px;
            cursor: pointer;
            transition: background 0.2s;
        }
        .btn:hover { background: hsl(210, 70%, 45%); }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 0.75rem; text-align: left; }
        thead { background: var(--bg); }
        tbody tr:nth-child(even) { background: rgba(255,255,255,0.02); }
    </style>
</head>
<body>
    <nav class="sidebar">
        <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">Dashboard</a>
        <a href="{{ route('admin.treasury.index') }}" class="{{ request()->routeIs('admin.treasury.*') ? 'active' : '' }}">Treasury</a>
        <a href="{{ route('admin.sales.report') }}" class="{{ request()->routeIs('admin.sales.*') ? 'active' : '' }}">Laporan Penjualan</a>
        <a href="{{ route('admin.commission.index') ?? '#'}}" class="{{ request()->routeIs('admin.commission.*') ? 'active' : '' }}">Komisi Admin</a>
        <a href="{{ route('admin.payouts.index') }}" class="{{ request()->routeIs('admin.payouts.*') ? 'active' : '' }}">Pencairan Dana</a>
        <a href="{{ route('admin.logout') }}" style="margin-top:2rem; color:#e74c3c;">Keluar</a>
    </nav>
    <main class="main">
        <header>
            <h1>@yield('title', 'Admin Panel')</h1>
        </header>
        <section class="card">
            @yield('content')
        </section>
    </main>
</body>
</html>
