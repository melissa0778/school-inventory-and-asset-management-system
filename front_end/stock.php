<?php
/**
 * front_end/stock.php
 * -----------------------------------------------------------
 * Consumable stock page.
 *  - List stock items with low-stock highlighting
 *  - Receive stock (increase quantity)
 *  - Issue stock (decrease quantity)
 *  - Add new stock item to the catalog
 * -----------------------------------------------------------
 */

require_once __DIR__ . '/../back_end/functions.php';
startSession();

$user = currentUser();
if ($user === null) {
    header('Location: login.php');
    exit;
}

// ---------- Load data ----------
$conn = db();

$items = [];
$res = $conn->query('
    SELECT
        s.item_id, s.item_code, s.item_name, s.unit_of_measure,
        s.reorder_level, s.quantity_in_stock, s.unit_cost,
        s.category_id, c.category_name,
        (s.quantity_in_stock <= s.reorder_level) AS is_low
    FROM stock_items s
    LEFT JOIN asset_categories c ON s.category_id = c.category_id
    ORDER BY s.item_name ASC
');
while ($r = $res->fetch_assoc()) {
    $r['is_low'] = (bool)$r['is_low'];
    $items[] = $r;
}

$categories = [];
$res = $conn->query('SELECT category_id, category_name FROM asset_categories ORDER BY category_name');
while ($r = $res->fetch_assoc()) $categories[] = $r;

$departments = [];
$res = $conn->query('SELECT department_id, department_name FROM departments ORDER BY department_name');
while ($r = $res->fetch_assoc()) $departments[] = $r;

$staff = [];
$res = $conn->query('SELECT staff_id, CONCAT(first_name," ",last_name) AS full_name FROM staff ORDER BY first_name');
while ($r = $res->fetch_assoc()) $staff[] = $r;

$pageTitle = 'Stock';
$activeNav = 'stock';
require __DIR__ . '/includes/header.php';
?>

<style>
.page-header {
    display: flex; justify-content: space-between; align-items: flex-start;
    gap: 16px; flex-wrap: wrap; margin-bottom: 22px;
}
.filter-bar {
    display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 18px;
}
.filter-bar input[type="search"],
.filter-bar select {
    padding: 10px 12px; border: 1.5px solid #d1d5db;
    border-radius: 8px; font-size: 0.95rem; background: #fff;
}
.filter-bar input[type="search"] { flex: 1; min-width: 240px; }
.filter-bar input:focus, .filter-bar select:focus {
    outline: none; border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59,130,246,0.15);
}

