<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style data-editorial-theme="warm-minimal">
    :root {
        --bg: #FAF8F5 !important;
        --surface: #FFFFFF !important;
        --surface2: #F2EDE6 !important;
        --card: #FFFFFF !important;
        --text: #1A1A1A !important;
        --text2: #57534E !important;
        --muted: #57534E !important;
        --border: #E7E2DA !important;
        --dark: #1C1917 !important;
        --accent: #B91C1C !important;
        --accent-dark: #991B1B !important;
    }
    html { scroll-behavior: smooth; color-scheme: light; }
    body {
        font-family: "Plus Jakarta Sans", ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif !important;
        background-color: #FAF8F5 !important;
        color: #1A1A1A !important;
        -webkit-font-smoothing: antialiased;
    }
    :is(a, button, input, select, textarea):focus-visible {
        outline: 2px solid #B91C1C !important;
        outline-offset: 2px;
    }
    .sidebar { background: #1C1917 !important; }
    .sidebar-brand { border-bottom-color: #292524 !important; }
    .sidebar-nav a { color: #E7E5E4 !important; border-radius: 8px; margin: 2px 10px; padding: 10px 12px !important; }
    .sidebar-nav a:hover, .sidebar-nav a.active { background: #B91C1C !important; color: #FFFFFF !important; }
    .sidebar-footer { border-top-color: #292524 !important; }
    .card, .section, .stat-card, .filter-bar, .order-card, .item, .box, .panel {
        border-radius: 12px !important;
        border-color: #E7E2DA !important;
    }
    input:not([type=checkbox]):not([type=radio]), select, textarea {
        border-radius: 8px !important;
        border-color: #D6CEC2 !important;
    }
    .btn, .btn-primary, .btn-secondary, .btn-dark, .btn-outline, .btn-register, .btn-login {
        border-radius: 8px !important;
    }
    @media (max-width: 900px) {
        .sidebar { position: static !important; width: 100% !important; height: auto !important; padding: 14px 0 !important; }
        .sidebar-footer { position: static !important; }
        .sidebar-nav { display: flex; flex-wrap: wrap; gap: 4px; padding: 8px !important; }
        .sidebar-nav a { margin: 0 !important; padding: 8px 10px !important; font-size: 12px !important; }
        .main { margin-left: 0 !important; padding: 18px 16px !important; }
    }
    @media (prefers-reduced-motion: reduce) {
        *, *::before, *::after { animation-duration: 0.01ms !important; transition-duration: 0.01ms !important; }
    }
</style>
