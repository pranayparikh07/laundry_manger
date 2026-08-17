<?php
// PUBLIC PAGE - NO AUTHENTICATION REQUIRED
// Laundrify Showcase & User Guide landing page
?>
<!DOCTYPE html>
<html lang="en" class="h-full bg-[#fffbfb]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laundrify - Premium Laundry & Dry Cleaning Management System</title>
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
                            500: '#d4af37',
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
    </style>
</head>
<body class="min-h-full flex flex-col justify-between">
    
    <!-- Top Navigation Header -->
    <header class="bg-white border-b border-[#f2e6e3] h-16 flex items-center justify-between px-6 md:px-12 shadow-sm shrink-0">
        <div class="flex items-center space-x-3">
            <div class="bg-[#cca096] p-1.5 rounded-xl text-white flex items-center justify-center shadow-sm">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15z" />
                </svg>
            </div>
            <div class="flex flex-col leading-none">
                <span class="text-base font-extrabold text-[#4a3734] tracking-wide">Laundrify</span>
                <span class="text-[9px] text-[#cca096] font-bold uppercase tracking-widest">Showcase Portal</span>
            </div>
        </div>
        <div>
            <a href="login.php" class="px-5 py-2 bg-[#cca096] hover:bg-[#b38278] text-white text-xs font-bold rounded-xl shadow transition-all flex items-center space-x-1.5">
                <i class="bi bi-box-arrow-in-right"></i>
                <span>Access Console</span>
            </a>
        </div>
    </header>

    <!-- Showcase Hero Area -->
    <main class="flex-1 p-6 md:p-12 max-w-5xl mx-auto space-y-12">
        
        <!-- Hero Section (matches Page 1 SaaS Landing style) -->
        <div class="text-center max-w-2xl mx-auto space-y-4">
            <span class="bg-[#fef5f4] border border-[#f5dbd5] text-[#cca096] text-[10px] font-black uppercase px-3 py-1 rounded-full tracking-wider">
                Dry Cleaning Software Built for Growth
            </span>
            <h1 class="text-3xl md:text-5xl font-black text-[#4a3734] tracking-tight leading-tight">
                Dry Cleaning Software That Actually Grows Your Business
            </h1>
            <p class="text-sm md:text-base text-[#7a625e] leading-relaxed font-semibold">
                Stop managing spreadsheets and missed pickups. Use a modern, single-shop dry cleaning dashboard to register clients, manage expenses, track washing pipelines, and print invoices.
            </p>
            
            <div class="flex justify-center space-x-3 pt-2">
                <a href="#quick-start" class="px-6 py-3 bg-[#cca096] hover:bg-[#b38278] text-white font-bold text-sm rounded-xl shadow transition-all">
                    How To Use Guide
                </a>
                <a href="login.php" class="px-6 py-3 bg-white hover:bg-[#fef5f4] border border-[#e2d5d2] text-[#7a625e] font-bold text-sm rounded-xl transition-all">
                    Access System
                </a>
            </div>
        </div>

        <!-- Metrics Badges Showcase Grid -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 pt-4">
            <div class="bg-white border border-[#f2e6e3] rounded-2xl p-4 shadow-sm text-center">
                <span class="text-2xl font-black text-[#cca096]">₹3.5L</span>
                <span class="text-[10px] text-[#7a625e] uppercase tracking-wider block font-bold mt-1">Average Monthly Sales</span>
            </div>
            <div class="bg-white border border-[#f2e6e3] rounded-2xl p-4 shadow-sm text-center">
                <span class="text-2xl font-black text-emerald-600">₹0 Dues</span>
                <span class="text-[10px] text-[#7a625e] uppercase tracking-wider block font-bold mt-1">Direct Cash Ledger</span>
            </div>
            <div class="bg-white border border-[#f2e6e3] rounded-2xl p-4 shadow-sm text-center">
                <span class="text-2xl font-black text-[#4a3734]">3 Steps</span>
                <span class="text-[10px] text-[#7a625e] uppercase tracking-wider block font-bold mt-1">Washing Pipeline Queue</span>
            </div>
            <div class="bg-white border border-[#f2e6e3] rounded-2xl p-4 shadow-sm text-center">
                <span class="text-2xl font-black text-[#d4af37]">100%</span>
                <span class="text-[10px] text-[#7a625e] uppercase tracking-wider block font-bold mt-1">Responsive Viewport Scale</span>
            </div>
        </div>

        <!-- Feature Details Showcase Section -->
        <div class="space-y-6">
            <h2 class="text-lg font-black text-[#4a3734] border-b border-[#f2e6e3] pb-3 text-center">
                Core System Features
            </h2>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Card 1 -->
                <div class="bg-white border border-[#f2e6e3] rounded-2xl p-5 shadow-sm space-y-2">
                    <div class="w-10 h-10 rounded-xl bg-[#fef5f4] text-[#cca096] border border-[#f5dbd5] flex items-center justify-center text-lg shadow-inner">
                        <i class="bi bi-person-plus"></i>
                    </div>
                    <h3 class="font-bold text-sm text-[#4a3734]">Intake Registrar & Search</h3>
                    <p class="text-xs text-[#7a625e] leading-relaxed">
                        Locate customers or booking invoice slips instantly. A dedicated registration modal adds new clients and opens details profiles without backdrop conflicts.
                    </p>
                </div>
                
                <!-- Card 2 -->
                <div class="bg-white border border-[#f2e6e3] rounded-2xl p-5 shadow-sm space-y-2">
                    <div class="w-10 h-10 rounded-xl bg-[#fef5f4] text-[#cca096] border border-[#f5dbd5] flex items-center justify-center text-lg shadow-inner">
                        <i class="bi bi-tag"></i>
                    </div>
                    <h3 class="font-bold text-sm text-[#4a3734]">Interactive Booking Core</h3>
                    <p class="text-xs text-[#7a625e] leading-relaxed">
                        Book per-piece catalog garments (shirts, trousers, sarees with brand/color details) or weight-based bulk laundry (KG prices), apply flat/% discounts, select add-on top-ups, and enter advance cash payments.
                    </p>
                </div>

                <!-- Card 3 -->
                <div class="bg-white border border-[#f2e6e3] rounded-2xl p-5 shadow-sm space-y-2">
                    <div class="w-10 h-10 rounded-xl bg-[#fef5f4] text-[#cca096] border border-[#f5dbd5] flex items-center justify-center text-lg shadow-inner">
                        <i class="bi bi-hourglass-split"></i>
                    </div>
                    <h3 class="font-bold text-sm text-[#4a3734]">Kanban Operations Queue</h3>
                    <p class="text-xs text-[#7a625e] leading-relaxed">
                        Track orders dynamically through Pending Intake, Processing (Washing/Ironing), and Ready columns. Single-click action buttons update statuses with strict balance settlement checks.
                    </p>
                </div>

                <!-- Card 4 -->
                <div class="bg-white border border-[#f2e6e3] rounded-2xl p-5 shadow-sm space-y-2">
                    <div class="w-10 h-10 rounded-xl bg-[#fef5f4] text-[#cca096] border border-[#f5dbd5] flex items-center justify-center text-lg shadow-inner">
                        <i class="bi bi-calculator"></i>
                    </div>
                    <h3 class="font-bold text-sm text-[#4a3734]">Expense Ledger & Net Margin</h3>
                    <p class="text-xs text-[#7a625e] leading-relaxed">
                        Record daily store utility expenditures, cleaning chemical purchases, payrolls, and branch rents. The dashboard subtracts cost values from gross sales to display daily net profit margins.
                    </p>
                </div>

                <!-- Card 5 -->
                <div class="bg-white border border-[#f2e6e3] rounded-2xl p-5 shadow-sm space-y-2">
                    <div class="w-10 h-10 rounded-xl bg-[#fef5f4] text-[#cca096] border border-[#f5dbd5] flex items-center justify-center text-lg shadow-inner">
                        <i class="bi bi-printer"></i>
                    </div>
                    <h3 class="font-bold text-sm text-[#4a3734]">Dual Print Invoicing</h3>
                    <p class="text-xs text-[#7a625e] leading-relaxed">
                        Print narrow 80mm thermal receipts (with itemized lists, operator details, and tags) or A4 invoices. Custom CSS hides site headers and sidebars automatically when printing.
                    </p>
                </div>

                <!-- Card 6 -->
                <div class="bg-white border border-[#f2e6e3] rounded-2xl p-5 shadow-sm space-y-2">
                    <div class="w-10 h-10 rounded-xl bg-[#fef5f4] text-[#cca096] border border-[#f5dbd5] flex items-center justify-center text-lg shadow-inner">
                        <i class="bi bi-sliders"></i>
                    </div>
                    <h3 class="font-bold text-sm text-[#4a3734]">Dynamic Settings & Profile</h3>
                    <p class="text-xs text-[#7a625e] leading-relaxed">
                        Super Admins can edit shop billing metadata (GSTIN, legal entity name, address, care phone) directly from the settings console. Logged-in operators can change passwords securely using Bcrypt.
                    </p>
                </div>
            </div>
        </div>

        <!-- Section: Step-by-Step Guide -->
        <div id="quick-start" class="bg-white rounded-2xl border border-[#f2e6e3] p-6 sm:p-8 shadow-sm space-y-6">
            <h2 class="text-lg font-black text-[#4a3734] border-b border-[#f2e6e3] pb-3 flex items-center space-x-2">
                <i class="bi bi-journal-bookmark-fill text-[#cca096]"></i>
                <span>How to Use Laundrify (Step-by-Step Operator Guide)</span>
            </h2>
            
            <div class="space-y-4 text-xs text-[#7a625e] leading-relaxed">
                <!-- Step 1 -->
                <div class="flex items-start space-x-3.5">
                    <div class="bg-[#fef5f4] text-[#cca096] w-6 h-6 rounded-full flex items-center justify-center font-bold text-xs shrink-0">1</div>
                    <div>
                        <strong class="text-sm text-[#4a3734] block">Log In to the Store Terminal</strong>
                        Navigate to the login screen. Log in using the default testing credentials (e.g., username <code class="bg-slate-50 px-1 py-0.5 rounded text-rose-600 font-bold">admin</code> / password <code class="bg-slate-50 px-1 py-0.5 rounded text-rose-600 font-bold">admin123</code> for Super Admin controls, or <code class="bg-slate-50 px-1 py-0.5 rounded text-rose-600 font-bold">staff</code> / <code class="bg-slate-50 px-1 py-0.5 rounded text-rose-600 font-bold">staff123</code> for staff operators).
                    </div>
                </div>

                <!-- Step 2 -->
                <div class="flex items-start space-x-3.5">
                    <div class="bg-[#fef5f4] text-[#cca096] w-6 h-6 rounded-full flex items-center justify-center font-bold text-xs shrink-0">2</div>
                    <div>
                        <strong class="text-sm text-[#4a3734] block">Locate or Register the Customer</strong>
                        Type a customer name or mobile number into the search console. If they are a new client, click **ADD NEW CUSTOMER**, fill in their credentials, and submit. You will be redirected to their profile page.
                    </div>
                </div>

                <!-- Step 3 -->
                <div class="flex items-start space-x-3.5">
                    <div class="bg-[#fef5f4] text-[#cca096] w-6 h-6 rounded-full flex items-center justify-center font-bold text-xs shrink-0">3</div>
                    <div>
                        <strong class="text-sm text-[#4a3734] block">Book the Order (Piece or Weight based)</strong>
                        Click **ORDER PER PIECE** or **ORDER PER WEIGHT**. Add clothes to the cart, select service categories (Dry Clean, Iron, Wash & Fold), add top-up extras, apply a discount if needed, log an advance payment amount, and press **Ctrl+S** or click "Save Order" to save the booking and print the receipt.
                    </div>
                </div>

                <!-- Step 4 -->
                <div class="flex items-start space-x-3.5">
                    <div class="bg-[#fef5f4] text-[#cca096] w-6 h-6 rounded-full flex items-center justify-center font-bold text-xs shrink-0">4</div>
                    <div>
                        <strong class="text-sm text-[#4a3734] block">Track Processing in the Operations Queue</strong>
                        Open the **Live Order Queue** page. You will see columns for Pending, Processing, and Ready orders. Click **"Start Washing"** when processing starts, and **"Mark as Ready"** when completed. 
                    </div>
                </div>

                <!-- Step 5 -->
                <div class="flex items-start space-x-3.5">
                    <div class="bg-[#fef5f4] text-[#cca096] w-6 h-6 rounded-full flex items-center justify-center font-bold text-xs shrink-0">5</div>
                    <div>
                        <strong class="text-sm text-[#4a3734] block">Collect Remaining Dues & Complete Delivery</strong>
                        When the client arrives to pick up their clothes, click **"Complete / Deliver"**. If they have a remaining balance, click **"Collect Payment"** first, select their payment method (e.g. Cash or UPI), submit to clear the dues, and then mark the order as delivered/completed.
                    </div>
                </div>
            </div>
        </div>

    </main>

    <!-- Footer Credit Layout -->
    <footer class="bg-white border-t border-[#f2e6e3] py-4 px-6 flex flex-col sm:flex-row justify-between items-center text-xs text-[#7a625e] shrink-0">
        <div>
            &copy; <?php echo date('Y'); ?> <strong>Laundrify Inc.</strong> All rights reserved.
        </div>
        <div class="mt-1.5 sm:mt-0 font-medium">
            Designed and Developed by <a href="https://pranayparikh.vercel.app" target="_blank" class="text-[#cca096] hover:text-[#b38278] font-bold transition-colors underline decoration-dotted">Pranay Parikh</a>
        </div>
    </footer>

</body>
</html>
