<?php
// Sidebar navigation template - Laundrify Light Rose Gold (Responsive Drawer)
$current_page = basename($_SERVER['PHP_SELF']);
$role = $_SESSION['user_role'] ?? 'staff';

try {
    $stmt_name = $pdo->query("SELECT settings_value FROM settings WHERE settings_key = 'shop_name'");
    $shop_sidebar_name = $stmt_name->fetch()['settings_value'] ?? 'Laundrify';
} catch (\Exception $e) {
    $shop_sidebar_name = 'Laundrify';
}
?>
<!-- Sidebar Navigation Drawer -->
<aside id="sidebar-drawer" class="w-64 bg-white border-r border-[#f2e6e3] flex flex-col justify-between z-30 h-full shrink-0 shadow-lg lg:shadow-none fixed inset-y-0 left-0 -translate-x-full lg:translate-x-0 lg:relative transition-transform duration-300">
    <div class="flex flex-col">
        <!-- Brand Header Logo & Mobile Close Trigger -->
        <div class="h-16 flex items-center justify-between px-6 border-b border-[#f2e6e3] bg-white/50">
            <div class="flex items-center space-x-3">
                <div class="bg-[#cca096] p-1.5 rounded-xl text-white flex items-center justify-center shadow-sm">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15z" />
                    </svg>
                </div>
                <div class="flex flex-col leading-none">
                    <span class="text-base font-extrabold text-[#4a3734] tracking-wide"><?php echo htmlspecialchars($shop_sidebar_name); ?></span>
                    <span class="text-[9px] text-[#cca096] font-bold uppercase tracking-widest">Store Console</span>
                </div>
            </div>
            
            <!-- Mobile Close Button -->
            <button type="button" id="sidebar-close-btn" class="lg:hidden text-[#7a625e] hover:text-[#cca096] p-1 rounded-lg border border-[#e2d5d2] flex items-center justify-center transition-colors bg-[#fffbfb]">
                <i class="bi bi-x-lg text-sm flex"></i>
            </button>
        </div>

        <!-- Navigation Links -->
        <nav class="p-4 space-y-1.5 flex-1 overflow-y-auto">
            <!-- Search & Home -->
            <a href="index.php" class="flex items-center space-x-3 px-4 py-2.5 rounded-xl transition-all duration-200 <?php echo ($current_page == 'index.php') ? 'bg-[#cca096] text-white font-semibold shadow-sm' : 'text-[#7a625e] hover:bg-[#fef5f4] hover:text-[#cca096]'; ?>">
                <i class="bi bi-search text-base"></i>
                <span class="text-sm">Customer Search</span>
            </a>

            <!-- Dashboard statistics -->
            <a href="dashboard.php" class="flex items-center space-x-3 px-4 py-2.5 rounded-xl transition-all duration-200 <?php echo ($current_page == 'dashboard.php') ? 'bg-[#cca096] text-white font-semibold shadow-sm' : 'text-[#7a625e] hover:bg-[#fef5f4] hover:text-[#cca096]'; ?>">
                <i class="bi bi-speedometer2 text-base"></i>
                <span class="text-sm">Daily Dashboard</span>
            </a>

            <!-- Order Processing Queue -->
            <a href="order-queue.php" class="flex items-center space-x-3 px-4 py-2.5 rounded-xl transition-all duration-200 <?php echo ($current_page == 'order-queue.php') ? 'bg-[#cca096] text-white font-semibold shadow-sm' : 'text-[#7a625e] hover:bg-[#fef5f4] hover:text-[#cca096]'; ?>">
                <i class="bi bi-hourglass-split text-base"></i>
                <span class="text-sm">Live Order Queue</span>
            </a>

            <div class="pt-3 pb-1.5 px-4">
                <span class="text-[9px] font-bold text-[#cca096] uppercase tracking-widest">Configuration Panel</span>
            </div>

            <!-- Admin Controls (Super Admin Only) -->
            <?php if ($role === 'super_admin'): ?>
                <a href="admin-expenses.php" class="flex items-center space-x-3 px-4 py-2.5 rounded-xl transition-all duration-200 <?php echo ($current_page == 'admin-expenses.php') ? 'bg-[#cca096] text-white font-semibold shadow-sm' : 'text-[#7a625e] hover:bg-[#fef5f4] hover:text-[#cca096]'; ?>">
                    <i class="bi bi-cash-coin text-base"></i>
                    <span class="text-sm">Expense Ledger</span>
                </a>

                <a href="admin-garments.php" class="flex items-center space-x-3 px-4 py-2.5 rounded-xl transition-all duration-200 <?php echo ($current_page == 'admin-garments.php') ? 'bg-[#cca096] text-white font-semibold shadow-sm' : 'text-[#7a625e] hover:bg-[#fef5f4] hover:text-[#cca096]'; ?>">
                    <i class="bi bi-tags text-base"></i>
                    <span class="text-sm">Garment Prices</span>
                </a>
                
                <a href="admin-users.php" class="flex items-center space-x-3 px-4 py-2.5 rounded-xl transition-all duration-200 <?php echo ($current_page == 'admin-users.php') ? 'bg-[#cca096] text-white font-semibold shadow-sm' : 'text-[#7a625e] hover:bg-[#fef5f4] hover:text-[#cca096]'; ?>">
                    <i class="bi bi-people text-base"></i>
                    <span class="text-sm">User Directory</span>
                </a>

                <a href="admin-settings.php" class="flex items-center space-x-3 px-4 py-2.5 rounded-xl transition-all duration-200 <?php echo ($current_page == 'admin-settings.php') ? 'bg-[#cca096] text-white font-semibold shadow-sm' : 'text-[#7a625e] hover:bg-[#fef5f4] hover:text-[#cca096]'; ?>">
                    <i class="bi bi-sliders text-base"></i>
                    <span class="text-sm">Shop Settings</span>
                </a>
            <?php else: ?>
                <!-- Disable display and lock labels for Staff -->
                <div class="opacity-50 cursor-not-allowed flex items-center space-x-3 px-4 py-2.5 rounded-xl text-slate-300" title="Super Admin permissions required">
                    <i class="bi bi-cash-coin text-base"></i>
                    <span class="text-sm">Expense Ledger <i class="bi bi-lock-fill text-[10px] ms-1"></i></span>
                </div>
                <div class="opacity-50 cursor-not-allowed flex items-center space-x-3 px-4 py-2.5 rounded-xl text-slate-300" title="Super Admin permissions required">
                    <i class="bi bi-tags text-base"></i>
                    <span class="text-sm">Garment Prices <i class="bi bi-lock-fill text-[10px] ms-1"></i></span>
                </div>
                <div class="opacity-50 cursor-not-allowed flex items-center space-x-3 px-4 py-2.5 rounded-xl text-slate-300" title="Super Admin permissions required">
                    <i class="bi bi-people text-base"></i>
                    <span class="text-sm">User Directory <i class="bi bi-lock-fill text-[10px] ms-1"></i></span>
                </div>
                <div class="opacity-50 cursor-not-allowed flex items-center space-x-3 px-4 py-2.5 rounded-xl text-slate-300" title="Super Admin permissions required">
                    <i class="bi bi-sliders text-base"></i>
                    <span class="text-sm">Shop Settings <i class="bi bi-lock-fill text-[10px] ms-1"></i></span>
                </div>
            <?php endif; ?>

            <!-- Operator Settings (Everyone) -->
            <div class="pt-3 pb-1.5 px-4">
                <span class="text-[9px] font-bold text-[#cca096] uppercase tracking-widest">My Preferences</span>
            </div>
            
            <a href="profile.php" class="flex items-center space-x-3 px-4 py-2.5 rounded-xl transition-all duration-200 <?php echo ($current_page == 'profile.php') ? 'bg-[#cca096] text-white font-semibold shadow-sm' : 'text-[#7a625e] hover:bg-[#fef5f4] hover:text-[#cca096]'; ?>">
                <i class="bi bi-person-gear text-base"></i>
                <span class="text-sm">Profile Settings</span>
            </a>

            <a href="help.php" class="flex items-center space-x-3 px-4 py-2.5 rounded-xl transition-all duration-200 <?php echo ($current_page == 'help.php') ? 'bg-[#cca096] text-white font-semibold shadow-sm' : 'text-[#7a625e] hover:bg-[#fef5f4] hover:text-[#cca096]'; ?>">
                <i class="bi bi-question-circle text-base"></i>
                <span class="text-sm">User Guide</span>
            </a>
        </nav>
    </div>

    <!-- Bottom Actions -->
    <div class="p-4 border-t border-[#f2e6e3] bg-[#fef5f4]/30">
        <div class="text-xs text-[#7a625e] text-center mb-3">
            v2.67.27.1 • Live Server
        </div>
        <a href="logout.php" class="w-full flex items-center justify-center space-x-2 py-2 bg-red-50 border border-red-200 hover:bg-red-100 text-red-600 hover:text-red-700 rounded-xl transition-all text-xs font-bold shadow-sm">
            <i class="bi bi-box-arrow-left"></i>
            <span>Sign Out</span>
        </a>
    </div>
</aside>
