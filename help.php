<?php
require_once 'db.php';
include 'header.php';
?>

<!-- Title Area -->
<div class="mb-6">
    <h1 class="text-2xl font-bold text-[#4a3734] tracking-tight">Laundrify Operation Guide & User Manual</h1>
    <p class="text-[#7a625e] text-sm font-medium">A step-by-step technical guide explaining every feature, dashboard element, and transaction flow.</p>
</div>

<!-- Scrollable documentation panels (Rose Gold Light Theme styling) -->
<div class="grid grid-cols-1 xl:grid-cols-4 gap-6 mb-12">
    
    <!-- Left column: Navigation shortcuts (sticky in desktop) -->
    <div class="xl:col-span-1 space-y-3 font-semibold text-sm">
        <div class="bg-white rounded-2xl border border-[#f2e6e3] p-4 shadow-sm space-y-1">
            <span class="block text-xs font-bold text-[#cca096] uppercase tracking-wider mb-3">Guide Chapters</span>
            <a href="#authentication" class="block py-2 px-3 hover:bg-[#fef5f4] text-[#7a625e] hover:text-[#cca096] rounded-xl transition-all"><i class="bi bi-shield-lock me-2"></i>1. Logins & Security</a>
            <a href="#dashboard" class="block py-2 px-3 hover:bg-[#fef5f4] text-[#7a625e] hover:text-[#cca096] rounded-xl transition-all"><i class="bi bi-search me-2"></i>2. Search Console</a>
            <a href="#customer-profile" class="block py-2 px-3 hover:bg-[#fef5f4] text-[#7a625e] hover:text-[#cca096] rounded-xl transition-all"><i class="bi bi-person-circle me-2"></i>3. Ledger & Profiles</a>
            <a href="#order-booking" class="block py-2 px-3 hover:bg-[#fef5f4] text-[#7a625e] hover:text-[#cca096] rounded-xl transition-all"><i class="bi bi-tags me-2"></i>4. Order Checkouts</a>
            <a href="#order-queue" class="block py-2 px-3 hover:bg-[#fef5f4] text-[#7a625e] hover:text-[#cca096] rounded-xl transition-all"><i class="bi bi-hourglass-split me-2"></i>5. Operations Queue</a>
            <a href="#expenses" class="block py-2 px-3 hover:bg-[#fef5f4] text-[#7a625e] hover:text-[#cca096] rounded-xl transition-all"><i class="bi bi-calculator me-2"></i>6. Expense Manager</a>
            <a href="#invoices" class="block py-2 px-3 hover:bg-[#fef5f4] text-[#7a625e] hover:text-[#cca096] rounded-xl transition-all"><i class="bi bi-printer me-2"></i>7. Invoices & Receipts</a>
            <a href="#settings" class="block py-2 px-3 hover:bg-[#fef5f4] text-[#7a625e] hover:text-[#cca096] rounded-xl transition-all"><i class="bi bi-sliders me-2"></i>8. Shop Settings</a>
            <a href="#profile-settings" class="block py-2 px-3 hover:bg-[#fef5f4] text-[#7a625e] hover:text-[#cca096] rounded-xl transition-all"><i class="bi bi-person-gear me-2"></i>9. My Credentials</a>
            <a href="#responsiveness" class="block py-2 px-3 hover:bg-[#fef5f4] text-[#7a625e] hover:text-[#cca096] rounded-xl transition-all"><i class="bi bi-tv me-2"></i>10. Device Sizing</a>
        </div>
    </div>

    <!-- Right columns: Detailed guides content -->
    <div class="xl:col-span-3 space-y-6">
        
        <!-- Chapter 1: Logins & Security -->
        <section id="authentication" class="bg-white rounded-2xl border border-[#f2e6e3] p-6 shadow-sm scroll-mt-20">
            <h2 class="text-base font-bold text-[#4a3734] border-b border-[#f2e6e3] pb-3 mb-4 flex items-center space-x-2">
                <span class="bg-[#fef5f4] text-[#cca096] w-7 h-7 rounded-lg flex items-center justify-center font-bold text-xs">1</span>
                <span>Authentication & System Logins</span>
            </h2>
            <div class="text-xs text-[#7a625e] space-y-3 leading-relaxed">
                <p>
                    Laundrify uses a secure single-point login gateway ([login.php](file:///c:/xampp/htdocs/Laundry/login.php)) configured with role-based checks. 
                </p>
                <div class="p-3 bg-[#fffbfb] border border-[#e2d5d2] rounded-xl text-[#4a3734] font-semibold space-y-1">
                    <div>• Default Super Admin: Username: <code class="text-rose-600 bg-rose-50 px-1.5 py-0.5 rounded">admin</code> / Password: <code class="text-rose-600 bg-rose-50 px-1.5 py-0.5 rounded">admin123</code></div>
                    <div>• Default Staff Operator: Username: <code class="text-rose-600 bg-rose-50 px-1.5 py-0.5 rounded">staff</code> / Password: <code class="text-rose-600 bg-rose-50 px-1.5 py-0.5 rounded">staff123</code></div>
                </div>
                <p>
                    <strong>Security details:</strong> All passwords are hashed in the database using the standard <code class="bg-slate-100 px-1 py-0.5 rounded">PASSWORD_BCRYPT</code> (Bcrypt algorithm) to prevent unauthorized decryption in case of database leaks. Sessions are validated on all active page headers.
                </p>
            </div>
        </section>

        <!-- Chapter 2: Search Console -->
        <section id="dashboard" class="bg-white rounded-2xl border border-[#f2e6e3] p-6 shadow-sm scroll-mt-20">
            <h2 class="text-base font-bold text-[#4a3734] border-b border-[#f2e6e3] pb-3 mb-4 flex items-center space-x-2">
                <span class="bg-[#fef5f4] text-[#cca096] w-7 h-7 rounded-lg flex items-center justify-center font-bold text-xs">2</span>
                <span>Main Search Console & Customer Intake</span>
            </h2>
            <div class="text-xs text-[#7a625e] space-y-3 leading-relaxed">
                <p>
                    The main dashboard homepage ([index.php](file:///c:/xampp/htdocs/Laundry/index.php)) serves as the intake starting point:
                </p>
                <ul class="list-disc pl-5 space-y-1">
                    <li><strong>Search Customer Toggle:</strong> Type a client's Name, mobile number, or address. Results are displayed instantly in a list.</li>
                    <li><strong>Search Invoice Toggle:</strong> Query order receipts by their unique booking code (e.g. <code class="font-bold">T7108</code>) to track operational stages or process payments.</li>
                    <li><strong>ADD NEW CUSTOMER button:</strong> Clicking this button launches a popup modal form to collect a new customer's Name, Mobile, Email, and Address. Saves client data directly and redirects operators to the profile details page.</li>
                </ul>
            </div>
        </section>

        <!-- Chapter 3: Ledger & Profiles -->
        <section id="customer-profile" class="bg-white rounded-2xl border border-[#f2e6e3] p-6 shadow-sm scroll-mt-20">
            <h2 class="text-base font-bold text-[#4a3734] border-b border-[#f2e6e3] pb-3 mb-4 flex items-center space-x-2">
                <span class="bg-[#fef5f4] text-[#cca096] w-7 h-7 rounded-lg flex items-center justify-center font-bold text-xs">3</span>
                <span>Customer Profile ledger & payment clearings</span>
            </h2>
            <div class="text-xs text-[#7a625e] space-y-3 leading-relaxed">
                <p>
                    Each customer profile page ([customer-details.php](file:///c:/xampp/htdocs/Laundry/customer-details.php)) calculates live account diagnostics:
                </p>
                <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
                    <div class="bg-[#fffbfb] border border-[#f2e6e3] p-2.5 rounded-xl"><strong class="text-[#4a3734]">Last Visit:</strong> Days since the client's last order.</div>
                    <div class="bg-[#fffbfb] border border-[#f2e6e3] p-2.5 rounded-xl"><strong class="text-[#4a3734]">Outstanding Dues:</strong> Aggregate remaining unpaid balances.</div>
                    <div class="bg-[#fffbfb] border border-[#f2e6e3] p-2.5 rounded-xl"><strong class="text-[#4a3734]">Loyalty Points:</strong> Earned automatically (1 point per ₹100 payment).</div>
                </div>
                <p>
                    <strong>Collect Payment Source Form:</strong> Click the "Collect ₹X" button next to any unpaid order. The modal will ask for the <strong>Payment Source</strong> (Cash, Card swipe, UPI GooglePay/Paytm, or Store credits). Confirming updates the database ledger instantly, clearing balances and logs payment details locally without requiring external APIs or gateways.
                </p>
            </div>
        </section>

        <!-- Chapter 4: Order Checkouts -->
        <section id="order-booking" class="bg-white rounded-2xl border border-[#f2e6e3] p-6 shadow-sm scroll-mt-20">
            <h2 class="text-base font-bold text-[#4a3734] border-b border-[#f2e6e3] pb-3 mb-4 flex items-center space-x-2">
                <span class="bg-[#fef5f4] text-[#cca096] w-7 h-7 rounded-lg flex items-center justify-center font-bold text-xs">4</span>
                <span>Order Checkouts (Piece & Weight Booking)</span>
            </h2>
            <div class="text-xs text-[#7a625e] space-y-3 leading-relaxed">
                <p>
                    Select "Order Per Piece" or "Order Per Weight" from the customer details profile page:
                </p>
                <div class="space-y-2.5">
                    <div class="bg-[#fffbfb] p-3 rounded-xl border border-[#f2e6e3]">
                        <strong class="text-[#cca096] uppercase font-bold block mb-1">Per Piece Booking Mode</strong>
                        1. Click the "Add Garment" trigger to open the selection catalog.<br>
                        2. Select a service tab (e.g. Dry Clean, Steam Iron) and filter garments by Category (Men, Women, Kids, etc.).<br>
                        3. Click a garment card (e.g. Pant, Saree). Configure the brand, color, defect details, quantity, and rate overrides in the right panel, then click "Add to Order".
                    </div>
                    <div class="bg-[#fffbfb] p-3 rounded-xl border border-[#f2e6e3]">
                        <strong class="text-[#cca096] uppercase font-bold block mb-1">Weight-Based Booking Mode</strong>
                        1. Click "Add Weight Item" to open the weight panel.<br>
                        2. Select a service category (e.g. Wash and Fold, Wash and Steam).<br>
                        3. Input the weight in kilograms (KG), rate per KG, and the estimated count of garments, then click "Add to Cart".
                    </div>
                    <div class="bg-[#fffbfb] p-3 rounded-xl border border-[#f2e6e3]">
                        <strong class="text-[#cca096] uppercase font-bold block mb-1">Top-Up Add-on Services</strong>
                        Click "Select Top Ups" to append extra services (e.g., starching, hanger packaging, pickup & delivery charges, or express delivery rates). Select a maximum of four add-on top-up services.
                    </div>
                </div>
                <p>
                    <strong>Saving the Order:</strong> Verify the discount values (Flat or percentage), advance payment amount, payment source, delivery dates, and print flags (Home Delivery, print tags/receipt toggles). Press **Ctrl+S** or click "Save Order" to save the booking and generate the invoice.
                </p>
            </div>
        </section>

        <!-- Chapter 5: Operations Queue -->
        <section id="order-queue" class="bg-white rounded-2xl border border-[#f2e6e3] p-6 shadow-sm scroll-mt-20">
            <h2 class="text-base font-bold text-[#4a3734] border-b border-[#f2e6e3] pb-3 mb-4 flex items-center space-x-2">
                <span class="bg-[#fef5f4] text-[#cca096] w-7 h-7 rounded-lg flex items-center justify-center font-bold text-xs">5</span>
                <span>Operations Status Queue Tracker</span>
            </h2>
            <div class="text-xs text-[#7a625e] space-y-3 leading-relaxed">
                <p>
                    The operations queue ([order-queue.php](file:///c:/xampp/htdocs/Laundry/order-queue.php)) acts as a Kanban pipeline tracking jobs through three columns:
                </p>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <div class="bg-[#fcf0ed] border border-[#f5dbd5] p-3 rounded-xl text-[#7a625e]">
                        <strong class="text-[#4a3734] block">Pending Intake</strong>
                        New orders waiting. Click **"Start Washing"** to move the order to the next phase.
                    </div>
                    <div class="bg-blue-50 border border-blue-100 p-3 rounded-xl text-blue-800">
                        <strong class="text-blue-900 block">Processing/Washing</strong>
                        Active jobs. Click **"Mark as Ready"** when washing and ironing is completed.
                    </div>
                    <div class="bg-purple-50 border border-purple-100 p-3 rounded-xl text-purple-800">
                        <strong class="text-purple-900 block">Ready for Collection</strong>
                        Waiting for delivery. Click **"Complete / Deliver"** to finalize the order.
                    </div>
                </div>
                <p>
                    <strong>Outstanding check:</strong> If you try to deliver/complete an order that still has a remaining unpaid balance, Laundrify will block completion and redirect the operator to the client profile details page to settle the dues first.
                </p>
            </div>
        </section>

        <!-- Chapter 6: Expense Manager -->
        <section id="expenses" class="bg-white rounded-2xl border border-[#f2e6e3] p-6 shadow-sm scroll-mt-20">
            <h2 class="text-base font-bold text-[#4a3734] border-b border-[#f2e6e3] pb-3 mb-4 flex items-center space-x-2">
                <span class="bg-[#fef5f4] text-[#cca096] w-7 h-7 rounded-lg flex items-center justify-center font-bold text-xs">6</span>
                <span>Expense Ledger & Net Income Calculations</span>
            </h2>
            <div class="text-xs text-[#7a625e] space-y-3 leading-relaxed">
                <p>
                    Access the Expense Ledger ([admin-expenses.php](file:///c:/xampp/htdocs/Laundry/admin-expenses.php)) as a Super Admin to log daily costs:
                </p>
                <ul class="list-disc pl-5 space-y-1">
                    <li>Input the Expense Title, Category (Utility Bills, Rent, Chemicals, salaries), and Amount in Rupees.</li>
                    <li>The system records the dates, logs notes, and recalculates the grand totals.</li>
                    <li><strong>Net profit tracking:</strong> The dashboard ([dashboard.php](file:///c:/xampp/htdocs/Laundry/dashboard.php)) pulls today's expense totals and subtracts them from daily sales revenue to display a live "Net Income Today" profit card.</li>
                </ul>
            </div>
        </section>

        <!-- Chapter 7: Invoices & Receipts -->
        <section id="invoices" class="bg-white rounded-2xl border border-[#f2e6e3] p-6 shadow-sm scroll-mt-20">
            <h2 class="text-base font-bold text-[#4a3734] border-b border-[#f2e6e3] pb-3 mb-4 flex items-center space-x-2">
                <span class="bg-[#fef5f4] text-[#cca096] w-7 h-7 rounded-lg flex items-center justify-center font-bold text-xs">7</span>
                <span>Invoicing & Receipt Printing layouts</span>
            </h2>
            <div class="text-xs text-[#7a625e] space-y-3 leading-relaxed">
                <p>
                    The printing portal ([invoice.php](file:///c:/xampp/htdocs/Laundry/invoice.php)) provides a dual-print utility:
                </p>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="bg-[#fffbfb] border border-[#f2e6e3] p-3.5 rounded-xl">
                        <strong class="text-[#cca096] block mb-1">1. 80mm Thermal Receipt (Bill)</strong>
                        A narrow layout containing the company name, customer details, barcode tag codes, itemized garment table, subtotal, discount, tax values, and booking operators. Optimized for quick receipt printers.
                    </div>
                    <div class="bg-[#fffbfb] border border-[#f2e6e3] p-3.5 rounded-xl">
                        <strong class="text-[#cca096] block mb-1">2. A4 Document Invoice</strong>
                        A formal invoice containing company tax details (GSTIN, legal entity registration), billed client addresses, logistics columns, and authorized signatory tags.
                    </div>
                </div>
                <p>
                    <strong>Printing details:</strong> CSS print rules hide sidebar drawers and navigation headers on printing output, allowing clean browser printing without visual clutter.
                </p>
            </div>
        </section>

        <!-- Chapter 8: Shop Settings -->
        <section id="settings" class="bg-white rounded-2xl border border-[#f2e6e3] p-6 shadow-sm scroll-mt-20">
            <h2 class="text-base font-bold text-[#4a3734] border-b border-[#f2e6e3] pb-3 mb-4 flex items-center space-x-2">
                <span class="bg-[#fef5f4] text-[#cca096] w-7 h-7 rounded-lg flex items-center justify-center font-bold text-xs">8</span>
                <span>Dynamic Shop Settings</span>
            </h2>
            <div class="text-xs text-[#7a625e] space-y-3 leading-relaxed">
                <p>
                    Super Admins can edit shop settings at ([admin-settings.php](file:///c:/xampp/htdocs/Laundry/admin-settings.php)) to update billing configurations:
                </p>
                <ul class="list-disc pl-5 space-y-1">
                    <li><strong>Shop Name:</strong> Changes the main store name (e.g. Laundrify) shown in headers, logins, and receipts.</li>
                    <li><strong>Entity Legal Name:</strong> Edits the registered business name (e.g. M/s Anish Enterprise).</li>
                    <li><strong>GSTIN:</strong> Sets the store tax identification code (printed on tax invoices).</li>
                    <li><strong>Address & Phone:</strong> Modifies contact phone numbers and store address details.</li>
                </ul>
            </div>
        </section>

        <!-- Chapter 9: My Credentials -->
        <section id="profile-settings" class="bg-white rounded-2xl border border-[#f2e6e3] p-6 shadow-sm scroll-mt-20">
            <h2 class="text-base font-bold text-[#4a3734] border-b border-[#f2e6e3] pb-3 mb-4 flex items-center space-x-2">
                <span class="bg-[#fef5f4] text-[#cca096] w-7 h-7 rounded-lg flex items-center justify-center font-bold text-xs">9</span>
                <span>Operator Profile & Password Updates</span>
            </h2>
            <div class="text-xs text-[#7a625e] space-y-3 leading-relaxed">
                <p>
                    Any operator can access the Profile Settings page ([profile.php](file:///c:/xampp/htdocs/Laundry/profile.php)) to update account details:
                </p>
                <ul class="list-disc pl-5 space-y-1">
                    <li>Operators can update their Full Name and Email Address.</li>
                    <li>To update passwords, fill in the **New Password** and **Confirm Password** fields.</li>
                    <li>Entering your **Current Password** is required to verify changes. This checks their active hashed password before updating the database.</li>
                </ul>
            </div>
        </section>

        <!-- Chapter 10: Device Sizing -->
        <section id="responsiveness" class="bg-white rounded-2xl border border-[#f2e6e3] p-6 shadow-sm scroll-mt-20">
            <h2 class="text-base font-bold text-[#4a3734] border-b border-[#f2e6e3] pb-3 mb-4 flex items-center space-x-2">
                <span class="bg-[#fef5f4] text-[#cca096] w-7 h-7 rounded-lg flex items-center justify-center font-bold text-xs">10</span>
                <span>Responsive Viewport Guidelines</span>
            </h2>
            <div class="text-xs text-[#7a625e] space-y-3 leading-relaxed">
                <p>
                    Laundrify dynamically adjusts to all screen sizes:
                </p>
                <ul class="list-disc pl-5 space-y-1">
                    <li><strong>Smartwatch Viewports ($\le 320\text{px}$):</strong> base font-size scales to `11px`, margins collapse, the sidebar collapses into a drawer, and tables stack vertically into block-level elements for wearable screen navigation.</li>
                    <li><strong>Mobiles & Tablets ($321\text{px}$ to $1023\text{px}$):</strong> Click the hamburger toggle in the top-left header to open the sidebar. The blur backdrop overlay closes navigation drawer automatically when clicked outside.</li>
                    <li><strong>IMAX & 4K Displays ($\ge 2000\text{px}$):</strong> The layout wraps inside a maximum width container centered in the browser window to maintain readability.</li>
                </ul>
            </div>
        </section>

    </div>
</div>

<?php
include 'footer.php';
?>
