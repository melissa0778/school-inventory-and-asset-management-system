<?php
/**
 * front_end/assets.php
 * -----------------------------------------------------------
 * Asset register page.
 *  - Lists all assets
 *  - Search by tag / name / serial
 *  - Filter by category and condition
 *  - Add / Edit / Dispose via modal forms
 * -----------------------------------------------------------
 */

require_once __DIR__ . '/../back_end/functions.php';
startSession();

$user = currentUser();
if ($user === null) {
    header('Location: login.php');
    exit;
}

// ---------- Load data for the table + filters ----------
$conn = db();

$assets = [];
$res = $conn->query('
    SELECT
        a.asset_id, a.asset_tag, a.asset_name, a.serial_number, a.model,
        a.purchase_date, a.purchase_cost, a.supplier, a.condition_status,
        a.category_id, a.location_id, a.custodian_id,
        c.category_name,
        l.location_name,
        CONCAT(s.first_name, " ", s.last_name) AS custodian_name
    FROM assets a
    LEFT JOIN asset_categories c ON a.category_id  = c.category_id
    LEFT JOIN locations        l ON a.location_id  = l.location_id
    LEFT JOIN staff            s ON a.custodian_id = s.staff_id
    ORDER BY a.asset_id DESC
');
while ($r = $res->fetch_assoc()) $assets[] = $r;

// Lookup tables for the modal
$categories = [];
$res = $conn->query('SELECT category_id, category_name FROM asset_categories ORDER BY category_name');
while ($r = $res->fetch_assoc()) $categories[] = $r;

$locations = [];
$res = $conn->query('SELECT location_id, location_name FROM locations ORDER BY location_name');
while ($r = $res->fetch_assoc()) $locations[] = $r;

$staff = [];
$res = $conn->query('
    SELECT staff_id, CONCAT(first_name, " ", last_name) AS full_name
    FROM staff ORDER BY first_name, last_name
');
while ($r = $res->fetch_assoc()) $staff[] = $r;

$pageTitle = 'Assets';
$activeNav = 'assets';
require __DIR__ . '/includes/header.php';
?>

<style>
/* --- Page-specific styles --- */
.page-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 16px;
    flex-wrap: wrap;
    margin-bottom: 22px;
}

.filter-bar {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    margin-bottom: 18px;
}

.filter-bar input[type="search"],
.filter-bar select {
    padding: 10px 12px;
    border: 1.5px solid #d1d5db;
    border-radius: 8px;
    font-size: 0.95rem;
    background: #fff;
    min-width: 180px;
}

.filter-bar input[type="search"] {
    flex: 1;
    min-width: 240px;
}

.filter-bar input:focus,
.filter-bar select:focus {
    outline: none;
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59,130,246,0.15);
}

.data-table {
    width: 100%;
    border-collapse: collapse;
    background: #fff;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 1px 3px rgba(0,0,0,0.05);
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
    vertical-align: middle;
}

