<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Dashboard Admin Teman Abadi Makmur - Pengelolaan Pesanan & Laporan Toko">
    <title>Dashboard Admin – Abadi Makmur</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        :root {
            --sidebar-bg: #0e3852;
            --sidebar-border: #00a4e4;
            --sidebar-text: #8fa8b7;
            --sidebar-badge: #0b2537;
            --primary-crimson: #891b20;
            --primary-crimson-hover: #73161a;
            --dark-navy: #0e3852;
            --bg-page: #f3f6f9;
            --card-bg: #ffffff;
            --text-muted: #6b7f94;
            --text-subtle: #8fa8b7;
            --text-main: #1e293b;
            --chart-web: #0e3852;
            --chart-bot: #c27a80;
            --success-green: #167a3f;
            --success-bg: #eaf6ee;
            --warning-amber: #b45309;
            --warning-bg: #fef3c7;
            --info-blue: #0284c7;
            --info-bg: #e0f2fe;
            --border-light: #eef2f6;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: var(--bg-page);
            color: var(--text-main);
            min-height: 100vh;
            display: flex;
            overflow-x: hidden;
        }

        /* ── SIDEBAR ────────────────────────────────────────────────────────── */
        .sidebar {
            width: 240px;
            min-width: 240px;
            background: var(--sidebar-bg);
            border-right: 2px solid var(--sidebar-border);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 24px 16px;
            min-height: 100vh;
            position: sticky;
            top: 0;
            z-index: 50;
        }

        /* Logo Area */
        .sidebar-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 0 4px 28px 4px;
        }

        .brand-icon-box {
            width: 42px;
            height: 42px;
            background: #ffffff;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            padding: 3px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.12);
        }

        .brand-icon-box img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .brand-title {
            color: #ffffff;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.5px;
            line-height: 1.2;
            text-transform: uppercase;
        }

        .brand-subtitle {
            color: var(--sidebar-text);
            font-size: 11px;
            font-weight: 400;
            margin-top: 2px;
        }

        /* Navigation */
        .sidebar-nav {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 6px;
            flex: 1;
        }

        .nav-link {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 14px;
            border-radius: 8px;
            color: var(--sidebar-text);
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .nav-link:hover {
            color: #ffffff;
            background: rgba(255, 255, 255, 0.06);
        }

        .nav-link.active {
            background: var(--primary-crimson);
            color: #ffffff;
            font-weight: 600;
            box-shadow: 0 2px 6px rgba(137, 27, 32, 0.3);
        }

        .nav-content {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .nav-icon {
            width: 18px;
            height: 18px;
            flex-shrink: 0;
            stroke-width: 1.8;
        }

        .badge-count {
            background: var(--sidebar-badge);
            color: #ffffff;
            font-size: 11px;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 12px;
            min-width: 20px;
            text-align: center;
        }

        /* Bottom Logout */
        .sidebar-bottom {
            padding-top: 20px;
        }

        .logout-btn {
            background: none;
            border: none;
            color: var(--sidebar-text);
            font-size: 13px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            padding: 8px 12px;
            width: 100%;
            text-align: left;
            border-radius: 6px;
            transition: color 0.2s ease;
        }

        .logout-btn:hover {
            color: #ffffff;
            background: rgba(255, 255, 255, 0.05);
        }

        /* ── MAIN CONTENT ───────────────────────────────────────────────────── */
        .main-wrapper {
            flex: 1;
            min-width: 0;
            width: 100%;
            padding: 24px 32px 36px 32px;
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        /* Top Bar */
        .top-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 4px;
        }

        .header-title {
            font-size: 24px;
            font-weight: 700;
            color: var(--dark-navy);
            letter-spacing: -0.3px;
        }

        .header-meta {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .current-date {
            color: var(--text-muted);
            font-size: 12.5px;
            font-weight: 500;
        }

        .icon-btn-bell {
            width: 36px;
            height: 36px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #475569;
            cursor: pointer;
            position: relative;
            box-shadow: 0 1px 3px rgba(0,0,0,0.04);
            transition: background 0.15s ease;
        }

        .icon-btn-bell:hover {
            background: #f8fafc;
        }

        .bell-dot {
            position: absolute;
            top: 7px;
            right: 8px;
            width: 7px;
            height: 7px;
            background: #dc2626;
            border-radius: 50%;
            border: 1.5px solid #ffffff;
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .avatar-initials {
            width: 34px;
            height: 34px;
            background: #fae8dc;
            color: #9c4221;
            font-size: 12px;
            font-weight: 700;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .user-name {
            font-size: 13px;
            font-weight: 600;
            color: var(--dark-navy);
        }

        /* ── METRIC CARDS ───────────────────────────────────────────────────── */
        .metrics-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
        }

        .metric-card {
            background: var(--card-bg);
            border-radius: 12px;
            padding: 18px 22px;
            border: 1px solid var(--border-light);
            box-shadow: 0 1px 3px rgba(0,0,0,0.02);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .metric-label {
            font-size: 12.5px;
            color: var(--text-muted);
            font-weight: 500;
            margin-bottom: 8px;
        }

        .metric-value {
            font-size: 28px;
            font-weight: 800;
            line-height: 1.1;
            margin-bottom: 6px;
            letter-spacing: -0.5px;
        }

        .metric-value.navy { color: var(--dark-navy); }
        .metric-value.crimson { color: var(--primary-crimson); }
        .metric-value.green { color: var(--success-green); }

        .metric-sub {
            font-size: 11.5px;
            color: var(--text-subtle);
        }

        /* ── MIDDLE ROW ─────────────────────────────────────────────────────── */
        .middle-grid {
            display: grid;
            grid-template-columns: 1.6fr 1fr;
            gap: 16px;
        }

        /* Chart Card */
        .card-box {
            background: var(--card-bg);
            border-radius: 12px;
            padding: 20px 24px;
            border: 1px solid var(--border-light);
            box-shadow: 0 1px 3px rgba(0,0,0,0.02);
        }

        .card-header-flex {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 24px;
        }

        .card-title {
            font-size: 15px;
            font-weight: 700;
            color: var(--dark-navy);
        }

        .chart-legend {
            display: flex;
            align-items: center;
            gap: 14px;
            font-size: 12px;
            color: var(--text-muted);
        }

        .legend-item {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .legend-color-box {
            width: 10px;
            height: 10px;
            border-radius: 2px;
        }
        .color-web { background: var(--chart-web); }
        .color-bot { background: var(--chart-bot); }

        /* Chart Visual Container */
        .chart-container {
            height: 200px;
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 14px;
            padding: 10px 10px 0 10px;
        }

        .chart-bar-group {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            height: 100%;
            justify-content: flex-end;
        }

        .bar-total-label {
            font-size: 11px;
            color: var(--text-subtle);
            font-weight: 600;
            margin-bottom: 6px;
        }

        .stacked-bar {
            width: 100%;
            max-width: 54px;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            border-radius: 4px 4px 0 0;
            overflow: hidden;
            transition: transform 0.2s ease;
        }

        .stacked-bar:hover {
            transform: scaleY(1.02);
            filter: brightness(1.05);
        }

        .bar-segment-bot {
            background: var(--chart-bot);
            width: 100%;
            border-radius: 4px 4px 0 0;
        }

        .bar-segment-web {
            background: var(--chart-web);
            width: 100%;
            border-top: 1.5px solid #ffffff;
        }

        .chart-day-label {
            margin-top: 10px;
            font-size: 12px;
            color: var(--text-subtle);
            font-weight: 500;
        }

        /* Order ID Check Card */
        .check-order-card {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .check-subtitle {
            font-size: 12px;
            color: var(--text-subtle);
            margin: 4px 0 16px 0;
        }

        .check-input-group {
            display: flex;
            gap: 8px;
            margin-bottom: 14px;
        }

        .check-input {
            flex: 1;
            background: #f1f5f9;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 10px 14px;
            font-size: 13.5px;
            font-weight: 700;
            color: var(--dark-navy);
            letter-spacing: 0.5px;
            outline: none;
            transition: border-color 0.2s ease;
        }

        .check-input:focus {
            border-color: var(--dark-navy);
            background: #ffffff;
        }

        .btn-check {
            background: var(--dark-navy);
            color: #ffffff;
            font-size: 13px;
            font-weight: 600;
            border: none;
            border-radius: 8px;
            padding: 0 18px;
            cursor: pointer;
            transition: background 0.2s ease;
        }

        .btn-check:hover {
            background: #092638;
        }

        /* Result Box */
        .check-result-box {
            background: var(--success-bg);
            border: 1px solid #c7ebd1;
            border-radius: 8px;
            padding: 12px 16px;
            margin-bottom: 16px;
            transition: opacity 0.3s ease;
        }

        .result-status {
            color: var(--success-green);
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 3px;
        }

        .result-details {
            color: #276749;
            font-size: 12px;
            font-weight: 500;
        }

        .btn-pickup-complete {
            background: var(--primary-crimson);
            color: #ffffff;
            font-size: 13.5px;
            font-weight: 700;
            border: none;
            border-radius: 8px;
            width: 100%;
            padding: 12px;
            cursor: pointer;
            box-shadow: 0 2px 6px rgba(137, 27, 32, 0.25);
            transition: background 0.2s ease, transform 0.1s ease;
        }

        .btn-pickup-complete:hover {
            background: var(--primary-crimson-hover);
        }

        .btn-pickup-complete:active {
            transform: scale(0.99);
        }

        /* ── RECENT ORDERS TABLE ────────────────────────────────────────────── */
        .live-tag {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            color: #16a34a;
            font-size: 12px;
            font-weight: 600;
            margin-left: 6px;
        }

        .live-dot {
            width: 6px;
            height: 6px;
            background: #16a34a;
            border-radius: 50%;
            animation: pulse-live 1.8s infinite;
        }

        @keyframes pulse-live {
            0% { transform: scale(0.95); opacity: 0.8; }
            50% { transform: scale(1.3); opacity: 1; }
            100% { transform: scale(0.95); opacity: 0.8; }
        }

        .link-all-orders {
            color: var(--primary-crimson);
            font-size: 12.5px;
            font-weight: 700;
            text-decoration: none;
            transition: opacity 0.15s ease;
        }

        .link-all-orders:hover {
            opacity: 0.85;
            text-decoration: underline;
        }

        .orders-table-wrapper {
            margin-top: 14px;
            overflow-x: auto;
        }

        .orders-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        .orders-table th {
            color: var(--text-muted);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            padding: 10px 14px;
            border-bottom: 1px solid #f1f5f9;
        }

        .orders-table td {
            padding: 13px 14px;
            font-size: 12.5px;
            border-bottom: 1px solid #f8fafc;
            vertical-align: middle;
        }

        .orders-table tr:last-child td {
            border-bottom: none;
        }

        .orders-table tr:hover td {
            background-color: #fbfcfe;
        }

        .order-id-cell {
            color: var(--dark-navy);
            font-weight: 700;
            letter-spacing: 0.2px;
        }

        .customer-cell {
            color: #334155;
            font-weight: 500;
        }

        .source-cell {
            color: #475569;
        }

        .total-cell {
            color: var(--dark-navy);
            font-weight: 700;
        }

        .time-cell {
            color: var(--text-muted);
            font-size: 12px;
        }

        /* Status Pills */
        .status-pill {
            display: inline-block;
            font-size: 11px;
            font-weight: 700;
            padding: 4px 12px;
            border-radius: 9999px;
            white-space: nowrap;
        }

        .pill-process {
            background: var(--info-bg);
            color: var(--info-blue);
        }

        .pill-pending {
            background: var(--warning-bg);
            color: var(--warning-amber);
        }

        .pill-ready {
            background: var(--success-bg);
            color: var(--success-green);
        }

        /* Toast notification */
        .toast-notification {
            position: fixed;
            bottom: 24px;
            right: 24px;
            background: #1e293b;
            color: #ffffff;
            padding: 12px 20px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 500;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            display: none;
            align-items: center;
            gap: 8px;
            z-index: 1000;
            animation: fadeInToast 0.3s ease;
        }

        @keyframes fadeInToast {
            from { transform: translateY(12px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        /* Responsive styling */
        @media (max-width: 1024px) {
            .metrics-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .middle-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            body {
                flex-direction: column;
            }
            .sidebar {
                width: 100%;
                min-height: auto;
                position: static;
                border-right: none;
                border-bottom: 2px solid var(--sidebar-border);
            }
            .main-wrapper {
                padding: 16px;
            }
            .metrics-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

    <!-- ── SIDEBAR ─────────────────────────────────────────────────────────── -->
    <aside class="sidebar">
        <div>
            <!-- Logo & Brand Header -->
            <div class="sidebar-brand">
                <div class="brand-icon-box">
                    <img src="{{ asset('images/logo.png') }}" alt="Abadi Makmur Logo">
                </div>
                <div>
                    <div class="brand-title">ABADI MAKMUR</div>
                    <div class="brand-subtitle">Admin</div>
                </div>
            </div>

            <!-- Navigation Menu -->
            <ul class="sidebar-nav">
                <!-- Dashboard (Active) -->
                <li>
                    <a href="{{ route('admin.dashboard') }}" class="nav-link active">
                        <div class="nav-content">
                            <!-- Dashboard 4 squares icon -->
                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                <rect x="3" y="3" width="7" height="7" rx="1.5" stroke="currentColor" fill="currentColor"/>
                                <rect x="14" y="3" width="7" height="7" rx="1.5" stroke="currentColor" fill="currentColor"/>
                                <rect x="14" y="14" width="7" height="7" rx="1.5" stroke="currentColor" fill="currentColor"/>
                                <rect x="3" y="14" width="7" height="7" rx="1.5" stroke="currentColor" fill="currentColor"/>
                            </svg>
                            <span>Dashboard</span>
                        </div>
                    </a>
                </li>

                <!-- Pesanan -->
                <li>
                    <a href="#" class="nav-link">
                        <div class="nav-content">
                            <!-- Mobile / Document icon -->
                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                <rect x="5" y="2" width="14" height="20" rx="2" stroke-width="2"/>
                                <line x1="12" y1="18" x2="12.01" y2="18" stroke-width="2.5" stroke-linecap="round"/>
                            </svg>
                            <span>Pesanan</span>
                        </div>
                    </a>
                </li>

                <!-- Pesanan Cetak -->
                <li>
                    <a href="#" class="nav-link">
                        <div class="nav-content">
                            <!-- Printer icon -->
                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                <path d="M6 9V2h12v7" stroke-width="2" stroke-linecap="round"/>
                                <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2" stroke-width="2"/>
                                <rect x="6" y="14" width="12" height="8" rx="1" stroke-width="2"/>
                            </svg>
                            <span>Pesanan Cetak</span>
                        </div>
                    </a>
                </li>

                <!-- Katalog Produk -->
                <li>
                    <a href="#" class="nav-link">
                        <div class="nav-content">
                            <!-- 3D Box icon -->
                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z" stroke-width="2"/>
                                <polyline points="3.27 6.96 12 12.01 20.73 6.96" stroke-width="2"/>
                                <line x1="12" y1="22.08" x2="12" y2="12" stroke-width="2"/>
                            </svg>
                            <span>Katalog Produk</span>
                        </div>
                    </a>
                </li>

                <!-- Pengaturan -->
                <li>
                    <a href="#" class="nav-link">
                        <div class="nav-content">
                            <!-- Crosshair / settings icon -->
                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                <circle cx="12" cy="12" r="3" stroke-width="2"/>
                                <line x1="12" y1="2" x2="12" y2="6" stroke-width="2" stroke-linecap="round"/>
                                <line x1="12" y1="18" x2="12" y2="22" stroke-width="2" stroke-linecap="round"/>
                                <line x1="2" y1="12" x2="6" y2="12" stroke-width="2" stroke-linecap="round"/>
                                <line x1="18" y1="12" x2="22" y2="12" stroke-width="2" stroke-linecap="round"/>
                            </svg>
                            <span>Pengaturan</span>
                        </div>
                    </a>
                </li>
            </ul>
        </div>

        <!-- Bottom: Keluar -->
        <div class="sidebar-bottom">
            <form method="POST" action="{{ route('admin.logout') }}" id="logout-form">
                @csrf
                <button type="submit" class="logout-btn">
                    <span>Keluar</span>
                </button>
            </form>
        </div>
    </aside>

    <!-- ── MAIN CONTENT ─────────────────────────────────────────────────────── -->
    <main class="main-wrapper">

        <!-- Top Header -->
        <header class="top-header">
            <h1 class="header-title">Dashboard</h1>
            <div class="header-meta">
                <span class="current-date">{{ $todayDate ?? 'Selasa, 20 Okt 2026' }}</span>
                <button class="icon-btn-bell" title="Notifikasi" aria-label="Notifikasi">
                    <!-- Bell Icon -->
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                        <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                    </svg>
                    <span class="bell-dot"></span>
                </button>
                <div class="user-profile">
                    <div class="avatar-initials">AD</div>
                    <span class="user-name">{{ Auth::user()->name ?? 'Admin Toko' }}</span>
                </div>
            </div>
        </header>

        <!-- Metric Cards Grid (4 Columns) -->
        <section class="metrics-grid">
            <!-- Card 1: Pesanan hari ini -->
            <div class="metric-card">
                <div class="metric-label">Pesanan hari ini</div>
                <div class="metric-value navy">{{ $metrics['orders_today'] ?? 18 }}</div>
                <div class="metric-sub">{{ $metrics['orders_today_web'] ?? 12 }} web · {{ $metrics['orders_today_bot'] ?? 6 }} chatbot</div>
            </div>

            <!-- Card 2: Menunggu verifikasi -->
            <div class="metric-card">
                <div class="metric-label">Menunggu verifikasi</div>
                <div class="metric-value crimson">{{ $metrics['pending_verification'] ?? 4 }}</div>
                <div class="metric-sub">Bukti QRIS perlu dicek</div>
            </div>

            <!-- Card 3: Siap diambil -->
            <div class="metric-card">
                <div class="metric-label">Siap diambil</div>
                <div class="metric-value green">{{ $metrics['ready_for_pickup'] ?? 6 }}</div>
                <div class="metric-sub">Menunggu pelanggan datang</div>
            </div>

            <!-- Card 4: Pendapatan hari ini -->
            <div class="metric-card">
                <div class="metric-label">Pendapatan hari ini</div>
                <div class="metric-value navy">{{ $metrics['revenue_today'] ?? 'Rp1,24 jt' }}</div>
                <div class="metric-sub">Dari {{ $metrics['revenue_orders_count'] ?? 14 }} pesanan lunas</div>
            </div>
        </section>

        <!-- Middle Row: Chart & Pick-up Checker -->
        <section class="middle-grid">
            <!-- Left: Pesanan 7 hari terakhir -->
            <div class="card-box">
                <div class="card-header-flex">
                    <h2 class="card-title">Pesanan 7 hari terakhir</h2>
                    <div class="chart-legend">
                        <div class="legend-item">
                            <span class="legend-color-box color-web"></span>
                            <span>Web</span>
                        </div>
                        <div class="legend-item">
                            <span class="legend-color-box color-bot"></span>
                            <span>Chatbot</span>
                        </div>
                    </div>
                </div>

                <!-- Stacked Bar Chart -->
                <div class="chart-container">
                    @php
                        // Scale factors: max value is ~32 to leave breathing room
                        $maxChartVal = 32;
                        $chartHeight = 150; // px for bar height
                    @endphp

                    @foreach($chartData as $item)
                        @php
                            $webHeight = round(($item['web'] / $maxChartVal) * $chartHeight);
                            $botHeight = round(($item['chatbot'] / $maxChartVal) * $chartHeight);
                        @endphp
                        <div class="chart-bar-group" title="Total {{ $item['total'] }} (Web: {{ $item['web'] }}, Chatbot: {{ $item['chatbot'] }})">
                            <span class="bar-total-label">{{ $item['total'] }}</span>
                            <div class="stacked-bar">
                                <div class="bar-segment-bot" style="height: {{ $botHeight }}px;"></div>
                                <div class="bar-segment-web" style="height: {{ $webHeight }}px;"></div>
                            </div>
                            <span class="chart-day-label">{{ $item['day'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Right: Cek Order ID (pick-up) -->
            <div class="card-box check-order-card">
                <div>
                    <h2 class="card-title">Cek Order ID (pick-up)</h2>
                    <p class="check-subtitle">Ketik atau scan Order ID dari nota pelanggan.</p>

                    <div class="check-input-group">
                        <input type="text" id="orderIdInput" class="check-input" value="AM-241018-0163" placeholder="Contoh: AM-241018-0163">
                        <button type="button" class="btn-check" id="btnCheckOrder">Cek</button>
                    </div>

                    <!-- Result Box -->
                    <div class="check-result-box" id="pickupResultBox">
                        <div class="result-status" id="resultStatusText">Valid · Siap Diambil</div>
                        <div class="result-details" id="resultDetailsText">Ainun Rara · Cetak 40 hal · Lunas Rp12.000</div>
                    </div>
                </div>

                <!-- Action Button -->
                <button type="button" class="btn-pickup-complete" id="btnMarkComplete">Tandai Selesai Diambil</button>
            </div>
        </section>

        <!-- Bottom Row: Pesanan Masuk Live Table -->
        <section class="card-box">
            <div class="card-header-flex" style="margin-bottom: 6px;">
                <div style="display: flex; align-items: center;">
                    <h2 class="card-title">Pesanan masuk</h2>
                    <span class="live-tag">
                        <span class="live-dot"></span> live
                    </span>
                </div>
                <a href="#" class="link-all-orders">Semua pesanan &rarr;</a>
            </div>

            <div class="orders-table-wrapper">
                <table class="orders-table">
                    <thead>
                        <tr>
                            <th>ORDER ID</th>
                            <th>PELANGGAN</th>
                            <th>SUMBER</th>
                            <th>TOTAL</th>
                            <th>STATUS</th>
                            <th>WAKTU</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($recentOrders as $order)
                            <tr>
                                <td class="order-id-cell">{{ $order['order_id'] }}</td>
                                <td class="customer-cell">{{ $order['customer'] }}</td>
                                <td class="source-cell">{{ $order['source'] }}</td>
                                <td class="total-cell">{{ $order['total'] }}</td>
                                <td>
                                    @if($order['status_type'] === 'process')
                                        <span class="status-pill pill-process">{{ $order['status'] }}</span>
                                    @elseif($order['status_type'] === 'pending')
                                        <span class="status-pill pill-pending">{{ $order['status'] }}</span>
                                    @elseif($order['status_type'] === 'ready')
                                        <span class="status-pill pill-ready">{{ $order['status'] }}</span>
                                    @else
                                        <span class="status-pill pill-process">{{ $order['status'] }}</span>
                                    @endif
                                </td>
                                <td class="time-cell">{{ $order['time'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

    </main>

    <!-- Toast Notification -->
    <div id="toastNotification" class="toast-notification">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#22c55e" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="20 6 9 17 4 12"></polyline>
        </svg>
        <span id="toastMessage">Pesanan berhasil ditandai selesai diambil!</span>
    </div>

    <!-- Interactive script for demo functionality -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const btnCheck = document.getElementById('btnCheckOrder');
            const inputOrder = document.getElementById('orderIdInput');
            const resultBox = document.getElementById('pickupResultBox');
            const statusText = document.getElementById('resultStatusText');
            const detailsText = document.getElementById('resultDetailsText');
            const btnComplete = document.getElementById('btnMarkComplete');
            const toast = document.getElementById('toastNotification');
            const toastMsg = document.getElementById('toastMessage');

            function showToast(message) {
                toastMsg.textContent = message;
                toast.style.display = 'flex';
                setTimeout(() => {
                    toast.style.display = 'none';
                }, 3000);
            }

            btnCheck.addEventListener('click', function () {
                const val = inputOrder.value.trim().toUpperCase();
                if (!val) {
                    showToast('Silakan masukkan Order ID terlebih dahulu');
                    return;
                }

                if (val.includes('0163') || val.includes('AM-')) {
                    resultBox.style.display = 'block';
                    resultBox.style.background = '#eaf6ee';
                    resultBox.style.borderColor = '#c7ebd1';
                    statusText.style.color = '#167a3f';
                    statusText.textContent = 'Valid · Siap Diambil';
                    detailsText.style.color = '#276749';
                    detailsText.textContent = 'Ainun Rara · Cetak 40 hal · Lunas Rp12.000';
                    btnComplete.style.display = 'block';
                } else {
                    resultBox.style.display = 'block';
                    resultBox.style.background = '#fef2f2';
                    resultBox.style.borderColor = '#fecaca';
                    statusText.style.color = '#dc2626';
                    statusText.textContent = 'Order ID Tidak Ditemukan';
                    detailsText.style.color = '#991b1b';
                    detailsText.textContent = 'Periksa kembali Order ID dari nota pelanggan.';
                }
            });

            btnComplete.addEventListener('click', function () {
                const orderId = inputOrder.value.trim();
                statusText.textContent = 'Selesai · Sudah Diambil';
                statusText.style.color = '#0284c7';
                resultBox.style.background = '#e0f2fe';
                resultBox.style.borderColor = '#bae6fd';
                detailsText.style.color = '#0369a1';
                detailsText.textContent = `${orderId} telah diserahkan kepada pelanggan.`;
                showToast(`Pesanan ${orderId} berhasil ditandai selesai diambil!`);
            });
        });
    </script>
</body>
</html>
