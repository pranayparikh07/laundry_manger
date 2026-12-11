<?php
require_once 'db.php';
check_login();

// 1. Fetch Dynamic Settings for Shop Branding
$stmt_set = $pdo->query("SELECT * FROM settings");
$settings = [];
while ($row = $stmt_set->fetch()) {
    $settings[$row['settings_key']] = $row['settings_value'];
}
$shop_name = $settings['shop_name'] ?? 'Laundrify';
$user_name = $_SESSION['user_name'] ?? 'Operator';
$user_role = $_SESSION['user_role'] ?? 'staff';

// 2. Count REAL Pending Pickups (Home Delivery with Pending Status)
$stmt_pickups = $pdo->query("SELECT COUNT(*) as cnt FROM orders WHERE home_delivery = 1 AND status = 'Pending'");
$pickup_count = intval($stmt_pickups->fetch()['cnt'] ?? 0);
?>
<!DOCTYPE html>
<html lang="en" class="h-full bg-[#fffbfb]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($shop_name); ?> - Laundry & Dry Cleaning Management System</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        rosegold: {
                            50: '#fffbfb',
                            100: '#fef5f4',
                            200: '#fcf0ed',
                            300: '#f5dbd5',
                            400: '#e8bebe',
                            500: '#cca096',  // Core Rose Gold
                            600: '#b38278',  // Accent Dark Rose Gold
                            700: '#99675d',
                            900: '#4a3734',  // Dark Contrast
                        },
                        accentgold: {
                            500: '#d4af37',  // Soft Gold Accent
                            600: '#c59b27',
                        }
                    },
                    fontFamily: {
                        sans: ['Outfit', 'Inter', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        body {
            font-family: 'Outfit', 'Inter', sans-serif;
            background-color: #fffbfb;
            color: #4a3734;
        }
        /* Custom scrollbar matching Rose Gold theme */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }
        ::-webkit-scrollbar-track {
            background: #fef5f4;
        }
        ::-webkit-scrollbar-thumb {
            background: #e8bebe;
            border-radius: 4px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #cca096;
        }
        /* Bootstrap Overrides */
        .table {
            --bs-table-bg: transparent;
            --bs-table-color: #4a3734;
            --bs-table-border-color: #f2e6e3;
        }
        .form-control, .form-select {
            background-color: #fffbfb;
            border-color: #e2d5d2;
            color: #4a3734;
        }
        .form-control:focus, .form-select:focus {
            background-color: #ffffff;
            border-color: #cca096;
            color: #4a3734;
            box-shadow: 0 0 0 0.25rem rgba(204, 160, 150, 0.2);
        }
        .modal-content {
            background-color: #ffffff;
            border-color: #f2e6e3;
            color: #4a3734;
        }

        /* Responsive Layouts from SMARTWATCH to IMAX Screen sizes */
        
        /* 1. IMAX & Ultra-wide screen layout boundaries */
        @media (min-width: 2000px) {
            body {
                justify-content: center;
                background-color: #f5ebe9; /* background padding color */
            }
            /* Constrain workspace to prevent extreme column stretching */
            aside {
                border-left: 1px solid #f2e6e3;
            }
            .flex-1 {
                max-width: 1920px;
                margin: 0 auto;
                width: 100%;
                border-right: 1px solid #f2e6e3;
                background-color: #fffbfb;
            }
        }

        /* 2. Wearable Smartwatch layout boundary */
        @media (max-width: 320px) {
            html {
                font-size: 11px;
            }
            body, main {
                padding: 6px !important;
            }
            header {
                padding-left: 8px !important;
                padding-right: 8px !important;
                height: 48px !important;
            }
            /* Hide non-critical metadata on watch */
            .hide-wearable {
                display: none !important;
            }
            /* Stack diagnostics panels */
            .grid {
                grid-template-columns: 1fr !important;
                gap: 8px !important;
            }
            /* Convert standard tables into stacked card logs */
            table, thead, tbody, th, td, tr {
                display: block !important;
                width: 100% !important;
            }
            thead {
                display: none !important;
            }
            tr {
                margin-bottom: 10px;
                border: 1px solid #f2e6e3;
                border-radius: 12px;
                padding: 8px;
                background: #ffffff;
                box-shadow: 0 1px 2px rgba(0,0,0,0.02);
            }
            td {
                text-align: left !important;
                padding: 4px 2px !important;
                border: none !important;
            }
            /* Action sizing */
            .btn, button, a {
                padding: 6px 10px !important;
                font-size: 10px !important;
                width: 100% !important;
                justify-content: center !important;
            }
        }
    </style>
</head>
<body class="h-full text-[#4a3734] flex overflow-hidden bg-[#fffbfb]">
    <!-- Sidebar Navigation Drawer -->
    <?php include 'sidebar.php'; ?>

    <!-- Main Content Area Wrapper -->
    <div class="flex-1 flex flex-col overflow-hidden bg-[#fffbfb]">
        
        <!-- Top Navigation Header -->
        <header class="bg-white border-b border-[#f2e6e3] h-16 flex items-center justify-between px-6 z-10 shadow-sm shrink-0">
            <!-- Sidebar Hamburger Menu (Visible on screens < 1024px) -->
            <div class="flex items-center space-x-3">
                <button type="button" id="sidebar-toggle-btn" class="lg:hidden text-[#7a625e] hover:text-[#cca096] p-1.5 rounded-lg border border-[#e2d5d2] flex items-center justify-center transition-colors bg-[#fffbfb]">
                    <i class="bi bi-list text-xl flex"></i>
                </button>

                <span class="text-xs font-bold uppercase tracking-wider bg-[#fef5f4] text-[#cca096] px-3 py-1.5 rounded-lg border border-[#f5dbd5] flex items-center">
                    <i class="bi bi-shop me-1"></i> <?php echo htmlspecialchars($shop_name); ?>
                </span>
                <span class="text-sm font-semibold text-[#7a625e] hidden md:inline">
                    Dry Cleaning System
                </span>
            </div>

            <!-- Right operator info -->
            <div class="flex items-center space-x-4">
                <div class="flex items-center space-x-2">
                    <div class="w-8 h-8 rounded-full bg-[#cca096] flex items-center justify-center font-bold text-white shadow-sm text-sm border border-white">
                        <?php echo strtoupper(substr($user_name, 0, 1)); ?>
                    </div>
                    <div class="text-left leading-tight hidden sm:block">
                        <span class="block text-sm font-bold text-[#4a3734]"><?php echo htmlspecialchars($user_name); ?></span>
                        <span class="block text-[9px] text-[#7a625e] uppercase font-bold tracking-wider"><?php echo $user_role === 'super_admin' ? 'Super Admin' : 'Staff Operator'; ?></span>
                    </div>
                </div>

                <a href="logout.php" class="text-[#7a625e] hover:text-[#b38278] transition-colors" title="Logout">
                    <i class="bi bi-box-arrow-right text-xl flex"></i>
                </a>
            </div>
        </header>

        <!-- Dynamic Real Notification Bar -->
        <?php if ($pickup_count > 0): ?>
            <div class="no-print bg-[#fcf0ed] border-b border-[#f5dbd5] text-[#7a625e] px-6 py-2.5 text-xs font-semibold flex items-center justify-between shadow-sm shrink-0">
                <div class="flex items-center space-x-2">
                    <span class="flex h-2 w-2 relative">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#cca096] opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-[#cca096]"></span>
                    </span>
                    <span>You have <strong><?php echo $pickup_count; ?></strong> pending pick up requests.</span>
                </div>
                <button onclick="this.parentElement.remove()" class="text-[#cca096] hover:text-[#b38278] transition-colors">
                    <i class="bi bi-x-lg text-xs"></i>
                </button>
            </div>
        <?php endif; ?>

        <!-- Scrollable Page Content Container -->
        <main class="flex-1 overflow-y-auto p-4 sm:p-6 bg-[#fffbfb] relative">
