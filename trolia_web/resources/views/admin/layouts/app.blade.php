<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Trolia Admin')</title>
    <link rel="icon" type="image/png" href="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('images/trolia_logo.png'))) }}">
    <!-- Google Fonts: Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,400;14..32,500;14..32,600;14..32,700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --trolia-primary: #2DB523;
            --trolia-secondary: #FFFFFF;
            --trolia-tertiary: #2DB523;
            --trolia-accent: #FFB800;
            --trolia-danger: #DC3545;
            --layout-bg: #f8f9fa;
            --sidebar-text: #333333;
        }

        * {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
        }

        body {
            background-color: var(--layout-bg);
            min-height: 100vh;
            margin: 0;
        }

        /* Navbar */
        .navbar {
            position: sticky;
            top: 0;
            z-index: 1040;
            background-color: var(--trolia-primary);
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.12);
            border-bottom: 1px solid rgba(255, 255, 255, 0.18);
        }
        .navbar .navbar-brand img {
            height: 32px;
            object-fit: contain;
        }
        .navbar-avatar {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: rgba(255,255,255,0.25);
            border: 2px solid rgba(255,255,255,0.6);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 14px;
            color: #fff;
            margin-right: 8px;
            flex-shrink: 0;
        }
        .navbar-user {
            color: var(--trolia-secondary);
            margin-left: 0.75rem;
            font-weight: 500;
        }
        .navbar .navbar-brand,
        .navbar .navbar-text,
        .navbar .btn-logout,
        .navbar .btn-logout i {
            color: var(--trolia-secondary) !important;
        }
        .navbar .navbar-brand {
            font-weight: 700;
            font-size: 1.35rem;
        }

        /* Admin modern clean pagination */
        .pagination-wrapper {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            padding: 14px 0 4px 0;
            width: 100%;
        }
        .pagination-info {
            font-size: 13px;
            color: #64748B;
            font-weight: 500;
        }
        .pagination-info .fw-bold {
            color: #1E293B;
            font-weight: 600;
        }
        .pagination {
            display: flex;
            align-items: center;
            gap: 5px;
            margin-bottom: 0;
            padding-left: 0;
            list-style: none;
        }
        .pagination .page-item {
            margin: 0;
        }
        .pagination .page-link {
            min-width: 36px;
            height: 36px;
            padding: 0 11px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
            font-weight: 500;
            color: #475569;
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 8px !important;
            text-decoration: none;
            transition: all 0.15s ease-in-out;
            box-shadow: 0 1px 2px rgba(0,0,0,0.03);
        }
        .pagination .page-link:hover {
            color: #1E293B;
            background: #F1F5F9;
            border-color: #CBD5E1;
            transform: translateY(-1px);
        }
        .pagination .page-item.active .page-link {
            background: #2DB523 !important;
            border-color: #2DB523 !important;
            color: #FFFFFF !important;
            font-weight: 600;
            box-shadow: 0 2px 6px rgba(45, 181, 35, 0.25) !important;
            cursor: default;
            transform: none;
        }
        .pagination .page-item.disabled .page-link {
            color: #94A3B8 !important;
            background: #F8FAFC !important;
            border-color: #E2E8F0 !important;
            opacity: 0.75;
            cursor: not-allowed;
            box-shadow: none !important;
            transform: none;
        }

        /* Layout wrapper */
        .layout-wrapper {
            display: flex;
            min-height: calc(100vh - 56px);
        }

        /* Sidebar */
        .sidebar {
            position: sticky;
            top: var(--admin-navbar-height, 58px);
            width: 250px;
            height: calc(100vh - var(--admin-navbar-height, 58px));
            background-color: var(--trolia-secondary);
            flex-shrink: 0;
            align-self: flex-start;
            overflow-y: auto;
            overscroll-behavior: contain;
            box-shadow: 2px 0 8px rgba(0, 0, 0, 0.08);
            display: flex;
            flex-direction: column;
        }
        .sidebar-menu-title {
            color: var(--trolia-primary);
            font-weight: 700;
            font-size: 0.75rem;
            letter-spacing: 0.08em;
            padding: 1.25rem 1.5rem 0.75rem;
        }
        .sidebar .nav-link {
            color: var(--trolia-primary);
            border-left: 4px solid transparent;
            padding: 0.85rem 1.5rem;
            font-weight: 500;
            transition: background-color 0.2s, border-color 0.2s;
        }
        .sidebar .nav-link i {
            color: var(--trolia-primary);
            margin-right: 0.75rem;
            width: 20px;
            text-align: center;
        }
        .sidebar .nav-link:hover {
            background-color: #E8F5E9;
            border-left-color: var(--trolia-primary);
            color: var(--trolia-primary);
        }
        .sidebar .nav-link:hover i {
            color: var(--trolia-primary);
        }
        .sidebar .nav-link.active {
            background-color: var(--trolia-primary);
            border-left: 4px solid var(--trolia-primary);
            color: #FFFFFF;
            font-weight: 700;
        }
        .sidebar .nav-link.active i {
            color: #FFFFFF;
        }

        /* Main content */
        .main-content {
            flex: 1;
            padding: 2rem;
            background-color: var(--layout-bg);
        }
        .admin-detail-back {
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            border-radius: 8px;
            white-space: nowrap;
        }

        /* Card styling */
        .card {
            background-color: var(--trolia-secondary);
            border: 1px solid rgba(0, 0, 0, 0.04);
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
            border-radius: 1rem !important;
            overflow: hidden;
        }
        .card-header {
            background-color: var(--trolia-primary) !important;
            color: white !important;
            border-bottom: none;
            padding: 1rem 1.5rem;
        }
        .card-header h5, .card-header .card-title {
            color: white !important;
            margin-bottom: 0;
            font-weight: 600;
        }

        /* Form controls */
        .form-control, .form-select {
            border-radius: 0.5rem;
            border: 1px solid #e2e8f0;
            padding: 0.5rem 0.75rem;
            transition: all 0.2s;
        }
        .form-control:focus, .form-select:focus {
            border-color: var(--trolia-primary);
            box-shadow: 0 0 0 3px rgba(45, 181, 35, 0.2);
            outline: none;
        }

        /* Button umum */
        .btn, button, a.btn-tambah, .tab-btn {
            transition: all 0.2s ease;
        }
        .btn-secondary {
            background-color: transparent !important;
            border: 1px solid #cbd5e1 !important;
            color: #475569 !important;
        }
        .btn-secondary:hover {
            background-color: #f1f5f9 !important;
            border-color: #94a3b8 !important;
            color: #1e293b !important;
        }

        .text-trolia-primary {
            color: var(--trolia-primary) !important;
        }
        .bg-trolia-primary {
            background-color: var(--trolia-primary) !important;
            border-color: var(--trolia-primary) !important;
            color: #ffffff !important;
        }

        .text-primary {
            color: var(--trolia-primary) !important;
        }
        .bg-primary {
            background-color: var(--trolia-primary) !important;
            border-color: var(--trolia-primary) !important;
        }

        .btn-trolia {
            background-color: var(--trolia-primary) !important;
            border-color: var(--trolia-primary) !important;
            color: #ffffff !important;
            font-weight: 500;
        }
        .btn-trolia:hover,
        .btn-trolia:focus {
            background-color: #22691c !important;
            border-color: #22691c !important;
            color: #ffffff !important;
            box-shadow: 0 0 0 3px rgba(45, 181, 35, 0.25);
        }
        .btn-trolia:active {
            background-color: #1a5a1b !important;
            border-color: #1a5a1b !important;
            color: #ffffff !important;
        }

        .table-header-green thead {
            background-color: var(--trolia-primary) !important;
        }
        .table-header-green thead tr {
            background-color: var(--trolia-primary) !important;
        }
        .table-header-green thead tr th,
        .table-header-green thead th {
            background-color: var(--trolia-primary) !important;
            color: white !important;
            font-weight: 600 !important;
            border: none !important;
            vertical-align: middle;
            padding: 1rem 0.75rem;
        }

        .btn-icon {
            background: transparent;
            border: none;
            padding: 0.25rem 0.5rem;
            cursor: pointer;
            transition: all 0.2s;
        }
        .btn-icon:hover {
            background-color: #f5f5f5;
            border-radius: 4px;
        }
        .btn-icon:focus {
            outline: none;
            box-shadow: 0 0 0 3px rgba(45, 181, 35, 0.2);
        }

        .table tbody tr {
            border-bottom: 1px solid #e9ecef;
        }
        .table tbody tr:hover {
            background-color: #f8f9fa;
        }
        .table tbody tr td {
            vertical-align: middle;
            padding: 1rem 0.75rem;
        }

        /* Tombol logout */
        .btn-logout {
            background: transparent;
            border: 1px solid rgba(255, 255, 255, 0.45);
            color: var(--trolia-secondary);
            padding: 0.45rem 0.9rem;
            border-radius: 0.5rem;
        }
        .btn-logout:hover,
        .btn-logout:focus {
            background-color: rgba(255, 255, 255, 0.12);
            color: var(--trolia-secondary);
            text-decoration: none;
        }
        .user-info {
            color: var(--trolia-secondary);
            margin-left: 1rem;
            font-weight: 500;
        }
        .text-danger {
            color: var(--trolia-danger) !important;
        }
        .nav-link-logout {
            color: #e53935 !important;
            border-left: 4px solid transparent;
            padding: 0.85rem 1.5rem;
            font-weight: 500;
            transition: background-color 0.2s, border-color 0.2s;
            width: 100%;
            text-align: left;
            background: transparent;
            border-top: none;
            border-right: none;
            border-bottom: none;
        }
        .nav-link-logout:hover {
            background-color: rgba(229,57,53,0.08) !important;
            border-left-color: #e53935 !important;
            color: #e53935 !important;
        }
        .nav-link-logout i {
            color: #e53935;
            margin-right: 0.75rem;
            width: 20px;
            text-align: center;
        }

        /* Gradient Background */
        .bg-gradient-primary {
            background: linear-gradient(135deg, #2DB523 0%, #1fa316 100%) !important;
        }

        .btn-gradient {
            background: linear-gradient(135deg, #2DB523 0%, #1fa316 100%);
            border: none;
            color: white;
            transition: all 0.3s ease;
        }

        .btn-gradient:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 16px rgba(45, 181, 35, 0.3);
            color: white;
        }

        .progress-bar-gradient {
            background: linear-gradient(90deg, #2DB523 0%, #1fa316 100%) !important;
        }

        /* Card Modern Styling */
        .card-modern {
            border: none;
            border-radius: 12px;
            background: white;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            overflow: hidden;
        }

        .card-modern:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px rgba(45, 181, 35, 0.15);
        }

        .stat-card-icon {
            width: 64px;
            height: 64px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, rgba(45, 181, 35, 0.1) 0%, rgba(45, 181, 35, 0.05) 100%);
            flex-shrink: 0;
        }

        .stat-card-icon i {
            font-size: 28px;
            color: #2DB523;
        }

        .stat-increase {
            display: inline-block;
            font-size: 13px;
            font-weight: 600;
            color: #22c55e;
            background: #f0fdf4;
            padding: 4px 8px;
            border-radius: 6px;
            margin-top: 8px;
        }

        .stat-increase i {
            margin-right: 4px;
        }

        /* Scrollbar Custom */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f5f9;
        }

        ::-webkit-scrollbar-thumb {
            background: #2DB523;
            border-radius: 3px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #1fa316;
        }

        /* Top Products Styling */
        .product-item {
            padding: 12px 16px;
            border-bottom: 1px solid #f1f5f9;
            display: flex;
            align-items: center;
            gap: 12px;
            transition: background 0.2s ease;
        }

        .product-item:hover {
            background: #f8f9fa;
        }

        .product-item:last-child {
            border-bottom: none;
        }

        .product-rank {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: linear-gradient(135deg, #2DB523 0%, #1fa316 100%);
            color: white;
            font-weight: 700;
            font-size: 14px;
            flex-shrink: 0;
        }

        .product-details {
            flex: 1;
        }

        .product-name {
            font-size: 13px;
            font-weight: 600;
            color: #1a1a2e;
            margin-bottom: 4px;
        }

        .product-sold {
            font-size: 12px;
            color: #666;
        }

        /* Chart Container */
        .chart-container {
            position: relative;
            height: 300px;
            margin-bottom: 1rem;
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 1.5rem;
            }

            .sidebar {
                width: 200px;
            }
        }

        .admin-sidebar-toggle {
            display: none;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            padding: 0;
            border: 1px solid rgba(255, 255, 255, 0.45);
            border-radius: 0.65rem;
            background: transparent;
            color: #fff;
            font-size: 1.25rem;
        }
        .admin-sidebar-toggle:focus-visible {
            outline: 2px solid #fff;
            outline-offset: 3px;
        }
        .admin-sidebar-backdrop {
            display: none;
        }
        .main-content {
            flex: 1 1 auto;
            min-width: 0;
        }
        .main-content > * {
            max-width: 100%;
        }

        @media (max-width: 991.98px) {
            .navbar {
                position: sticky;
                top: 0;
                z-index: 1040;
                flex-wrap: nowrap;
                gap: 0.5rem;
                padding: 0.5rem 0.75rem !important;
            }
            .admin-sidebar-toggle {
                display: inline-flex;
                flex: 0 0 auto;
            }
            .navbar > a {
                flex: 0 0 auto;
            }
            .navbar > a img {
                height: 38px !important;
                max-width: 112px;
            }
            .navbar .ms-auto {
                min-width: 0;
                gap: 0.25rem;
            }
            .navbar .position-relative.me-3 {
                margin-right: 0.5rem !important;
            }
            .navbar .dropdown-toggle > span {
                display: none !important;
            }
            #notif-dropdown {
                width: min(320px, calc(100vw - 24px)) !important;
                max-width: calc(100vw - 24px);
            }
            .layout-wrapper {
                min-height: calc(100vh - var(--admin-navbar-height, 58px));
            }
            .sidebar {
                position: fixed;
                top: var(--admin-navbar-height, 58px);
                bottom: 0;
                left: 0;
                z-index: 1031;
                width: min(280px, calc(100vw - 48px));
                max-height: calc(100vh - var(--admin-navbar-height, 58px));
                overflow-y: auto;
                overscroll-behavior: contain;
                transform: translateX(-105%);
                visibility: hidden;
                transition: transform 0.22s ease, visibility 0.22s ease;
            }
            .admin-sidebar-open .sidebar {
                transform: translateX(0);
                visibility: visible;
            }
            .admin-sidebar-backdrop {
                position: fixed;
                inset: var(--admin-navbar-height, 58px) 0 0;
                z-index: 1030;
                display: block;
                border: 0;
                background: rgba(15, 23, 42, 0.42);
                opacity: 0;
                visibility: hidden;
                transition: opacity 0.22s ease, visibility 0.22s ease;
            }
            .admin-sidebar-open .admin-sidebar-backdrop {
                opacity: 1;
                visibility: visible;
            }
            body.admin-sidebar-open {
                overflow: hidden;
            }
            .main-content {
                width: 100%;
                padding: 1rem;
            }
            .main-content .card {
                min-width: 0;
            }
            .main-content .table-responsive {
                max-width: 100%;
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
            .main-content .table-responsive > .table {
                white-space: nowrap;
            }
            .main-content .admin-user-detail-table td {
                overflow-wrap: anywhere;
                vertical-align: top;
            }
            .main-content .admin-user-detail-table td:first-child {
                width: 112px !important;
                min-width: 112px;
                padding-right: 0.75rem !important;
            }
            .main-content img,
            .main-content canvas {
                max-width: 100%;
            }
        }

        @media (max-width: 575.98px) {
            .main-content {
                padding: 0.875rem;
            }
            .main-content .card-header {
                padding: 0.875rem 1rem;
            }
            .main-content .card-body {
                padding: 1rem;
            }
            .main-content .pagination-wrapper {
                align-items: flex-start;
                flex-direction: column;
            }
            .main-content .pagination {
                max-width: 100%;
                overflow-x: auto;
                padding-bottom: 0.25rem;
            }
            body .toast-notif {
                top: 12px;
                right: 12px;
                left: 12px;
                max-width: none;
                padding: 12px 14px;
            }
        }
        @media (prefers-reduced-motion: reduce) {
            .sidebar,
            .admin-sidebar-backdrop {
                transition: none;
            }
        }

        /* Toast Notification */
        .toast-notif {
            position: fixed; top: 20px; right: 20px; z-index: 99999;
            padding: 14px 20px; border-radius: 10px; font-size: 14px; font-weight: 500;
            color: #fff; box-shadow: 0 4px 16px rgba(0,0,0,0.15);
            display: flex; align-items: center; gap: 10px;
            animation: slideIn 0.3s ease;
        }
        .toast-notif.success { background: #2DB523; }
        .toast-notif.error { background: #e53935; }
        @keyframes slideIn { from { opacity:0; transform: translateX(50px); } to { opacity:1; transform: translateX(0); } }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar" style="background:#2DB523; padding: 0.5rem 1.5rem; min-height:54px; display:flex;align-items:center;justify-content:space-between;">
        <button class="admin-sidebar-toggle" type="button" aria-label="Buka menu navigasi" aria-expanded="false" aria-controls="admin-sidebar">
            <i class="bi bi-list" aria-hidden="true"></i>
        </button>
        <a href="{{ route('admin.dashboard') }}" class="text-decoration-none admin-navbar-brand">
            <img src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('images/trolia_logo.png'))) }}" alt="Trolia" style="height:42px;object-fit:contain;">
        </a>
        <div class="ms-auto d-flex align-items-center" style="margin-left:auto;">
            <!-- Chat Badge -->
            <div class="position-relative me-3">
                <a href="/admin/chat" class="btn p-0 position-relative" style="background:transparent;border:none;color:#fff;">
                    <i class="bi bi-chat-dots-fill" style="font-size:20px;"></i>
                    <span id="chat-badge" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:10px;display:none;">0</span>
                </a>
            </div>
            <div class="position-relative me-3">
                <button class="btn p-0 position-relative" id="notif-btn" style="background:transparent;border:none;color:#fff;" onclick="toggleNotifDropdown()">
                    <i class="bi bi-bell-fill" style="font-size:20px;"></i>
                    <span id="notif-badge" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:10px;display:none;">0</span>
                </button>
                <div id="notif-dropdown" style="display:none;position:absolute;right:0;top:45px;width:320px;background:#fff;border-radius:12px;box-shadow:0 8px 32px rgba(0,0,0,0.15);z-index:9999;">
                    <div style="padding:12px 16px;border-bottom:1px solid #f0f0f0;display:flex;justify-content:space-between;align-items:center;">
                        <span style="font-weight:700;font-size:14px;color:#1a1a1a;">Notifikasi</span>
                        <button onclick="markAllRead()" style="background:none;border:none;font-size:12px;color:#2DB523;cursor:pointer;font-weight:600;">Tandai semua dibaca</button>
                    </div>
                    <div id="notif-list" style="max-height:320px;overflow-y:auto;"></div>
                    <div style="padding:10px 16px;border-top:1px solid #f0f0f0;text-align:center;">
                        <a href="/admin/notifications" style="font-size:13px;color:#2DB523;font-weight:600;text-decoration:none;">Lihat semua notifikasi</a>
                    </div>
                </div>
            </div>
            <div class="dropdown">
                <button class="btn d-flex align-items-center gap-2 dropdown-toggle" type="button" data-bs-toggle="dropdown" style="background:transparent;border:none;color:#fff;padding:0.25rem 0.5rem;">
                    <div style="width:34px;height:34px;border-radius:50%;background:rgba(255,255,255,0.25);border:2px solid rgba(255,255,255,0.6);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:14px;color:#fff;">
                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                    </div>
                    <span style="font-weight:600;font-size:14px;">{{ auth()->user()->name }}</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li>
                        <form action="{{ route('admin.logout') }}" method="POST">
                            @csrf
                            <button type="submit" class="dropdown-item text-danger">
                                <i class="bi bi-box-arrow-right me-2"></i> Keluar
                            </button>
                        </form>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Layout -->
    <div class="layout-wrapper">
        <!-- Sidebar -->
        <nav class="sidebar" id="admin-sidebar" aria-label="Navigasi admin">
            <div style="padding: 1.2rem 1.5rem; border-bottom: 1px solid rgba(45,181,35,0.12); display:flex; align-items:center; gap:10px;">
                <div style="width:36px;height:36px;border-radius:50%;background:#2DB523;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:15px;color:#fff;flex-shrink:0;">
                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                </div>
                <div>
                    <div style="font-size:13px;font-weight:700;color:#1a1a1a;line-height:1.2;">{{ auth()->user()->name }}</div>
                    <div style="font-size:11px;color:#aaa;">Administrator</div>
                </div>
            </div>
            <div class="sidebar-menu-title">MENU</div>
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a class="nav-link @if(request()->routeIs('admin.dashboard')) active @endif" href="/admin/dashboard">
                        <i class="bi bi-grid-1x2-fill"></i> Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link @if(request()->routeIs('admin.users*')) active @endif" href="/admin/users">
                        <i class="bi bi-people"></i> Pengguna
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link @if(request()->routeIs('admin.barang*')) active @endif" href="/admin/barang">
                        <i class="bi bi-box"></i> Produk
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link @if(request()->routeIs('admin.stok*')) active @endif" href="{{ route('admin.stok.index') }}">
                        <i class="bi bi-box-seam"></i> Manajemen Stok
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link @if(request()->routeIs('admin.kategori*')) active @endif" href="/admin/kategori">
                        <i class="bi bi-tag"></i> Kategori
                    </a>
                </li>
                <li class="nav-item">
                </li>
                <li class="nav-item">
                    <a class="nav-link @if(request()->routeIs('admin.pesanan*') && !request()->routeIs('admin.pesanan.pickup*')) active @endif" href="/admin/pesanan">
                        <i class="bi bi-cart"></i> Pesanan
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link @if(request()->routeIs('admin.pesanan.pickup*')) active @endif" href="/admin/pesanan/pickup">
                        <i class="bi bi-box-seam"></i> Pickup
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link @if(request()->routeIs('admin.expenses*') || request()->routeIs('admin.expense-categories*')) active @endif" href="/admin/expenses">
                        <i class="bi bi-wallet2"></i> Pengeluaran
                    </a>
                    <a class="nav-link @if(request()->routeIs('admin.incomes*')) active @endif" href="{{ route('admin.incomes.index') }}">
                        <i class="bi bi-cash-coin"></i> Pemasukan
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link @if(request()->routeIs('admin.notifikasi-promo*')) active @endif" href="/admin/notifikasi-promo">
                        <i class="bi bi-megaphone"></i> Notifikasi Promo
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link @if(request()->routeIs('admin.notifikasi-info*')) active @endif" href="/admin/notifikasi-info">
                        <i class="bi bi-info-circle"></i> Notifikasi Info
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link @if(request()->routeIs('admin.banner*')) active @endif" href="/admin/banner">
                        <i class="bi bi-images"></i> Banner
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link @if(request()->routeIs('admin.voucher*')) active @endif" href="{{ route('admin.voucher.index') }}">
                        <i class="bi bi-ticket-perforated"></i> Voucher
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link @if(request()->routeIs('admin.kurir*')) active @endif" href="/admin/kurir">
                        <i class="bi bi-truck"></i> Kurir
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link @if(request()->routeIs('admin.reviews*')) active @endif" href="{{ route('admin.reviews.index') }}">
                        <i class="bi bi-star-fill"></i> Ulasan Produk
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link @if(request()->routeIs('admin.laporan') || request()->routeIs('admin.laporan.data') || request()->routeIs('admin.laporan.export.*')) active @endif" href="/admin/laporan">
                        <i class="bi bi-graph-up"></i> Laporan Trolia
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link @if(request()->routeIs('admin.laporan-kantin*')) active @endif" href="{{ route('admin.laporan-kantin') }}">
                        <i class="bi bi-cup-hot"></i> Laporan Kantin
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link @if(request()->routeIs('admin.chat*')) active @endif" href="/admin/chat">
                        <i class="bi bi-chat-dots"></i> Chat
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link @if(request()->routeIs('admin.setting*')) active @endif" href="/admin/setting">
                        <i class="bi bi-gear"></i> Pengaturan
                    </a>
                </li>
            </ul>
        </nav>
        <button class="admin-sidebar-backdrop" type="button" aria-label="Tutup menu navigasi" tabindex="-1"></button>

        <!-- Main Content -->
        <main class="main-content">
            @include('admin.layouts.partials.toast-notification')
            @yield('content')
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script src="https://js.pusher.com/8.2/pusher.min.js"></script>
    <script>
    (function() {
        const navbar = document.querySelector('.navbar');
        const toggle = document.querySelector('.admin-sidebar-toggle');
        const sidebar = document.getElementById('admin-sidebar');
        const backdrop = document.querySelector('.admin-sidebar-backdrop');
        if (!navbar || !toggle || !sidebar || !backdrop) return;

        const updateNavbarHeight = function() {
            document.documentElement.style.setProperty(
                '--admin-navbar-height',
                Math.ceil(navbar.getBoundingClientRect().height) + 'px'
            );
        };
        const closeSidebar = function() {
            document.body.classList.remove('admin-sidebar-open');
            toggle.setAttribute('aria-expanded', 'false');
            toggle.setAttribute('aria-label', 'Buka menu navigasi');
        };
        const sidebarScrollStorageKey = 'troliaAdminSidebarScrollTop';
        const savedSidebarScrollTop = sessionStorage.getItem(sidebarScrollStorageKey);
        if (savedSidebarScrollTop !== null) {
            const scrollTop = Number(savedSidebarScrollTop);
            if (Number.isFinite(scrollTop)) sidebar.scrollTop = scrollTop;
            sessionStorage.removeItem(sidebarScrollStorageKey);
        }

        updateNavbarHeight();
        if ('ResizeObserver' in window) {
            new ResizeObserver(updateNavbarHeight).observe(navbar);
        } else {
            window.addEventListener('resize', updateNavbarHeight);
        }
        window.addEventListener('pagehide', function() {
            sessionStorage.setItem(sidebarScrollStorageKey, String(sidebar.scrollTop));
        });

        toggle.addEventListener('click', function() {
            const isOpen = document.body.classList.toggle('admin-sidebar-open');
            toggle.setAttribute('aria-expanded', String(isOpen));
            toggle.setAttribute(
                'aria-label',
                isOpen ? 'Tutup menu navigasi' : 'Buka menu navigasi'
            );
        });
        backdrop.addEventListener('click', closeSidebar);
        sidebar.addEventListener('click', function(event) {
            if (event.target.closest('a')) closeSidebar();
        });
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') closeSidebar();
        });
        window.addEventListener('resize', function() {
            if (window.innerWidth > 991.98) closeSidebar();
        });
    })();
    </script>
    <script>
    const BROADCAST_CONNECTION = '{{ env('BROADCAST_CONNECTION', 'log') }}';
    const PUSHER_APP_KEY = '{{ env('PUSHER_APP_KEY', '') }}';
    const PUSHER_APP_CLUSTER = '{{ env('PUSHER_APP_CLUSTER', 'mt1') }}';
    const notificationAudio = new Audio('/sounds/notifikasi.mp3');
    notificationAudio.preload = 'auto';
    let audioUnlocked = false;

    // Global showToast function untuk seluruh admin pages
    function showToast(message, type = 'success') {
        const existing = document.querySelector('.toast-notif');
        if (existing) existing.remove();
        const toast = document.createElement('div');
        toast.className = 'toast-notif ' + type;
        toast.innerHTML = (type === 'success' ? '<i class="bi bi-check-circle-fill"></i> ' : '<i class="bi bi-x-circle-fill"></i> ') + message;
        document.body.appendChild(toast);
        setTimeout(() => toast.remove(), 3000);
    }

    function unlockAudio() {
        if (audioUnlocked) return;
        audioUnlocked = true;
        try {
            const wasMuted = notificationAudio.muted;
            notificationAudio.muted = true;
            notificationAudio.play().then(function() {
                notificationAudio.pause();
                notificationAudio.currentTime = 0;
                notificationAudio.muted = wasMuted;
            }).catch(function() {
                notificationAudio.muted = wasMuted;
            });
        } catch (e) {
            // ignore
        }
    }

    function playPesananNotificationSound() {
        try {
            notificationAudio.play().catch(function(e) {
                console.warn('Pesanan notification sound play failed:', e);
            });
        } catch (e) {
            console.warn('Pesanan notification sound play failed:', e);
        }
    }

    document.addEventListener('click', function() {
        unlockAudio();
    }, { once: true });

    function toggleNotifDropdown() {
        const d = document.getElementById('notif-dropdown');
        d.style.display = d.style.display === 'none' ? 'block' : 'none';
        if (d.style.display === 'block') loadNotifications();
    }
    function loadNotifications() {
        fetch('/admin/notifications/unread')
            .then(r => r.json())
            .then(data => {
                const badge = document.getElementById('notif-badge');
                const list = document.getElementById('notif-list');
                if (data.count > 0) {
                    badge.style.display = 'block';
                    badge.textContent = data.count > 9 ? '9+' : data.count;
                } else {
                    badge.style.display = 'none';
                }

                if (!data.notifications || data.notifications.length === 0) {
                    list.innerHTML = '<div style="padding:20px;text-align:center;color:#aaa;font-size:13px;">Tidak ada notifikasi baru</div>';
                    return;
                }
                list.innerHTML = data.notifications.map(n => `
                    <div class="notif-item"
                         data-id="${n.id}"
                         data-related-id="${n.related_id ?? ''}"
                         data-related-type="${n.related_type ?? ''}"
                         onclick="handleNotificationClick(this)"
                         style="padding:12px 16px;border-bottom:1px solid #f5f5f5;cursor:pointer;background:${n.is_read ? '#fff' : '#F1F8E9'};transition:background-color 0.2s ease;">
                        <div style="font-size:13px;font-weight:600;color:#1a1a1a;">${n.title}</div>
                        <div style="font-size:12px;color:#666;margin-top:2px;">${n.message}</div>
                        <div style="font-size:11px;color:#aaa;margin-top:4px;">${new Date(n.created_at).toLocaleString('id-ID')}</div>
                    </div>
                `).join('');
            });
    }

    if (PUSHER_APP_KEY) {
        const pusher = new Pusher(PUSHER_APP_KEY, {
            cluster: PUSHER_APP_CLUSTER
        });
        pusher.connection.bind('connected', function() {
            console.log('✅ Pusher berhasil terhubung');
        });
        pusher.connection.bind('error', function(err) {
            console.error('❌ Pusher gagal terhubung:', err);
        });
        const adminChannel = pusher.subscribe('admin-notifications');
        adminChannel.bind('pesanan-baru', function(data) {
            console.log('Pusher connected, listening for pesanan-baru events');
            playPesananNotificationSound();
            loadNotifications();
        });
        adminChannel.bind('kurir-menerima-tugas', function(data) {
            console.log('Pusher connected, listening for kurir-menerima-tugas events');
            playPesananNotificationSound();
            loadNotifications();
        });
        adminChannel.bind('kurir-menolak-tugas', function(data) {
            console.log('Pusher connected, listening for kurir-menolak-tugas events');
            playPesananNotificationSound();
            loadNotifications();
        });
        adminChannel.bind('pengiriman-status-update', function(data) {
            console.log('Pusher connected, listening for pengiriman-status-update events');
            playPesananNotificationSound();
            loadNotifications();
        });
        adminChannel.bind('pesanan-dibatalkan', function(data) {
            console.log('Pusher connected, listening for pesanan-dibatalkan events');
            playPesananNotificationSound();
            loadNotifications();
        });
    }

    function markRead(id, el) {
        return fetch('/admin/notifications/' + id + '/read', { method: 'POST', headers: {'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content} })
            .then(() => { if (el) el.style.background = '#fff'; loadNotifications(); });
    }
    function handleNotificationClick(element) {
        const id = element.dataset.id;
        const relatedId = element.dataset.relatedId;
        const relatedType = element.dataset.relatedType;

        markRead(id, element);

        if (relatedType === 'pesanan' && relatedId) {
            window.location.href = `/admin/pesanan/${relatedId}`;
        }
    }
    function markAllRead() {
        fetch('/admin/notifications/read-all', { method: 'POST', headers: {'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content} })
            .then(() => loadNotifications());
    }
    let previousChatUnreadCount = null;

    function loadChatUnread() {
        fetch('/admin/chat-unread')
            .then(r => r.json())
            .then(data => {
                const badge = document.getElementById('chat-badge');
                if (data.count > 0) {
                    badge.style.display = 'block';
                    badge.textContent = data.count > 99 ? '99+' : data.count;
                } else {
                    badge.style.display = 'none';
                }
                if (previousChatUnreadCount !== null && data.count > previousChatUnreadCount) {
                    playPesananNotificationSound();
                }
                previousChatUnreadCount = data.count;
            })
            .catch(() => {});
    }
    setInterval(loadChatUnread, 5000);
    setInterval(loadNotifications, 30000);
    document.addEventListener('DOMContentLoaded', function() {
        loadNotifications();
        loadChatUnread();
    });
    document.addEventListener('click', function(e) {
        if (!e.target.closest('#notif-btn') && !e.target.closest('#notif-dropdown')) {
            document.getElementById('notif-dropdown').style.display = 'none';
        }
    });
    </script>
</body>
</html>