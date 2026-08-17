<?php
require_once 'db.php';
check_super_admin(); // Enforce Super Admin validation

$error_msg = '';
$success_msg = '';

// Handle New Garment + Pricing Creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_garment') {
    $name        = trim($_POST['name'] ?? '');
    $category_id = intval($_POST['category_id'] ?? 0);
    $prices      = $_POST['prices'] ?? []; 

    if (!empty($name) && $category_id > 0) {
        try {
            $pdo->beginTransaction();
            
            // Set default icon path based on category
            $image_path = 'assets/garments/shirt.svg';
            if ($category_id === 1) $image_path = 'assets/garments/pant.svg';
            elseif ($category_id === 2) $image_path = 'assets/garments/saree.svg';
            elseif ($category_id === 3) $image_path = 'assets/garments/shorts.svg';
            elseif ($category_id === 4) $image_path = 'assets/garments/pillow.svg';
            elseif ($category_id === 5) $image_path = 'assets/garments/shoes.svg';

            // Insert garment header
            $stmt = $pdo->prepare("INSERT INTO garments (name, category_id, image_path) VALUES (?, ?, ?)");
            $stmt->execute([$name, $category_id, $image_path]);
            $garment_id = $pdo->lastInsertId();

            // Insert pricing
            $stmt_price = $pdo->prepare("INSERT INTO garment_pricing (garment_id, service_id, price) VALUES (?, ?, ?)");
            foreach ($prices as $service_id => $amount) {
                $amount = floatval($amount);
                if ($amount > 0) {
                    $stmt_price->execute([$garment_id, intval($service_id), $amount]);
                }
            }

            $pdo->commit();
            $success_msg = "Successfully registered '$name' in garment catalog!";
        } catch (\PDOException $e) {
            $pdo->rollBack();
            $error_msg = "Error registering garment: " . $e->getMessage();
        }
    } else {
        $error_msg = "Garment Name and Category are required!";
    }
}

// Handle Update Price adjustments
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_pricing') {
    $garment_id = intval($_POST['garment_id'] ?? 0);
    $service_id = intval($_POST['service_id'] ?? 0);
    $price      = floatval($_POST['price'] ?? 0);

    if ($garment_id > 0 && $service_id > 0) {
        try {
            $stmt_up = $pdo->prepare("INSERT INTO garment_pricing (garment_id, service_id, price) VALUES (?, ?, ?)
                                      ON DUPLICATE KEY UPDATE price = ?");
            $stmt_up->execute([$garment_id, $service_id, $price, $price]);
            $success_msg = "Rate updated successfully!";
        } catch (\PDOException $e) {
            $error_msg = "Failed to update pricing: " . $e->getMessage();
        }
    }
}

// Fetch all garments
$garment_list = $pdo->query("SELECT g.*, c.name as category_name FROM garments g JOIN categories c ON g.category_id = c.id ORDER BY g.id DESC")->fetchAll();

$categories = $pdo->query("SELECT * FROM categories WHERE name != 'Weight Based' ORDER BY id")->fetchAll();
$services = $pdo->query("SELECT * FROM services WHERE rate_type = 'piece' ORDER BY id")->fetchAll();

$prices_raw = $pdo->query("SELECT * FROM garment_pricing")->fetchAll();
$pricing_map = [];
foreach ($prices_raw as $pr) {
    $pricing_map[$pr['garment_id']][$pr['service_id']] = floatval($pr['price']);
}

include 'header.php';
?>

<!-- Title Area -->
<div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between space-y-4 md:space-y-0">
    <div>
        <h1 class="text-2xl font-bold text-[#4a3734] tracking-tight">Garment Catalog Setup</h1>
        <p class="text-[#7a625e] text-sm font-medium">Configure garments list, service mappings, and retail prices in Rupees.</p>
    </div>
    <div>
        <button type="button" data-bs-toggle="modal" data-bs-target="#addGarmentModal"
            class="px-4 py-2.5 bg-[#cca096] hover:bg-[#b38278] text-white rounded-xl shadow-sm text-sm font-bold flex items-center space-x-2 transition-colors">
            <i class="bi bi-plus-lg"></i>
            <span>ADD NEW GARMENT</span>
        </button>
    </div>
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

