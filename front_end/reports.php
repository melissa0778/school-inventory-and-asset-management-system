<?php
/**
 * front_end/reports.php
 * -----------------------------------------------------------
 * Reports page with four tabs:
 *   1. Assets by Category
 *   2. Assets by Location
 *   3. Stock Levels
 *   4. Maintenance
 * All data is loaded from the API on page load, then rendered
 * with plain JavaScript (no page reloads between tabs).
 * -----------------------------------------------------------
 */

require_once __DIR__ . '/../back_end/functions.php';
startSession();

$user = currentUser();
if ($user === null) {
    header('Location: login.php');
    exit;
}

$pageTitle = 'Reports';
$activeNav = 'reports';
require __DIR__ . '/includes/header.php';
?>

<style>
.tabs {
    display: flex;
    gap: 6px;
    border-bottom: 2px solid #e5e7eb;
    margin-bottom: 22px;
    flex-wrap: wrap;
}

.tab-btn {
    background: transparent;
    border: none;
    padding: 12px 18px;
    cursor: pointer;
    font-size: 0.95rem;
    font-weight: 600;
    color: #6b7280;
    border-bottom: 3px solid transparent;
    margin-bottom: -2px;
    transition: all 0.15s;
}

.tab-btn:hover { color: #1e3a8a; background: #f9fafb; border-radius: 8px 8px 0 0; }

.tab-btn.active {
    color: #1e3a8a;
    border-bottom-color: #1e3a8a;
}

.tab-panel { display: none; }
.tab-panel.active { display: block; }

.report-card {
    background: #fff;
    border-radius: 12px;
    padding: 24px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.05);
    margin-bottom: 20px;
}

.report-card h2 {
    font-size: 1.15rem;
    margin-bottom: 4px;
    color: #111827;
}

.report-card .desc {
    color: #6b7280;
    font-size: 0.9rem;
    margin-bottom: 18px;
}

.summary-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
    gap: 14px;
    margin-bottom: 20px;
}

.summary-box {
    background: #f9fafb;
    border: 1px solid #e5e7eb;
    border-radius: 10px;
    padding: 16px;
}

.summary-box .label {
    font-size: 0.8rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: #6b7280;
    font-weight: 600;
}

.summary-box .value {
    font-size: 1.6rem;
    font-weight: 700;
    color: #111827;
    margin-top: 4px;
}

.data-table {
    width: 100%;
    border-collapse: collapse;
    background: #fff;
}

.data-table th {
    background: #f9fafb;
    text-align: left;
    padding: 12px 14px;
    font-size: 0.8rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: #6b7280;
    border-bottom: 1px solid #e5e7eb;
}

.data-table td {
    padding: 12px 14px;
    border-bottom: 1px solid #f3f4f6;
    font-size: 0.92rem;
    color: #111827;
}