.data-table tr:last-child td { border-bottom: none; }
.data-table tbody tr:hover { background: #f9fafb; }

.badge {
    display: inline-block;
    padding: 3px 10px;
    border-radius: 999px;
    font-size: 0.75rem;
    font-weight: 600;
}

.badge.good      { background: #dcfce7; color: #166534; }
.badge.new       { background: #dbeafe; color: #1e40af; }
.badge.fair      { background: #fef3c7; color: #92400e; }
.badge.needs     { background: #fed7aa; color: #9a3412; }
.badge.obsolete  { background: #e5e7eb; color: #374151; }
.badge.lost      { background: #fee2e2; color: #991b1b; }
.badge.disposed  { background: #f3f4f6; color: #6b7280; text-decoration: line-through; }

.row-actions {
    display: flex;
    gap: 6px;
    justify-content: flex-end;
}

.icon-btn {
    background: transparent;
    border: 1px solid #e5e7eb;
    border-radius: 6px;
    padding: 5px 9px;
    cursor: pointer;
    font-size: 0.9rem;
    color: #374151;
    transition: all 0.12s;
}

.icon-btn:hover { background: #f3f4f6; border-color: #d1d5db; }
.icon-btn.danger:hover { background: #fee2e2; border-color: #fecaca; color: #991b1b; }

.empty-state {
    text-align: center;
    padding: 40px 20px;
    color: #6b7280;
}

/* --- Modal --- */
.modal-backdrop {
    position: fixed; inset: 0;
    background: rgba(15, 23, 42, 0.55);
    display: none;
    align-items: center;
    justify-content: center;
    padding: 20px;
    z-index: 100;
}

.modal-backdrop.open { display: flex; }

.modal {
    background: #fff;
    border-radius: 14px;
    width: 100%;
    max-width: 620px;
    max-height: 92vh;
    overflow-y: auto;
    box-shadow: 0 25px 50px rgba(0,0,0,0.25);
}

.modal-header {
    padding: 20px 24px 12px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 1px solid #f3f4f6;
}

.modal-header h2 { font-size: 1.15rem; }

.modal-close {
    background: transparent; border: none;
    font-size: 1.4rem; cursor: pointer; color: #6b7280;
}

.modal-body { padding: 20px 24px 24px; }

.grid-2 {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 14px;
}

.grid-2 .full { grid-column: 1 / -1; }

.modal-footer {
    display: flex; gap: 10px; justify-content: flex-end;
    margin-top: 20px;
    padding-top: 16px;
    border-top: 1px solid #f3f4f6;
}

textarea {
    width: 100%;
    padding: 10px 12px;
    border: 1.5px solid #d1d5db;
    border-radius: 8px;
    font-size: 0.95rem;
    font-family: inherit;
    resize: vertical;
}

@media (max-width: 640px) {
    .grid-2 { grid-template-columns: 1fr; }
    .data-table { font-size: 0.85rem; }
    .data-table th, .data-table td { padding: 10px 8px; }
}
</style>

<div class="page-header">
    <div>
        <h1 class="page-title">Asset Register</h1>
        <p class="page-subtitle">All fixed assets owned by the school.</p>
    </div>
    <button class="btn btn-primary" onclick="openAssetModal()">+ Add Asset</button>
</div>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success"><?= htmlspecialchars($_GET['msg']) ?></div>
<?php endif; ?>

<div class="filter-bar">
    <input type="search" id="searchBox" placeholder="Search by tag, name or serial...">
    <select id="filterCategory">
        <option value="">All Categories</option>
        <?php foreach ($categories as $c): ?>
            <option value="<?= (int)$c['category_id'] ?>">
                <?= htmlspecialchars($c['category_name']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <select id="filterStatus">
        <option value="">All Conditions</option>
        <option>New</option>
        <option>Good</option>
        <option>Fair</option>
        <option>Needs Repair</option>
        <option>Obsolete</option>
        <option>Lost</option>
        <option>Disposed</option>
    </select>
</div>

<?php if (!$assets): ?>
    <div class="panel empty-state">
        <div style="font-size:2rem;">📦</div>
        <p>No assets yet. Click <strong>+ Add Asset</strong> to register the first one.</p>
    </div>
<?php else: ?>
<table class="data-table" id="assetsTable">
    <thead>
        <tr>
            <th>Tag</th>
            <th>Name</th>
            <th>Category</th>
            <th>Location</th>
            <th>Custodian</th>
            <th>Condition</th>
            <th style="text-align:right;">Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($assets as $a): ?>
            <?php
                $condClass = 'good';
                $c = $a['condition_status'];
                if ($c === 'New') $condClass = 'new';
                elseif ($c === 'Fair') $condClass = 'fair';
                elseif ($c === 'Needs Repair') $condClass = 'needs';
                elseif ($c === 'Obsolete') $condClass = 'obsolete';
                elseif ($c === 'Lost') $condClass = 'lost';
                elseif ($c === 'Disposed') $condClass = 'disposed';
            ?>
            <tr
                data-tag="<?= htmlspecialchars(strtolower($a['asset_tag'])) ?>"
                data-name="<?= htmlspecialchars(strtolower($a['asset_name'])) ?>"
                data-serial="<?= htmlspecialchars(strtolower((string)$a['serial_number'])) ?>"
                data-category="<?= (int)$a['category_id'] ?>"
                data-status="<?= htmlspecialchars($a['condition_status']) ?>"
            >
                <td><strong><?= htmlspecialchars($a['asset_tag']) ?></strong></td>
                <td>
                    <?= htmlspecialchars($a['asset_name']) ?>
                    <?php if ($a['model']): ?>
                        <div style="font-size:0.8rem;color:#6b7280;"><?= htmlspecialchars($a['model']) ?></div>
                    <?php endif; ?>
                </td>
                <td><?= htmlspecialchars($a['category_name'] ?? '—') ?></td>
                <td><?= htmlspecialchars($a['location_name'] ?? '—') ?></td>
                <td><?= htmlspecialchars($a['custodian_name'] ?? '—') ?></td>
                <td><span class="badge <?= $condClass ?>"><?= htmlspecialchars($c) ?></span></td>
                <td>
                    <div class="row-actions">
                        <button class="icon-btn" title="Edit"
                                onclick='openAssetModal(<?= json_encode($a, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>✏</button>
                        <button class="icon-btn danger" title="Mark as Disposed"
                                onclick="confirmDelete(<?= (int)$a['asset_id'] ?>, '<?= htmlspecialchars($a['asset_tag'], ENT_QUOTES) ?>')">🗑</button>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>

<!-- =================== MODAL =================== -->
<div class="modal-backdrop" id="assetModal">
    <div class="modal">
        <div class="modal-header">
            <h2 id="modalTitle">Add Asset</h2>
            <button class="modal-close" onclick="closeAssetModal()">×</button>
        </div>
        <div class="modal-body">
            <form id="assetForm" onsubmit="return submitAsset(event)">
                <input type="hidden" name="asset_id" id="asset_id">

                <div class="grid-2">
                    <div class="form-group">
                        <label>Asset Tag *</label>
                        <input type="text" name="asset_tag" id="asset_tag" required>
                    </div>

                    <div class="form-group">
                        <label>Asset Name *</label>
                        <input type="text" name="asset_name" id="asset_name" required>
                    </div>

                    <div class="form-group">
                        <label>Category *</label>
                        <select name="category_id" id="category_id" required>
                            <option value="">— Select —</option>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= (int)$c['category_id'] ?>">
                                    <?= htmlspecialchars($c['category_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Location</label>
                        <select name="location_id" id="location_id">
                            <option value="">— None —</option>
                            <?php foreach ($locations as $l): ?>
                                <option value="<?= (int)$l['location_id'] ?>">
                                    <?= htmlspecialchars($l['location_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Custodian</label>
                        <select name="custodian_id" id="custodian_id">
                            <option value="">— None —</option>
                            <?php foreach ($staff as $s): ?>
                                <option value="<?= (int)$s['staff_id'] ?>">
                                    <?= htmlspecialchars($s['full_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Condition</label>
                        <select name="condition_status" id="condition_status">
                            <?php foreach (['New','Good','Fair','Needs Repair','Obsolete','Lost','Disposed'] as $cs): ?>
                                <option value="<?= $cs ?>" <?= $cs === 'Good' ? 'selected' : '' ?>>
                                    <?= $cs ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Serial Number</label>
                        <input type="text" name="serial_number" id="serial_number">
                    </div>

                    <div class="form-group">
                        <label>Model</label>
                        <input type="text" name="model" id="model">
                    </div>

                    <div class="form-group">
                        <label>Purchase Date</label>
                        <input type="date" name="purchase_date" id="purchase_date">
                    </div>

                    <div class="form-group">
                        <label>Purchase Cost (UGX)</label>
                        <input type="number" step="0.01" min="0" name="purchase_cost" id="purchase_cost">
                    </div>

                    <div class="form-group full">
                        <label>Supplier</label>
                        <input type="text" name="supplier" id="supplier">
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeAssetModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="saveBtn">Save Asset</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
const API = '../back_end/apis.php';

/* ---------------- Modal ---------------- */
function openAssetModal(asset) {
    const modal = document.getElementById('assetModal');
    const form  = document.getElementById('assetForm');
    form.reset();

    if (asset) {
        document.getElementById('modalTitle').textContent = 'Edit Asset';
        document.getElementById('asset_id').value         = asset.asset_id || '';
        document.getElementById('asset_tag').value        = asset.asset_tag || '';
        document.getElementById('asset_name').value       = asset.asset_name || '';
        document.getElementById('category_id').value      = asset.category_id || '';
        document.getElementById('location_id').value      = asset.location_id || '';
        document.getElementById('custodian_id').value     = asset.custodian_id || '';
        document.getElementById('condition_status').value = asset.condition_status || 'Good';
        document.getElementById('serial_number').value    = asset.serial_number || '';
        document.getElementById('model').value            = asset.model || '';
        document.getElementById('purchase_date').value    = asset.purchase_date || '';
        document.getElementById('purchase_cost').value    = asset.purchase_cost || '';
        document.getElementById('supplier').value         = asset.supplier || '';
    } else {
        document.getElementById('modalTitle').textContent = 'Add Asset';
        document.getElementById('asset_id').value = '';
    }

    modal.classList.add('open');
}

function closeAssetModal() {
    document.getElementById('assetModal').classList.remove('open');
}

/* ---------------- Submit create/update ---------------- */
async function submitAsset(e) {
    e.preventDefault();

    const form = e.target;
    const id   = form.asset_id.value;
    const data = Object.fromEntries(new FormData(form));

    const action = id ? 'asset_update' : 'asset_create';

    const btn = document.getElementById('saveBtn');
    btn.disabled = true;
    btn.textContent = 'Saving...';

    try {
        const res = await fetch(`${API}?action=${action}`, {
            method:  'POST',
            headers: {'Content-Type': 'application/json'},
            body:    JSON.stringify(data)
        });
        const json = await res.json();

        if (json.success) {
            window.location.href = 'assets.php?msg=' + encodeURIComponent(json.message || 'Saved');
            return false;
        } else {
            alert('Error: ' + (json.error || 'Unknown error'));
        }
    } catch (err) {
        alert('Network error: ' + err.message);
    }

    btn.disabled = false;
    btn.textContent = 'Save Asset';
    return false;
}

/* ---------------- Delete (soft) ---------------- */
async function confirmDelete(id, tag) {
    if (!confirm(`Mark asset "${tag}" as Disposed? This action is logged.`)) return;

    try {
        const res = await fetch(`${API}?action=asset_delete`, {
            method:  'POST',
            headers: {'Content-Type': 'application/json'},
            body:    JSON.stringify({asset_id: id})
        });
        const json = await res.json();

        if (json.success) {
            window.location.href = 'assets.php?msg=' + encodeURIComponent(json.message);
        } else {
            alert('Error: ' + (json.error || 'Unknown error'));
        }
    } catch (err) {
        alert('Network error: ' + err.message);
    }
}

/* ---------------- Filters ---------------- */
const searchBox      = document.getElementById('searchBox');
const filterCategory = document.getElementById('filterCategory');
const filterStatus   = document.getElementById('filterStatus');

function applyFilters() {
    const q       = (searchBox?.value || '').toLowerCase().trim();
    const cat     = filterCategory?.value || '';
    const status  = filterStatus?.value || '';

    document.querySelectorAll('#assetsTable tbody tr').forEach(tr => {
        const tag     = tr.dataset.tag    || '';
        const name    = tr.dataset.name   || '';
        const serial  = tr.dataset.serial || '';
        const rowCat  = tr.dataset.category || '';
        const rowStat = tr.dataset.status  || '';

        const matchesQ      = !q      || tag.includes(q) || name.includes(q) || serial.includes(q);
        const matchesCat    = !cat    || rowCat === cat;
        const matchesStatus = !status || rowStat === status;

        tr.style.display = (matchesQ && matchesCat && matchesStatus) ? '' : 'none';
    });
}

searchBox?.addEventListener('input', applyFilters);
filterCategory?.addEventListener('change', applyFilters);
filterStatus?.addEventListener('change', applyFilters);

/* Close modal on backdrop click */
document.getElementById('assetModal')?.addEventListener('click', e => {
    if (e.target.id === 'assetModal') closeAssetModal();
});

/* Close modal on Escape */
document.addEventListener('keydown', e => {
    if (e.key === 'Escape') closeAssetModal();
});
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>