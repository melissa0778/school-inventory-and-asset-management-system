<?php
/**
 * front_end/dashboard.php
 * -----------------------------------------------------------
 * Single dashboard for all logged-in users.
 * Content adapts to the user's role.
 * -----------------------------------------------------------
 */

require_once __DIR__ . '/../back_end/functions.php';
startSession();

$user = currentUser();
if ($user === null) {
    header('Location: login.php');
    exit;
}

// ---------- Pull live numbers ----------
$conn = db();
$stats = [
    'totalAssets'       => (int) $conn->query('SELECT COUNT(*) FROM assets')->fetch_row()[0],
    'totalStock'        => (int) $conn->query('SELECT COUNT(*) FROM stock_items')->fetch_row()[0],
    'lowStockCount'     => (int) $conn->query('SELECT COUNT(*) FROM stock_items WHERE quantity_in_stock <= reorder_level')->fetch_row()[0],
    'activeMaintenance' => (int) $conn->query("SELECT COUNT(*) FROM maintenance_records WHERE status IN ('Reported','In Progress')")->fetch_row()[0],
];

// Extra numbers for specific roles
if ($user['role'] === 'Administrator') {
    $stats['totalUsers'] = (int) $conn->query('SELECT COUNT(*) FROM users')->fetch_row()[0];
}

if ($user['role'] === 'Bursar' || $user['role'] === 'Administrator') {
    $stats['totalAssetValue'] = (float) ($conn->query('SELECT COALESCE(SUM(purchase_cost),0) FROM assets')->fetch_row()[0] ?? 0);
}

$pageTitle = 'Dashboard';
$activeNav = 'dashboard';
require __DIR__ . '/includes/header.php';
?>

<?php if (isset($_GET['welcome'])): ?>
    <div class="alert alert-success">
        🎉 Welcome! Your administrator account was created successfully.
    </div>
<?php endif; ?>

<div class="welcome-banner">
    <h1>Hello, <?= htmlspecialchars($user['full_name']) ?> 👋</h1>
    <p>
        You're signed in as <strong><?= htmlspecialchars($user['role']) ?></strong>.
        Here's what's happening in your school today.
    </p>
</div>

<!-- ---------- Stat cards ---------- -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-label">Total Assets</div>
        <div class="stat-value"><?= number_format($stats['totalAssets']) ?></div>
    </div>

    <div class="stat-card">
        <div class="stat-label">Stock Items</div>
        <div class="stat-value"><?= number_format($stats['totalStock']) ?></div>
    </div>

    <div class="stat-card <?= $stats['lowStockCount'] > 0 ? 'warning' : 'success' ?>">
        <div class="stat-label">Low Stock Alerts</div>
        <div class="stat-value"><?= number_format($stats['lowStockCount']) ?></div>
    </div>

    <div class="stat-card <?= $stats['activeMaintenance'] > 0 ? 'danger' : '' ?>">
        <div class="stat-label">Active Maintenance</div>
        <div class="stat-value"><?= number_format($stats['activeMaintenance']) ?></div>
    </div>

    <?php if (isset($stats['totalAssetValue'])): ?>
        <div class="stat-card">
            <div class="stat-label">Total Asset Value</div>
            <div class="stat-value">UGX <?= number_format($stats['totalAssetValue'], 0) ?></div>
        </div>
    <?php endif; ?>

    <?php if (isset($stats['totalUsers'])): ?>
        <div class="stat-card">
            <div class="stat-label">System Users</div>
            <div class="stat-value"><?= number_format($stats['totalUsers']) ?></div>
        </div>
    <?php endif; ?>
</div>

<!-- ---------- Quick links ---------- -->
<div class="panel">
    <h2>Quick Actions</h2>
    <div class="quick-links">
        <a class="quick-link" href="assets.php">
            <span class="ql-icon">🖥️</span>
            <div class="ql-title">View Assets</div>
            <div class="ql-desc">Browse the asset register</div>
        </a>
        <a class="quick-link" href="stock.php">
            <span class="ql-icon">📦</span>
            <div class="ql-title">View Stock</div>
            <div class="ql-desc">Check consumable balances</div>
        </a>
        <a class="quick-link" href="reports.php">
            <span class="ql-icon">📊</span>
            <div class="ql-title">Reports</div>
            <div class="ql-desc">Generate summaries</div>
        </a>
        <?php if ($user['role'] === 'Administrator'): ?>
            <a class="quick-link" href="users.php">
                <span class="ql-icon">👥</span>
                <div class="ql-title">Manage Users</div>
                <div class="ql-desc">Add or edit accounts</div>
            </a>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>