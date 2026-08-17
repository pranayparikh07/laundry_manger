<?php
require_once 'db.php';
check_super_admin(); // Enforce Super Admin validation

$error_msg = '';
$success_msg = '';

// Handle Settings Update POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_settings') {
    $shop_name   = trim($_POST['shop_name'] ?? '');
    $entity_name = trim($_POST['entity_name'] ?? '');
    $phone       = trim($_POST['phone'] ?? '');
    $gstin       = trim($_POST['gstin'] ?? '');
    $address     = trim($_POST['address'] ?? '');

    try {
        $pdo->beginTransaction();
        
        $stmt = $pdo->prepare("INSERT INTO settings (settings_key, settings_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE settings_value = ?");
        
        $stmt->execute(['shop_name', $shop_name, $shop_name]);
        $stmt->execute(['entity_name', $entity_name, $entity_name]);
        $stmt->execute(['phone', $phone, $phone]);
        $stmt->execute(['gstin', $gstin, $gstin]);
        $stmt->execute(['address', $address, $address]);

        $pdo->commit();
        $success_msg = "Shop configurations saved and updated successfully!";
        
        // Refresh session vars if needed
        $_SESSION['shop_name'] = $shop_name;
    } catch (\PDOException $e) {
        $pdo->rollBack();
        $error_msg = "Failed to update configurations: " . $e->getMessage();
    }
}

// Fetch active settings values
$stmt_set = $pdo->query("SELECT * FROM settings");
$active_settings = [];
while ($row = $stmt_set->fetch()) {
    $active_settings[$row['settings_key']] = $row['settings_value'];
}

include 'header.php';
?>

<!-- Title Area -->
<div class="mb-6">
    <h1 class="text-2xl font-bold text-[#4a3734] tracking-tight">Shop Specifications</h1>
    <p class="text-[#7a625e] text-sm font-medium">Update the primary shop name, tax codes, and receipt contact numbers.</p>
</div>

<?php if ($success_msg): ?>
    <div class="mb-6 bg-[#e6f4ea] border border-[#a3cfb0] text-[#137333] px-4 py-3 rounded-xl text-sm font-semibold" role="alert">
        <span><?php echo htmlspecialchars($success_msg); ?></span>
    </div>
<?php endif; ?>

<?php if ($error_msg): ?>
    <div class="mb-6 bg-[#fce8e6] border border-[#f5c2c1] text-[#c5221f] px-4 py-3 rounded-xl text-sm font-semibold" role="alert">
        <span><?php echo htmlspecialchars($error_msg); ?></span>
    </div>
<?php endif; ?>

<!-- Settings Form Panel -->
<div class="max-w-2xl bg-white rounded-2xl border border-[#f2e6e3] shadow-md p-6 sm:p-8">
    <form action="admin-settings.php" method="POST" class="space-y-5">
        <input type="hidden" name="action" value="save_settings">
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-[#7a625e] uppercase tracking-wider">Shop Name</label>
                <input name="shop_name" type="text" required 
                    value="<?php echo htmlspecialchars($active_settings['shop_name'] ?? 'Tumbledry'); ?>"
                    class="mt-1.5 block w-full px-3.5 py-2.5 bg-[#fffbfb] border border-[#e2d5d2] rounded-xl text-[#4a3734] font-semibold text-sm focus:outline-none focus:ring-1 focus:ring-[#cca096] transition-all">
            </div>
            
            <div>
                <label class="block text-xs font-bold text-[#7a625e] uppercase tracking-wider">Legal Entity / M/s Name</label>
                <input name="entity_name" type="text" required 
                    value="<?php echo htmlspecialchars($active_settings['entity_name'] ?? 'M/s Anish Enterprise'); ?>"
                    class="mt-1.5 block w-full px-3.5 py-2.5 bg-[#fffbfb] border border-[#e2d5d2] rounded-xl text-[#4a3734] font-semibold text-sm focus:outline-none focus:ring-1 focus:ring-[#cca096] transition-all">
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-[#7a625e] uppercase tracking-wider">Customer Care Phone</label>
                <input name="phone" type="text" required 
                    value="<?php echo htmlspecialchars($active_settings['phone'] ?? '8080809334'); ?>"
                    class="mt-1.5 block w-full px-3.5 py-2.5 bg-[#fffbfb] border border-[#e2d5d2] rounded-xl text-[#4a3734] font-semibold text-sm focus:outline-none focus:ring-1 focus:ring-[#cca096] transition-all">
            </div>
            
            <div>
                <label class="block text-xs font-bold text-[#7a625e] uppercase tracking-wider">Store GSTIN Number</label>
                <input name="gstin" type="text" required 
                    value="<?php echo htmlspecialchars($active_settings['gstin'] ?? '24FLCPS3403R1ZP'); ?>"
                    class="mt-1.5 block w-full px-3.5 py-2.5 bg-[#fffbfb] border border-[#e2d5d2] rounded-xl text-[#4a3734] font-semibold text-sm focus:outline-none focus:ring-1 focus:ring-[#cca096] transition-all">
            </div>
        </div>

        <div>
            <label class="block text-xs font-bold text-[#7a625e] uppercase tracking-wider">Store Physical Address</label>
            <textarea name="address" rows="3" required
                class="mt-1.5 block w-full px-3.5 py-2.5 bg-[#fffbfb] border border-[#e2d5d2] rounded-xl text-[#4a3734] font-semibold text-sm focus:outline-none focus:ring-1 focus:ring-[#cca096] transition-all"><?php echo htmlspecialchars($active_settings['address'] ?? ''); ?></textarea>
        </div>

        <div class="pt-4 border-t border-[#f2e6e3] flex justify-end">
            <button type="submit" 
                class="px-6 py-3 bg-[#cca096] hover:bg-[#b38278] text-white font-bold text-sm rounded-xl shadow transition-colors flex items-center space-x-2">
                <i class="bi bi-check-lg"></i>
                <span>Save Configurations</span>
            </button>
        </div>
    </form>
</div>

<?php
include 'footer.php';
?>