.data-table {
    width: 100%; border-collapse: collapse; background: #fff;
    border-radius: 12px; overflow: hidden;
    box-shadow: 0 1px 3px rgba(0,0,0,0.05);
}
.data-table th {
    background: #f9fafb; text-align: left;
    padding: 12px 14px; font-size: 0.8rem; font-weight: 700;
    text-transform: uppercase; letter-spacing: 0.5px;
    color: #6b7280; border-bottom: 1px solid #e5e7eb;
}
.data-table td {
    padding: 12px 14px; border-bottom: 1px solid #f3f4f6;
    font-size: 0.92rem; color: #111827; vertical-align: middle;
}
.data-table tr:last-child td { border-bottom: none; }
.data-table tbody tr:hover { background: #f9fafb; }
.data-table tr.low-stock { background: #fff7ed; }
.data-table tr.low-stock:hover { background: #ffedd5; }

.qty-cell { font-weight: 700; font-size: 1.05rem; }
.qty-cell.low { color: #b91c1c; }
.qty-cell.ok  { color: #166534; }

.badge {
    display: inline-block; padding: 3px 10px;
    border-radius: 999px; font-size: 0.75rem; font-weight: 600;
}
.badge.warn { background: #fef3c7; color: #92400e; }
.badge.ok   { background: #dcfce7; color: #166534; }

.row-actions { display: flex; gap: 6px; justify-content: flex-end; }
.icon-btn {
    background: transparent; border: 1px solid #e5e7eb;
    border-radius: 6px; padding: 5px 9px; cursor: pointer;
    font-size: 0.9rem; color: #374151; transition: all 0.12s;
}
.icon-btn:hover { background: #f3f4f6; border-color: #d1d5db; }
.icon-btn.primary:hover { background: #dbeafe; border-color: #93c5fd; color: #1e40af; }
.icon-btn.warn:hover    { background: #fed7aa; border-color: #fdba74; color: #9a3412; }

.empty-state { text-align: center; padding: 40px 20px; color: #6b7280; }

.modal-backdrop {
    position: fixed; inset: 0; background: rgba(15,23,42,0.55);
    display: none; align-items: center; justify-content: center;
    padding: 20px; z-index: 100;
}
.modal-backdrop.open { display: flex; }
.modal {
    background: #fff; border-radius: 14px; width: 100%;
    max-width: 560px; max-height: 92vh; overflow-y: auto;
    box-shadow: 0 25px 50px rgba(0,0,0,0.25);
}
.modal-header {
    padding: 20px 24px 12px; display: flex;
    justify-content: space-between; align-items: center;
    border-bottom: 1px solid #f3f4f6;
}
.modal-header h2 { font-size: 1.15rem; }
.modal-close {
    background: transparent; border: none; font-size: 1.4rem;
    cursor: pointer; color: #6b7280;
}
.modal-body { padding: 20px 24px 24px; }
.grid-2 {
    display: grid; grid-template-columns: 1fr 1fr; gap: 14px;
}
.grid-2 .full { grid-column: 1 / -1; }
.modal-footer {
    display: flex; gap: 10px; justify-content: flex-end;
    margin-top: 20px; padding-top: 16px; border-top: 1px solid #f3f4f6;
}

.stock-info {
    background: #f9fafb; padding: 12px 16px; border-radius: 10px;
    margin-bottom: 16px; font-size: 0.9rem;
}
.stock-info strong { color: #111827; }

@media (max-width: 640px) {
    .grid-2 { grid-template-columns: 1fr; }
    .data-table { font-size: 0.85rem; }
    .data-table th, .data-table td { padding: 10px 8px; }
}
</style>

<div class="page-header">
    <div>
        <h1 class="page-title">Consumable Stock</h1>
        <p class="page-subtitle">Items kept in the school store.</p>
    </div>
    <button class="btn btn-primary" onclick="openItemModal()">+ New Stock Item</button>
</div>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success"><?= htmlspecialchars($_GET['msg']) ?></div>
<?php endif; ?>

<div class="filter-bar">
    <input type="search" id="searchBox" placeholder="Search by code or name...">
    <select id="filterCategory">
        <option value="">All Categories</option>
        <?php foreach ($categories as $c): ?>
            <option value="<?= (int)$c['category_id'] ?>">
                <?= htmlspecialchars($c['category_name']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <select id="filterStock">
        <option value="">All Stock</option>
        <option value="low">Low Stock Only</option>
        <option value="ok">Healthy Stock</option>
    </select>
</div>

<?php if (!$items): ?>
    <div class="panel empty-state">
        <div style="font-size:2rem;">📦</div>
        <p>No stock items yet. Click <strong>+ New Stock Item</strong> to add one.</p>
    </div>
<?php else: ?>
<table class="data-table" id="stockTable">
    <thead>
        <tr>
            <th>Code</th>
            <th>Item</th>
            <th>Category</th>
            <th>Unit</th>
            <th style="text-align:right;">Qty</th>
            <th style="text-align:right;">Reorder</th>
            <th>Status</th>
            <th style="text-align:right;">Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($items as $it): ?>
            <?php $isLow = $it['is_low']; ?>
            <tr
                class="<?= $isLow ? 'low-stock' : '' ?>"
                data-code="<?= htmlspecialchars(strtolower($it['item_code'])) ?>"
                data-name="<?= htmlspecialchars(strtolower($it['item_name'])) ?>"
                data-category="<?= (int)$it['category_id'] ?>"
                data-stock="<?= $isLow ? 'low' : 'ok' ?>"
            >
                <td><strong><?= htmlspecialchars($it['item_code']) ?></strong></td>
                <td><?= htmlspecialchars($it['item_name']) ?></td>
                <td><?= htmlspecialchars($it['category_name'] ?? '—') ?></td>
                <td><?= htmlspecialchars($it['unit_of_measure']) ?></td>
                <td style="text-align:right;">
                    <span class="qty-cell <?= $isLow ? 'low' : 'ok' ?>">
                        <?= (int)$it['quantity_in_stock'] ?>
                    </span>
                </td>
                <td style="text-align:right;"><?= (int)$it['reorder_level'] ?></td>
                <td>
                    <?php if ($isLow): ?>
                        <span class="badge warn">⚠ Low</span>
                    <?php else: ?>
                        <span class="badge ok">✓ OK</span>
                    <?php endif; ?>
                </td>
                <td>
                    <div class="row-actions">
                        <button class="icon-btn primary" title="Receive stock"
                                onclick="openReceiptModal(<?= (int)$it['item_id'] ?>, '<?= htmlspecialchars($it['item_code'], ENT_QUOTES) ?>', '<?= htmlspecialchars($it['item_name'], ENT_QUOTES) ?>', '<?= htmlspecialchars($it['unit_of_measure'], ENT_QUOTES) ?>', <?= (int)$it['quantity_in_stock'] ?>)">📥</button>
                        <button class="icon-btn warn" title="Issue stock"
                                onclick="openIssueModal(<?= (int)$it['item_id'] ?>, '<?= htmlspecialchars($it['item_code'], ENT_QUOTES) ?>', '<?= htmlspecialchars($it['item_name'], ENT_QUOTES) ?>', '<?= htmlspecialchars($it['unit_of_measure'], ENT_QUOTES) ?>', <?= (int)$it['quantity_in_stock'] ?>)">📤</button>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>

<!-- =================== RECEIPT MODAL =================== -->
<div class="modal-backdrop" id="receiptModal">
    <div class="modal">
        <div class="modal-header">
            <h2>Receive Stock</h2>
            <button class="modal-close" onclick="closeModal('receiptModal')">×</button>
        </div>
        <div class="modal-body">
            <div class="stock-info" id="receiptInfo"></div>
            <form onsubmit="return submitReceipt(event)">
                <input type="hidden" name="item_id" id="receipt_item_id">
                <div class="grid-2">
                    <div class="form-group">
                        <label>Quantity Received *</label>
                        <input type="number" name="quantity" min="1" required autofocus>
                    </div>
                    <div class="form-group">
                        <label>Unit Cost (UGX)</label>
                        <input type="number" name="unit_cost" step="0.01" min="0">
                    </div>
                    <div class="form-group">
                        <label>Supplier</label>
                        <input type="text" name="supplier" placeholder="e.g. Kampala Stationers">
                    </div>
                    <div class="form-group">
                        <label>Delivery Note #</label>
                        <input type="text" name="delivery_note_no">
                    </div>
                    <div class="form-group full">
                        <label>Receipt Date *</label>
                        <input type="date" name="receipt_date" id="receipt_date" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('receiptModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="receiptSaveBtn">Receive</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- =================== ISSUE MODAL =================== -->
<div class="modal-backdrop" id="issueModal">
    <div class="modal">
        <div class="modal-header">
            <h2>Issue Stock</h2>
            <button class="modal-close" onclick="closeModal('issueModal')">×</button>
        </div>
        <div class="modal-body">
            <div class="stock-info" id="issueInfo"></div>
            <form onsubmit="return submitIssue(event)">
                <input type="hidden" name="item_id" id="issue_item_id">
                <div class="grid-2">
                    <div class="form-group">
                        <label>Quantity to Issue *</label>
                        <input type="number" name="quantity" min="1" id="issue_qty" required autofocus>
                    </div>
                    <div class="form-group">
                        <label>Department</label>
                        <select name="department_id">
                            <option value="">— None —</option>
                            <?php foreach ($departments as $d): ?>
                                <option value="<?= (int)$d['department_id'] ?>">
                                    <?= htmlspecialchars($d['department_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Issued To (Staff)</label>
                        <select name="issued_to">
                            <option value="">— None —</option>
                            <?php foreach ($staff as $s): ?>
                                <option value="<?= (int)$s['staff_id'] ?>">
                                    <?= htmlspecialchars($s['full_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Issue Date *</label>
                        <input type="date" name="issue_date" id="issue_date" required>
                    </div>
                    <div class="form-group full">
                        <label>Purpose</label>
                        <textarea name="purpose" rows="2"
                                  placeholder="e.g. End of term exams printing"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('issueModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="issueSaveBtn">Issue</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- =================== NEW ITEM MODAL =================== -->
<div class="modal-backdrop" id="itemModal">
    <div class="modal">
        <div class="modal-header">
            <h2>New Stock Item</h2>
            <button class="modal-close" onclick="closeModal('itemModal')">×</button>
        </div>
        <div class="modal-body">
            <form onsubmit="return submitItem(event)">
                <div class="grid-2">
                    <div class="form-group">
                        <label>Item Code *</label>
                        <input type="text" name="item_code" required autofocus>
                    </div>
                    <div class="form-group">
                        <label>Item Name *</label>
                        <input type="text" name="item_name" required>
                    </div>
                    <div class="form-group">
                        <label>Category *</label>
                        <select name="category_id" required>
                            <option value="">— Select —</option>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= (int)$c['category_id'] ?>">
                                    <?= htmlspecialchars($c['category_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Unit of Measure *</label>
                        <input type="text" name="unit_of_measure" placeholder="Ream / Box / Litre" required>
                    </div>
                    <div class="form-group">
                        <label>Opening Quantity</label>
                        <input type="number" name="quantity_in_stock" min="0" value="0">
                    </div>
                    <div class="form-group">
                        <label>Reorder Level</label>
                        <input type="number" name="reorder_level" min="0" value="0">
                    </div>
                    <div class="form-group full">
                        <label>Unit Cost (UGX)</label>
                        <input type="number" name="unit_cost" step="0.01" min="0">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('itemModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="itemSaveBtn">Create Item</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
const API = '../back_end/apis.php';
const today = new Date().toISOString().slice(0, 10);
document.getElementById('receipt_date').value = today;
document.getElementById('issue_date').value   = today;

/* ------- Modal helpers ------- */
function openModal(id)  { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }

document.querySelectorAll('.modal-backdrop').forEach(b => {
    b.addEventListener('click', e => { if (e.target === b) b.classList.remove('open'); });
});
document.addEventListener('keydown', e => {
    if (e.key === 'Escape') document.querySelectorAll('.modal-backdrop.open')
        .forEach(b => b.classList.remove('open'));
});

/* ------- Receipt ------- */
function openReceiptModal(id, code, name, uom, stock) {
    document.getElementById('receipt_item_id').value = id;
    document.getElementById('receiptInfo').innerHTML =
        `<strong>${code}</strong> — ${name}<br>Current stock: <strong>${stock} ${uom}</strong>`;
    openModal('receiptModal');
}

async function submitReceipt(e) {
    e.preventDefault();
    const btn = document.getElementById('receiptSaveBtn');
    btn.disabled = true; btn.textContent = 'Receiving...';
    const data = Object.fromEntries(new FormData(e.target));
    try {
        const res  = await fetch(`${API}?action=stock_receipt_create`, {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify(data)
        });
        const json = await res.json();
        if (json.success) {
            window.location.href = 'stock.php?msg=' + encodeURIComponent(json.message);
            return false;
        }
        alert('Error: ' + (json.error || 'Unknown'));
    } catch (err) { alert('Network error: ' + err.message); }
    btn.disabled = false; btn.textContent = 'Receive';
    return false;
}

/* ------- Issue ------- */
function openIssueModal(id, code, name, uom, stock) {
    document.getElementById('issue_item_id').value = id;
    document.getElementById('issueInfo').innerHTML =
        `<strong>${code}</strong> — ${name}<br>Available: <strong>${stock} ${uom}</strong>`;
    const qtyInput = document.getElementById('issue_qty');
    qtyInput.max = stock;
    openModal('issueModal');
}

async function submitIssue(e) {
    e.preventDefault();
    const btn = document.getElementById('issueSaveBtn');
    btn.disabled = true; btn.textContent = 'Issuing...';
    const data = Object.fromEntries(new FormData(e.target));
    try {
        const res  = await fetch(`${API}?action=stock_issue_create`, {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify(data)
        });
        const json = await res.json();
        if (json.success) {
            window.location.href = 'stock.php?msg=' + encodeURIComponent(json.message);
            return false;
        }
        alert('Error: ' + (json.error || 'Unknown'));
    } catch (err) { alert('Network error: ' + err.message); }
    btn.disabled = false; btn.textContent = 'Issue';
    return false;
}

/* ------- New Item ------- */
function openItemModal() { openModal('itemModal'); }

async function submitItem(e) {
    e.preventDefault();
    const btn = document.getElementById('itemSaveBtn');
    btn.disabled = true; btn.textContent = 'Creating...';
    const data = Object.fromEntries(new FormData(e.target));
    try {
        const res  = await fetch(`${API}?action=stock_item_create`, {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify(data)
        });
        const json = await res.json();
        if (json.success) {
            window.location.href = 'stock.php?msg=' + encodeURIComponent(json.message);
            return false;
        }
        alert('Error: ' + (json.error || 'Unknown'));
    } catch (err) { alert('Network error: ' + err.message); }
    btn.disabled = false; btn.textContent = 'Create Item';
    return false;
}

/* ------- Filters ------- */
const searchBox      = document.getElementById('searchBox');
const filterCategory = document.getElementById('filterCategory');
const filterStock    = document.getElementById('filterStock');

function applyFilters() {
    const q      = (searchBox?.value || '').toLowerCase().trim();
    const cat    = filterCategory?.value || '';
    const stockF = filterStock?.value || '';

    document.querySelectorAll('#stockTable tbody tr').forEach(tr => {
        const code  = tr.dataset.code || '';
        const name  = tr.dataset.name || '';
        const rowC  = tr.dataset.category || '';
        const rowS  = tr.dataset.stock || '';

        const matchesQ  = !q || code.includes(q) || name.includes(q);
        const matchesC  = !cat || rowC === cat;
        const matchesS  = !stockF || rowS === stockF;

        tr.style.display = (matchesQ && matchesC && matchesS) ? '' : 'none';
    });
}

searchBox?.addEventListener('input', applyFilters);
filterCategory?.addEventListener('change', applyFilters);
filterStock?.addEventListener('change', applyFilters);
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>