<!-- Catalog List Card -->
<div class="bg-white rounded-2xl border border-[#f2e6e3] overflow-hidden shadow-sm">
    <div class="px-6 py-4 bg-[#fef5f4]/30 border-b border-[#f2e6e3]">
        <h3 class="text-sm font-bold text-[#4a3734]">Garments Directory & Pricing List</h3>
    </div>
    
    <div class="overflow-x-auto">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr class="bg-[#fef5f4]/30">
                    <th class="px-6 py-3 text-xs font-bold text-[#7a625e] uppercase">Garment</th>
                    <th class="px-6 py-3 text-xs font-bold text-[#7a625e] uppercase">Category</th>
                    <?php foreach ($services as $srv): ?>
                        <th class="px-6 py-3 text-xs font-bold text-[#7a625e] uppercase text-center"><?php echo htmlspecialchars($srv['name']); ?> (₹)</th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#f2e6e3]">
                <?php foreach ($garment_list as $g): ?>
                    <tr>
                        <td class="px-6 py-4">
                            <div class="flex items-center space-x-3">
                                <div class="w-10 h-10 rounded-lg overflow-hidden bg-[#fffbfb] border border-[#e2d5d2] flex items-center justify-center p-1.5 shadow-sm">
                                    <img src="<?php echo htmlspecialchars($g['image_path']); ?>" alt="" class="w-8 h-8 object-contain">
                                </div>
                                <span class="font-bold text-[#4a3734] text-sm"><?php echo htmlspecialchars($g['name']); ?></span>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-[#7a625e] text-sm">
                            <span class="bg-[#fef5f4] border border-[#f5dbd5] px-2.5 py-1 rounded-lg text-xs font-bold text-[#cca096]">
                                <?php echo htmlspecialchars($g['category_name']); ?>
                            </span>
                        </td>
                        
                        <?php foreach ($services as $srv): ?>
                            <?php 
                            $price = $pricing_map[$g['id']][$srv['id']] ?? 0;
                            ?>
                            <td class="px-6 py-3 text-center">
                                <form action="admin-garments.php" method="POST" class="inline-flex items-center space-x-1.5 justify-center">
                                    <input type="hidden" name="action" value="update_pricing">
                                    <input type="hidden" name="garment_id" value="<?php echo $g['id']; ?>">
                                    <input type="hidden" name="service_id" value="<?php echo $srv['id']; ?>">
                                    
                                    <div class="relative max-w-[100px]">
                                        <span class="absolute inset-y-0 left-0 pl-2 flex items-center text-slate-400 font-bold">₹</span>
                                        <input type="number" name="price" value="<?php echo $price; ?>" step="0.01"
                                            class="block w-full pl-5 pr-2 py-1 bg-[#fffbfb] border border-[#e2d5d2] rounded-lg text-center font-bold text-[#4a3734] text-xs focus:ring-1 focus:ring-[#cca096] focus:outline-none"
                                            onchange="this.form.submit()">
                                    </div>
                                </form>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add Garment Modal -->
<div class="modal fade" id="addGarmentModal" tabindex="-1" aria-labelledby="addGarmentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-white border border-[#f2e6e3] rounded-2xl text-[#4a3734] shadow-md">
            <div class="modal-header border-bottom border-[#f2e6e3] px-6 py-4 bg-[#fef5f4]/30">
                <h5 class="modal-title font-bold text-[#4a3734] flex items-center space-x-2" id="addGarmentModalLabel">
                    <i class="bi bi-plus-lg text-[#cca096]"></i>
                    <span>ADD NEW CATALOG GARMENT</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="admin-garments.php" method="POST">
                <input type="hidden" name="action" value="add_garment">
                <div class="modal-body p-6 space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-[#7a625e] uppercase tracking-wider">Garment Name *</label>
                        <input name="name" type="text" required 
                            class="mt-1 block w-full px-4 py-2.5 bg-[#fffbfb] border border-[#e2d5d2] rounded-xl text-[#4a3734] placeholder-slate-400 focus:outline-none focus:ring-1 focus:ring-[#cca096] transition-all text-sm font-semibold"
                            placeholder="e.g. Silk Saree, Woolen Coat">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#7a625e] uppercase tracking-wider">Catalog Category *</label>
                        <select name="category_id" class="mt-1 block w-full px-4 py-2.5 bg-[#fffbfb] border border-[#e2d5d2] rounded-xl text-[#4a3734] font-semibold text-sm focus:outline-none focus:ring-1 focus:ring-[#cca096] transition-all">
                            <option value="">Select Category</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="border-t border-[#f2e6e3] pt-3">
                        <label class="block text-[10px] font-bold text-[#7a625e] uppercase tracking-wider mb-2">Set Initial Rates in Rupees</label>
                        <div class="grid grid-cols-2 gap-3">
                            <?php foreach ($services as $srv): ?>
                                <div>
                                    <label class="block text-[10px] font-bold text-[#7a625e]"><?php echo htmlspecialchars($srv['name']); ?></label>
                                    <div class="relative mt-1">
                                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400 font-semibold">₹</span>
                                        <input type="number" name="prices[<?php echo $srv['id']; ?>]" value="0.00" step="0.01"
                                            class="block w-full pl-6 pr-3 py-1.5 bg-[#fffbfb] border border-[#e2d5d2] rounded-xl text-[#4a3734] text-xs font-bold focus:outline-none focus:ring-1 focus:ring-[#cca096]">
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top border-[#f2e6e3] px-6 py-4 flex justify-end space-x-3">
                    <button type="button" class="px-4 py-2 bg-slate-100 text-[#7a625e] rounded-xl text-sm font-bold" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-[#cca096] text-white rounded-xl text-sm font-black shadow">Add Item</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
include 'footer.php';
?>