.data-table tr:last-child td { border-bottom: none; }
.data-table tbody tr:hover { background: #f9fafb; }
.data-table td.num { text-align: right; font-variant-numeric: tabular-nums; }

.bar-wrap {
    background: #f3f4f6;
    border-radius: 999px;
    height: 8px;
    overflow: hidden;
    margin-top: 6px;
    min-width: 80px;
}

.bar-fill {
    background: linear-gradient(90deg, #3b82f6, #1e3a8a);
    height: 100%;
    border-radius: 999px;
    transition: width 0.4s;
}

.badge {
    display: inline-block;
    padding: 3px 10px;
    border-radius: 999px;
    font-size: 0.75rem;
    font-weight: 600;
}

.badge.ok    { background: #dcfce7; color: #166534; }
.badge.low   { background: #fef3c7; color: #92400e; }
.badge.out   { background: #fee2e2; color: #991b1b; }
.badge.info  { background: #dbeafe; color: #1e40af; }
.badge.warn  { background: #fed7aa; color: #9a3412; }
.badge.done  { background: #e5e7eb; color: #374151; }

.loading {
    text-align: center;
    padding: 40px;
    color: #6b7280;
}

.print-btn {
    float: right;
    margin-top: -8px;
}

@media print {
    .topbar, .tabs, .page-header, .print-btn, .page-footer { display: none !important; }
    .tab-panel { display: block !important; }
    .tab-panel:not(.active) { display: none !important; }
    .container { max-width: 100%; margin: 0; padding: 0; }
}
</style>

<div class="page-header">
    <div>
        <h1 class="page-title">Reports</h1>
        <p class="page-subtitle">Summary views of the school's assets and stock.</p>
    </div>
    <button class="btn btn-secondary print-btn" onclick="window.print()">🖨 Print</button>
</div>

<div class="tabs">
    <button class="tab-btn active" data-tab="by-category"  onclick="switchTab('by-category', this)">Assets by Category</button>
    <button class="tab-btn" data-tab="by-location"  onclick="switchTab('by-location', this)">Assets by Location</button>
    <button class="tab-btn" data-tab="stock-levels" onclick="switchTab('stock-levels', this)">Stock Levels</button>
    <button class="tab-btn" data-tab="maintenance"  onclick="switchTab('maintenance', this)">Maintenance</button>
</div>

<!-- 1) ASSETS BY CATEGORY -->
<section class="tab-panel active" id="tab-by-category">
    <div class="report-card">
        <h2>Assets by Category</h2>
        <p class="desc">How many assets of each type the school owns, and their total acquisition value.</p>
        <div class="summary-grid" id="catSummary"></div>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Category</th>
                    <th class="num">Assets</th>
                    <th class="num">Total Value (UGX)</th>
                    <th style="width:180px;">Distribution</th>
                </tr>
            </thead>
            <tbody id="catBody">
                <tr><td colspan="4" class="loading">Loading…</td></tr>
            </tbody>
        </table>
    </div>
</section>

<!-- 2) ASSETS BY LOCATION -->
<section class="tab-panel" id="tab-by-location">
    <div class="report-card">
        <h2>Assets by Location</h2>
        <p class="desc">Where the school's assets are currently held.</p>
        <div class="summary-grid" id="locSummary"></div>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Location</th>
                    <th>Type</th>
                    <th class="num">Assets</th>
                    <th class="num">Total Value (UGX)</th>
                    <th style="width:180px;">Distribution</th>
                </tr>
            </thead>
            <tbody id="locBody">
                <tr><td colspan="5" class="loading">Loading…</td></tr>
            </tbody>
        </table>
    </div>
</section>

<!-- 3) STOCK LEVELS -->
<section class="tab-panel" id="tab-stock-levels">
    <div class="report-card">
        <h2>Stock Levels</h2>
        <p class="desc">Current balance of every consumable item, sorted by urgency.</p>
        <div class="summary-grid" id="stockSummary"></div>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Item</th>
                    <th>Unit</th>
                    <th class="num">In Stock</th>
                    <th class="num">Reorder</th>
                    <th class="num">Value (UGX)</th>
                    <th>State</th>
                </tr>
            </thead>
            <tbody id="stockBody">
                <tr><td colspan="7" class="loading">Loading…</td></tr>
            </tbody>
        </table>
    </div>
</section>

<!-- 4) MAINTENANCE -->
<section class="tab-panel" id="tab-maintenance">
    <div class="report-card">
        <h2>Maintenance Records</h2>
        <p class="desc">All repairs and service jobs carried out on school assets.</p>
        <div class="summary-grid" id="maintSummary"></div>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Asset</th>
                    <th>Type</th>
                    <th>Provider</th>
                    <th>Start</th>
                    <th>Completed</th>
                    <th class="num">Cost (UGX)</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody id="maintBody">
                <tr><td colspan="7" class="loading">Loading…</td></tr>
            </tbody>
        </table>
    </div>
</section>

<script>
const API = '../back_end/apis.php';

/* ------------ Tab switching ------------ */
function switchTab(name, btn) {
    document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.getElementById('tab-' + name).classList.add('active');
    btn.classList.add('active');
}

/* ------------ Helpers ------------ */
function fmt(n) {
    if (n === null || n === undefined) return '—';
    return new Intl.NumberFormat('en-UG').format(n);
}
function esc(s) {
    return String(s ?? '').replace(/[&<>"']/g, c => ({
        '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'
    }[c]));
}
async function api(action) {
    const res = await fetch(`${API}?action=${action}`);
    return await res.json();
}

/* ------------ 1) Assets by Category ------------ */
async function loadCategoryReport() {
    const json = await api('report_assets_by_category');
    if (!json.success) { document.getElementById('catBody').innerHTML =
        `<tr><td colspan="4" class="loading">Error: ${esc(json.error)}</td></tr>`; return; }
    const rows = json.data;

    const totalAssets = rows.reduce((s, r) => s + r.asset_count, 0);
    const totalValue  = rows.reduce((s, r) => s + r.total_value, 0);
    const maxCount    = Math.max(1, ...rows.map(r => r.asset_count));

    document.getElementById('catSummary').innerHTML = `
        <div class="summary-box"><div class="label">Categories</div><div class="value">${rows.length}</div></div>
        <div class="summary-box"><div class="label">Total Assets</div><div class="value">${fmt(totalAssets)}</div></div>
        <div class="summary-box"><div class="label">Total Value</div><div class="value">UGX ${fmt(totalValue)}</div></div>
    `;

    document.getElementById('catBody').innerHTML = rows.map(r => `
        <tr>
            <td><strong>${esc(r.category_name)}</strong></td>
            <td class="num">${fmt(r.asset_count)}</td>
            <td class="num">${fmt(r.total_value)}</td>
            <td>
                <div class="bar-wrap">
                    <div class="bar-fill" style="width:${(r.asset_count / maxCount) * 100}%"></div>
                </div>
            </td>
        </tr>
    `).join('') || `<tr><td colspan="4" class="loading">No data.</td></tr>`;
}

/* ------------ 2) Assets by Location ------------ */
async function loadLocationReport() {
    const json = await api('report_assets_by_location');
    if (!json.success) { document.getElementById('locBody').innerHTML =
        `<tr><td colspan="5" class="loading">Error: ${esc(json.error)}</td></tr>`; return; }
    const rows = json.data;

    const totalAssets = rows.reduce((s, r) => s + r.asset_count, 0);
    const totalValue  = rows.reduce((s, r) => s + r.total_value, 0);
    const maxCount    = Math.max(1, ...rows.map(r => r.asset_count));

    document.getElementById('locSummary').innerHTML = `
        <div class="summary-box"><div class="label">Locations</div><div class="value">${rows.length}</div></div>
        <div class="summary-box"><div class="label">Total Assets</div><div class="value">${fmt(totalAssets)}</div></div>
        <div class="summary-box"><div class="label">Total Value</div><div class="value">UGX ${fmt(totalValue)}</div></div>
    `;

    document.getElementById('locBody').innerHTML = rows.map(r => `
        <tr>
            <td><strong>${esc(r.location_name)}</strong></td>
            <td>${esc(r.location_type)}</td>
            <td class="num">${fmt(r.asset_count)}</td>
            <td class="num">${fmt(r.total_value)}</td>
            <td>
                <div class="bar-wrap">
                    <div class="bar-fill" style="width:${(r.asset_count / maxCount) * 100}%"></div>
                </div>
            </td>
        </tr>
    `).join('') || `<tr><td colspan="5" class="loading">No data.</td></tr>`;
}

/* ------------ 3) Stock Levels ------------ */
async function loadStockReport() {
    const json = await api('report_stock_levels');
    if (!json.success) { document.getElementById('stockBody').innerHTML =
        `<tr><td colspan="7" class="loading">Error: ${esc(json.error)}</td></tr>`; return; }
    const rows = json.data;

    const total   = rows.length;
    const healthy = rows.filter(r => r.stock_state === 'ok').length;
    const low     = rows.filter(r => r.stock_state === 'low').length;
    const out     = rows.filter(r => r.stock_state === 'out').length;

    document.getElementById('stockSummary').innerHTML = `
        <div class="summary-box"><div class="label">Items</div><div class="value">${total}</div></div>
        <div class="summary-box"><div class="label">Healthy</div><div class="value" style="color:#166534;">${healthy}</div></div>
        <div class="summary-box"><div class="label">Low Stock</div><div class="value" style="color:#92400e;">${low}</div></div>
        <div class="summary-box"><div class="label">Out of Stock</div><div class="value" style="color:#991b1b;">${out}</div></div>
    `;

    const badge = {
        ok:  '<span class="badge ok">✓ OK</span>',
        low: '<span class="badge low">⚠ Low</span>',
        out: '<span class="badge out">✕ Out</span>'
    };

    document.getElementById('stockBody').innerHTML = rows.map(r => {
        const value = (r.unit_cost ?? 0) * r.quantity_in_stock;
        return `
            <tr>
                <td><strong>${esc(r.item_code)}</strong></td>
                <td>${esc(r.item_name)}</td>
                <td>${esc(r.unit_of_measure)}</td>
                <td class="num">${fmt(r.quantity_in_stock)}</td>
                <td class="num">${fmt(r.reorder_level)}</td>
                <td class="num">${fmt(value)}</td>
                <td>${badge[r.stock_state] || ''}</td>
            </tr>
        `;
    }).join('') || `<tr><td colspan="7" class="loading">No data.</td></tr>`;
}

/* ------------ 4) Maintenance ------------ */
async function loadMaintenanceReport() {
    const json = await api('report_maintenance');
    if (!json.success) { document.getElementById('maintBody').innerHTML =
        `<tr><td colspan="7" class="loading">Error: ${esc(json.error)}</td></tr>`; return; }
    const rows = json.data;

    const total = rows.length;
    const active = rows.filter(r => ['Reported','In Progress'].includes(r.status)).length;
    const done   = rows.filter(r => r.status === 'Completed').length;
    const cost   = rows.reduce((s, r) => s + (r.cost ?? 0), 0);

    document.getElementById('maintSummary').innerHTML = `
        <div class="summary-box"><div class="label">Records</div><div class="value">${total}</div></div>
        <div class="summary-box"><div class="label">Active</div><div class="value" style="color:#9a3412;">${active}</div></div>
        <div class="summary-box"><div class="label">Completed</div><div class="value" style="color:#166534;">${done}</div></div>
        <div class="summary-box"><div class="label">Total Cost</div><div class="value">UGX ${fmt(cost)}</div></div>
    `;

    const statusBadge = {
        'Reported':    '<span class="badge info">Reported</span>',
        'In Progress': '<span class="badge warn">In Progress</span>',
        'Completed':   '<span class="badge done">Completed</span>',
        'Abandoned':   '<span class="badge out">Abandoned</span>'
    };

    document.getElementById('maintBody').innerHTML = rows.map(r => `
        <tr>
            <td>
                <strong>${esc(r.asset_tag ?? '—')}</strong>
                <div style="font-size:0.8rem;color:#6b7280;">${esc(r.asset_name ?? '')}</div>
            </td>
            <td>${esc(r.maintenance_type)}</td>
            <td>${esc(r.service_provider ?? '—')}</td>
            <td>${esc(r.start_date)}</td>
            <td>${esc(r.completion_date ?? '—')}</td>
            <td class="num">${fmt(r.cost)}</td>
            <td>${statusBadge[r.status] || esc(r.status)}</td>
        </tr>
    `).join('') || `<tr><td colspan="7" class="loading">No maintenance records yet.</td></tr>`;
}

/* ------------ Boot ------------ */
loadCategoryReport();
loadLocationReport();
loadStockReport();
loadMaintenanceReport();
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>