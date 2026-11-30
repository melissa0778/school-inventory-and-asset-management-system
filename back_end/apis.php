<?php
/**
 * apis.php
 * -----------------------------------------------------------
 * REST API router for the School Inventory & Asset Management
 * System. Both the admin website and the mobile app talk to
 * this single file using  ?action=<name>  in the URL.
 *
 * Examples:
 *   GET  apis.php?action=dashboard
 *   GET  apis.php?action=assets
 *   GET  apis.php?action=asset&id=5
 *   POST apis.php?action=asset_create
 *   POST apis.php?action=login
 * -----------------------------------------------------------
 */

require_once __DIR__ . '/functions.php';

// ---------- CORS + preflight ----------
sendCorsHeaders();
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// ---------- Read the requested action ----------
$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if (!in_array($action, ['ping', 'login'], true)) {
    requireLogin();
}

// ---------- Route table ----------
switch ($action) {

    // --------------------------------------------------------
    // SYSTEM
    // --------------------------------------------------------
    case 'ping':
        ok(['time' => date('c'), 'method' => $method], 'pong');
        break;

    case 'dashboard':
        handleDashboard();
        break;

    // --------------------------------------------------------
    // USER MANAGEMENT (Administrator only)
    // --------------------------------------------------------
    case 'users':
        handleUserList();
        break;

    case 'user_create':
        handleUserCreate();
        break;

    case 'user_update':
        handleUserUpdate();
        break;

    case 'profile_update':
        handleProfileUpdate();
        break;

    // --------------------------------------------------------
    // ASSETS
    // --------------------------------------------------------
    case 'assets':
        handleAssetList();
        break;

    case 'asset':
        handleAssetGet();
        break;

    case 'asset_create':
        handleAssetCreate();
        break;

    // --------------------------------------------------------
    // STOCK
    // --------------------------------------------------------
    case 'stock':
        handleStockList();
        break;

    // --------------------------------------------------------
    // STOCK - CRUD & TRANSACTIONS
    // --------------------------------------------------------
    case 'stock_item_create':
        handleStockItemCreate();
        break;

    case 'stock_receipt_create':
        handleStockReceiptCreate();
        break;

    case 'stock_issue_create':
        handleStockIssueCreate();
        break;

    case 'stock_history':
        handleStockHistory();
        break;

    case 'departments':
        handleDepartments();
        break;

    // --------------------------------------------------------
    // ASSET CRUD (create / update / delete)
    // --------------------------------------------------------
    case 'asset_update':
        handleAssetUpdate();
        break;

    case 'asset_delete':
        handleAssetDelete();
        break;

    // --------------------------------------------------------
    // LOOKUP TABLES (for dropdowns)
    // --------------------------------------------------------
    case 'categories':
        handleCategories();
        break;

    // --------------------------------------------------------
    // REPORTS
    // --------------------------------------------------------
    case 'report_assets_by_category':
        handleReportAssetsByCategory();
        break;

    case 'report_assets_by_location':
        handleReportAssetsByLocation();
        break;

    case 'report_stock_levels':
        handleReportStockLevels();
        break;

    case 'report_maintenance':
        handleReportMaintenance();
        break;

    case 'locations':
        handleLocations();
        break;

    case 'staff':
        handleStaffList();
        break;

    // --------------------------------------------------------
    // AUTH (placeholder — we'll build this fully in Step 11)
    // --------------------------------------------------------
    case 'login':
        handleLogin();
        break;

    case 'logout':
        handleLogout();
        break;

    // --------------------------------------------------------
    // FALLBACK
    // --------------------------------------------------------
    case '':
        fail('No action specified. Use ?action=<name>', 400);
        break;

    default:
        fail("Unknown action: {$action}", 404);
}

/* ============================================================
 *  HANDLERS
 * ============================================================ */

function allowedUserRoles(): array
{
    return ['Administrator', 'Bursar', 'Storekeeper', 'Head Teacher', 'Auditor'];
}

/**
 * GET ?action=users
 * List accounts without exposing credential hashes.
 */
function handleUserList(): void
{
    requireRole('Administrator');
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
        fail('This action requires GET.', 405);
    }

    $result = db()->query(
        'SELECT user_id, username, email, phone, full_name, role, is_active, last_login, created_at
         FROM users ORDER BY full_name, username'
    );
    $users = [];
    while ($row = $result->fetch_assoc()) {
        $row['is_active'] = (bool) $row['is_active'];
        $users[] = $row;
    }

    ok($users);
}

/**
 * POST ?action=user_create
 * Body: username, full_name, email, phone, role, password
 */
function handleUserCreate(): void
{
    requireRole('Administrator');
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        fail('This action requires POST.', 405);
    }

    $username = strtolower(trim((string) input('username', '')));
    $fullName = trim((string) input('full_name', ''));
    $email = strtolower(trim((string) input('email', '')));
    $phone = trim((string) input('phone', ''));
    $role = (string) input('role', '');
    $password = (string) input('password', '');

    if (!validUsername($username)) {
        fail('Username must be 3–50 characters using letters, numbers, dot, underscore or dash.', 422);
    }
    if (!validFullName($fullName)) {
        fail('Enter a valid full name (up to 100 characters).', 422);
    }
    if ($email !== '' && !validEmailAddress($email)) {
        fail('Enter a valid email address.', 422);
    }
    if ($phone !== '' && !validPhoneNumber($phone)) {
        fail('Enter a valid phone number with 7–15 digits.', 422);
    }
    if (!in_array($role, allowedUserRoles(), true)) {
        fail('Invalid role.', 422);
    }
    if (!validNewPassword($password)) {
        fail('Password must be 6–12 characters and contain both letters and numbers.', 422);
    }

    $conn = db();
    $check = $conn->prepare(
        'SELECT user_id FROM users WHERE username = ? OR (email = ? AND ? <> "") LIMIT 1'
    );
    $check->bind_param('sss', $username, $email, $email);
    $check->execute();
    $duplicate = $check->get_result()->fetch_assoc();
    $check->close();
    if ($duplicate) {
        fail('That username or email address is already in use.', 409);
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $emailValue = $email !== '' ? $email : null;
    $phoneValue = $phone !== '' ? $phone : null;
    $stmt = $conn->prepare(
        'INSERT INTO users (username, email, phone, password_hash, full_name, role, is_active)
         VALUES (?, ?, ?, ?, ?, ?, 1)'
    );
    $stmt->bind_param('ssssss', $username, $emailValue, $phoneValue, $hash, $fullName, $role);
    try {
        $stmt->execute();
    } catch (mysqli_sql_exception $e) {
        $stmt->close();
        error_log('User creation failed: ' . $e->getMessage());
        fail('Could not create the user. Check username and email uniqueness.', 409);
    }
    $newId = $stmt->insert_id;
    $stmt->close();

    logAction('INSERT', 'users', $newId, "Created user '{$username}' with role {$role}");
    ok(['user_id' => $newId], 'User created successfully.');
}

/**
 * POST ?action=user_update
 * Body: user_id, username, full_name, email, phone, role, is_active, password (optional)
 */
function handleUserUpdate(): void
{
    $admin = requireRole('Administrator');
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        fail('This action requires POST.', 405);
    }

    $userId = (int) input('user_id', 0);
    $username = strtolower(trim((string) input('username', '')));
    $fullName = trim((string) input('full_name', ''));
    $email = strtolower(trim((string) input('email', '')));
    $phone = trim((string) input('phone', ''));
    $role = (string) input('role', '');
    $isActive = filter_var(input('is_active', null), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
    $password = (string) input('password', '');

    if ($userId <= 0 || $isActive === null) {
        fail('Missing or invalid user ID or account status.', 422);
    }
    if (!validUsername($username)) {
        fail('Username must be 3–50 characters using letters, numbers, dot, underscore or dash.', 422);
    }
    if (!validFullName($fullName)) {
        fail('Enter a valid full name (up to 100 characters).', 422);
    }
    if ($email !== '' && !validEmailAddress($email)) {
        fail('Enter a valid email address.', 422);
    }
    if ($phone !== '' && !validPhoneNumber($phone)) {
        fail('Enter a valid phone number with 7–15 digits.', 422);
    }
    if (!in_array($role, allowedUserRoles(), true)) {
        fail('Invalid role.', 422);
    }
    if ($password !== '' && !validNewPassword($password)) {
        fail('A new password must be 6–12 characters and contain both letters and numbers.', 422);
    }
    if ((int) $admin['user_id'] === $userId && !$isActive) {
        fail('You cannot deactivate your own account.', 422);
    }

    $conn = db();
    $check = $conn->prepare(
        'SELECT user_id FROM users
         WHERE user_id <> ? AND (username = ? OR (email = ? AND ? <> "")) LIMIT 1'
    );
    $check->bind_param('isss', $userId, $username, $email, $email);
    $check->execute();
    $duplicate = $check->get_result()->fetch_assoc();
    $check->close();
    if ($duplicate) {
        fail('That username or email address is already in use.', 409);
    }

    $currentStmt = $conn->prepare('SELECT role, is_active FROM users WHERE user_id = ?');
    $currentStmt->bind_param('i', $userId);
    $currentStmt->execute();
    $current = $currentStmt->get_result()->fetch_assoc();
    $currentStmt->close();
    if (!$current) {
        fail('User not found.', 404);
    }
    if ((int) $admin['user_id'] === $userId && $role !== 'Administrator') {
        fail('You cannot change your own Administrator role.', 422);
    }

    if ($current['role'] === 'Administrator' && (int) $current['is_active'] === 1
        && ($role !== 'Administrator' || !$isActive)) {
        $adminCount = (int) $conn->query(
            "SELECT COUNT(*) FROM users WHERE role = 'Administrator' AND is_active = 1"
        )->fetch_row()[0];
        if ($adminCount <= 1) {
            fail('The last active Administrator cannot be demoted or deactivated.', 422);
        }
    }

    $emailValue = $email !== '' ? $email : null;
    $phoneValue = $phone !== '' ? $phone : null;
    if ($password !== '') {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare(
            'UPDATE users SET username = ?, email = ?, phone = ?, full_name = ?, role = ?,
             is_active = ?, password_hash = ?, updated_at = NOW() WHERE user_id = ?'
        );
        $activeValue = (int) $isActive;
        $stmt->bind_param(
            'sssssisi',
            $username, $emailValue, $phoneValue, $fullName, $role, $activeValue, $hash, $userId
        );
    } else {
        $stmt = $conn->prepare(
            'UPDATE users SET username = ?, email = ?, phone = ?, full_name = ?, role = ?,
             is_active = ?, updated_at = NOW() WHERE user_id = ?'
        );
        $activeValue = (int) $isActive;
        $stmt->bind_param(
            'sssssii',
            $username, $emailValue, $phoneValue, $fullName, $role, $activeValue, $userId
        );
    }

    try {
        $stmt->execute();
    } catch (mysqli_sql_exception $e) {
        $stmt->close();
        error_log('User update failed: ' . $e->getMessage());
        fail('Could not update the user. Check username and email uniqueness.', 409);
    }
    $stmt->close();

    if ((int) $admin['user_id'] === $userId) {
        $_SESSION['user']['username'] = $username;
        $_SESSION['user']['full_name'] = $fullName;
        $_SESSION['user']['role'] = $role;
    }
    logAction('UPDATE', 'users', $userId, "Updated user '{$username}'");
    ok(null, 'User updated successfully.');
}

/**
 * POST ?action=profile_update
 * Updates the authenticated user's own contact details and optional password.
 * The username and role are intentionally not accepted here.
 */
function handleProfileUpdate(): void
{
    $user = requireLogin();
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        fail('This action requires POST.', 405);
    }

    $userId = (int) $user['user_id'];
    $fullName = trim((string) input('full_name', ''));
    $email = strtolower(trim((string) input('email', '')));
    $phone = trim((string) input('phone', ''));
    $password = (string) input('password', '');

    if (!validFullName($fullName)) {
        fail('Enter a valid full name (up to 100 characters).', 422);
    }
    if ($email !== '' && !validEmailAddress($email)) {
        fail('Enter a valid email address.', 422);
    }
    if ($phone !== '' && !validPhoneNumber($phone)) {
        fail('Enter a valid phone number with 7–15 digits.', 422);
    }
    if ($password !== '' && !validNewPassword($password)) {
        fail('A new password must be 6–12 characters and contain both letters and numbers.', 422);
    }

    $conn = db();
    if ($email !== '') {
        $check = $conn->prepare('SELECT user_id FROM users WHERE email = ? AND user_id <> ? LIMIT 1');
        $check->bind_param('si', $email, $userId);
        $check->execute();
        $duplicate = $check->get_result()->fetch_assoc();
        $check->close();
        if ($duplicate) {
            fail('That email address is already in use.', 409);
        }
    }

    $emailValue = $email !== '' ? $email : null;
    $phoneValue = $phone !== '' ? $phone : null;
    if ($password !== '') {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare(
            'UPDATE users SET full_name = ?, email = ?, phone = ?, password_hash = ?, updated_at = NOW()
             WHERE user_id = ?'
        );
        $stmt->bind_param('ssssi', $fullName, $emailValue, $phoneValue, $hash, $userId);
    } else {
        $stmt = $conn->prepare(
            'UPDATE users SET full_name = ?, email = ?, phone = ?, updated_at = NOW() WHERE user_id = ?'
        );
        $stmt->bind_param('sssi', $fullName, $emailValue, $phoneValue, $userId);
    }
    $stmt->execute();
    $stmt->close();

    $_SESSION['user']['full_name'] = $fullName;
    $_SESSION['user']['email'] = $emailValue;
    $_SESSION['user']['phone'] = $phoneValue;
    logAction('UPDATE', 'users', $userId, 'Updated own profile');
    ok([
        'user_id' => $userId,
        'username' => $user['username'],
        'full_name' => $fullName,
        'email' => $emailValue,
        'phone' => $phoneValue,
        'role' => $user['role'],
    ], 'Profile updated successfully.');
}

/**
 * GET ?action=dashboard
 * Returns summary numbers for the dashboard cards.
 */
function handleDashboard(): void
{
    $conn = db();

    $totalAssets      = (int) $conn->query('SELECT COUNT(*) FROM assets')->fetch_row()[0];
    $totalStock       = (int) $conn->query('SELECT COUNT(*) FROM stock_items')->fetch_row()[0];
    $lowStockCount    = (int) $conn->query(
        'SELECT COUNT(*) FROM stock_items WHERE quantity_in_stock <= reorder_level'
    )->fetch_row()[0];
    $activeMaintenance = (int) $conn->query(
        "SELECT COUNT(*) FROM maintenance_records WHERE status IN ('Reported','In Progress')"
    )->fetch_row()[0];

    ok([
        'totalAssets'       => $totalAssets,
        'totalStock'        => $totalStock,
        'lowStockCount'     => $lowStockCount,
        'activeMaintenance' => $activeMaintenance,
    ]);
}

/**
 * GET ?action=assets
 * List all assets with category, location, custodian.
 */
function handleAssetList(): void
{
    $conn = db();

    $sql = "
        SELECT
            a.asset_id,
            a.asset_tag,
            a.asset_name,
            a.serial_number,
            a.model,
            a.purchase_date,
            a.purchase_cost,
            a.condition_status,
            c.category_name,
            l.location_name,
            CONCAT(s.first_name, ' ', s.last_name) AS custodian_name
        FROM assets a
        LEFT JOIN asset_categories c ON a.category_id = c.category_id
        LEFT JOIN locations        l ON a.location_id = l.location_id
        LEFT JOIN staff            s ON a.custodian_id = s.staff_id
        ORDER BY a.created_at DESC
    ";

    $result = $conn->query($sql);
    $rows   = [];
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }

    ok($rows);
}

/**
 * GET ?action=asset&id=5
 * Return a single asset.
 */
function handleAssetGet(): void
{
    $id = (int) ($_GET['id'] ?? 0);
    if ($id <= 0) {
        fail('Missing or invalid asset id.', 400);
    }

    $conn = db();
    $stmt = $conn->prepare('
        SELECT
            a.*,
            c.category_name,
            l.location_name,
            CONCAT(s.first_name, " ", s.last_name) AS custodian_name
        FROM assets a
        LEFT JOIN asset_categories c ON a.category_id  = c.category_id
        LEFT JOIN locations        l ON a.location_id  = l.location_id
        LEFT JOIN staff            s ON a.custodian_id = s.staff_id
        WHERE a.asset_id = ?
    ');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $asset = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$asset) {
        fail('Asset not found.', 404);
    }

    ok($asset);
}

/**
 * POST ?action=asset_create
 * Body (JSON or form): asset_tag, asset_name, category_id,
 *                     location_id, condition_status
 */
function handleAssetCreate(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        fail('This action requires POST.', 405);
    }

    $tag        = clean((string) input('asset_tag', ''));
    $name       = clean((string) input('asset_name', ''));
    $categoryId = (int) input('category_id', 0);
    $locationId = (int) input('location_id', 0);
    $condition  = (string) input('condition_status', 'Good');

    // Validate
    if ($tag === '' || $name === '' || $categoryId <= 0) {
        fail('asset_tag, asset_name and category_id are required.', 422);
    }

    $allowed = ['New','Good','Fair','Needs Repair','Obsolete','Lost','Disposed'];
    if (!in_array($condition, $allowed, true)) {
        $condition = 'Good';
    }

    $conn = db();

    // Check for duplicate tag
    $chk = $conn->prepare('SELECT asset_id FROM assets WHERE asset_tag = ?');
    $chk->bind_param('s', $tag);
    $chk->execute();
    if ($chk->get_result()->fetch_assoc()) {
        $chk->close();
        fail("Asset tag '{$tag}' already exists.", 409);
    }
    $chk->close();

    // Insert
    $stmt = $conn->prepare('
        INSERT INTO assets
            (asset_tag, asset_name, category_id, location_id, condition_status)
        VALUES (?, ?, ?, ?, ?)
    ');
    $locOrNull = $locationId > 0 ? $locationId : null;
    $stmt->bind_param('ssiis', $tag, $name, $categoryId, $locOrNull, $condition);
    $stmt->execute();
    $newId = $stmt->insert_id;
    $stmt->close();

    logAction('INSERT', 'assets', $newId, "Created asset {$tag}");

    ok(['asset_id' => $newId], 'Asset created successfully.');
}

/**
 * GET ?action=stock
 * List consumable stock items.
 */
function handleStockList(): void
{
    $conn = db();

    $sql = "
        SELECT
            s.item_id,
            s.item_code,
            s.item_name,
            s.quantity_in_stock,
            s.reorder_level,
            s.unit_of_measure,
            s.unit_cost,
            c.category_name,
            (s.quantity_in_stock <= s.reorder_level) AS is_low_stock
        FROM stock_items s
        LEFT JOIN asset_categories c ON s.category_id = c.category_id
        ORDER BY s.item_name ASC
    ";

    $result = $conn->query($sql);
    $rows   = [];
    while ($row = $result->fetch_assoc()) {
        $row['is_low_stock'] = (bool) $row['is_low_stock'];
        $rows[] = $row;
    }

    ok($rows);
}

/**
 * POST ?action=login
 * Body: username, password
 * Placeholder — will be completed in Step 11.
 */
function handleLogin(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        fail('This action requires POST.', 405);
    }

    $username = clean((string) input('username', ''));
    $password = (string) input('password', '');

    if (!validUsername($username) || $password === '' || strlen($password) > 72) {
        fail('Username and password are required.', 422);
    }

    $conn = db();
    $stmt = $conn->prepare('
        SELECT user_id, username, password_hash, full_name, role, is_active
        FROM users
        WHERE username = ?
        LIMIT 1
    ');
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$user) {
        fail('Invalid username or password.', 401);
    }
    if ((int)$user['is_active'] !== 1) {
        fail('This account has been disabled.', 403);
    }

    if (!password_verify($password, $user['password_hash'])) {
        fail('Invalid username or password.', 401);
    }

    // Store in session
    startSession();
    session_regenerate_id(true);
    unset($user['password_hash']);
    $_SESSION['user'] = $user;

    // Update last_login
    $upd = $conn->prepare('UPDATE users SET last_login = NOW() WHERE user_id = ?');
    $upd->bind_param('i', $user['user_id']);
    $upd->execute();
    $upd->close();

    logAction('LOGIN', 'users', $user['user_id'], 'User logged in');

    ok($user, 'Login successful.');
}

/**
 * POST ?action=logout
 * Destroys the current PHP session.
 */
function handleLogout(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        fail('This action requires POST.', 405);
    }

    $userId = currentUser()['user_id'] ?? null;
    if ($userId !== null) {
        logAction('LOGOUT', 'users', $userId, 'User logged out via API');
    }

    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $cookie = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $cookie['path'], $cookie['domain'], $cookie['secure'], $cookie['httponly']);
    }
    session_destroy();

    ok(null, 'Logged out successfully.');
}

/**
 * POST ?action=asset_update
 * Body: asset_id, asset_tag, asset_name, category_id, location_id,
 *       custodian_id, condition_status, serial_number, model,
 *       purchase_date, purchase_cost, supplier
 */
function handleAssetUpdate(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        fail('This action requires POST.', 405);
    }

    $id         = (int) input('asset_id', 0);
    $tag        = clean((string) input('asset_tag', ''));
    $name       = clean((string) input('asset_name', ''));
    $categoryId = (int) input('category_id', 0);
    $locationId = (int) input('location_id', 0);
    $custodian  = (int) input('custodian_id', 0);
    $condition  = (string) input('condition_status', 'Good');
    $serial     = clean((string) input('serial_number', ''));
    $model      = clean((string) input('model', ''));
    $purchaseDt = (string) input('purchase_date', '');
    $cost       = input('purchase_cost', null);
    $supplier   = clean((string) input('supplier', ''));

    if ($id <= 0)          fail('Missing asset_id.', 422);
    if ($tag === '')       fail('asset_tag is required.', 422);
    if ($name === '')      fail('asset_name is required.', 422);
    if ($categoryId <= 0)  fail('category_id is required.', 422);

    $allowed = ['New','Good','Fair','Needs Repair','Obsolete','Lost','Disposed'];
    if (!in_array($condition, $allowed, true)) $condition = 'Good';

    $conn = db();

    // Make sure the asset exists
    $chk = $conn->prepare('SELECT asset_id FROM assets WHERE asset_id = ?');
    $chk->bind_param('i', $id);
    $chk->execute();
    if (!$chk->get_result()->fetch_assoc()) {
        $chk->close();
        fail('Asset not found.', 404);
    }
    $chk->close();

    // Make sure the tag isn't taken by another asset
    $chk = $conn->prepare('SELECT asset_id FROM assets WHERE asset_tag = ? AND asset_id <> ?');
    $chk->bind_param('si', $tag, $id);
    $chk->execute();
    if ($chk->get_result()->fetch_assoc()) {
        $chk->close();
        fail("Another asset already has tag '{$tag}'.", 409);
    }
    $chk->close();

    // Coerce optional numeric/date fields to NULL if empty
    $locIdVal   = $locationId > 0 ? $locationId : null;
    $custIdVal  = $custodian  > 0 ? $custodian : null;
    $costVal    = ($cost === null || $cost === '') ? null : (float)$cost;
    $purchVal   = $purchaseDt === '' ? null : $purchaseDt;
    $serialVal  = $serial  === '' ? null : $serial;
    $modelVal   = $model   === '' ? null : $model;
    $suppVal    = $supplier === '' ? null : $supplier;

    $stmt = $conn->prepare('
        UPDATE assets SET
            asset_tag        = ?,
            asset_name       = ?,
            category_id      = ?,
            serial_number    = ?,
            model            = ?,
            purchase_date    = ?,
            purchase_cost    = ?,
            supplier         = ?,
            location_id      = ?,
            custodian_id     = ?,
            condition_status = ?,
            updated_at       = NOW()
        WHERE asset_id = ?
    ');
    // Types: s s i s s s d s i i s i
    $stmt->bind_param('ssisssdsiisi',
        $tag, $name, $categoryId,
        $serialVal, $modelVal, $purchVal, $costVal, $suppVal,
        $locIdVal, $custIdVal, $condition,
        $id
    );
    $stmt->execute();
    $stmt->close();

    logAction('UPDATE', 'assets', $id, "Updated asset {$tag}");

    ok(['asset_id' => $id], 'Asset updated successfully.');
}

/**
 * POST ?action=asset_delete
 * Body: asset_id
 */
function handleAssetDelete(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        fail('This action requires POST.', 405);
    }

    $id = (int) input('asset_id', 0);
    if ($id <= 0) fail('Missing asset_id.', 422);

    $conn = db();

    $chk = $conn->prepare('SELECT asset_tag, asset_name FROM assets WHERE asset_id = ?');
    $chk->bind_param('i', $id);
    $chk->execute();
    $row = $chk->get_result()->fetch_assoc();
    $chk->close();

    if (!$row) fail('Asset not found.', 404);

    // Soft-delete by setting condition to Disposed instead of removing the row.
    // This preserves history (allocations, maintenance, etc.).
    $stmt = $conn->prepare("UPDATE assets SET condition_status = 'Disposed', updated_at = NOW() WHERE asset_id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();

    logAction('DELETE', 'assets', $id, "Marked asset {$row['asset_tag']} as Disposed");

    ok(['asset_id' => $id], 'Asset marked as Disposed.');
}

/**
 * GET ?action=categories
 * Returns all rows from asset_categories.
 */
function handleCategories(): void
{
    $conn = db();
    $res  = $conn->query('SELECT category_id, category_name, category_type FROM asset_categories ORDER BY category_name');
    $rows = [];
    while ($r = $res->fetch_assoc()) $rows[] = $r;
    ok($rows);
}

/**
 * GET ?action=locations
 * Returns all rows from locations.
 */
function handleLocations(): void
{
    $conn = db();
    $res  = $conn->query('SELECT location_id, location_name, location_type FROM locations ORDER BY location_name');
    $rows = [];
    while ($r = $res->fetch_assoc()) $rows[] = $r;
    ok($rows);
}

/**
 * GET ?action=staff
 * Returns all rows from staff.
 */
function handleStaffList(): void
{
    $conn = db();
    $res  = $conn->query('
        SELECT staff_id,
               CONCAT(first_name, " ", last_name) AS full_name,
               staff_no, staff_type, status
        FROM staff
        ORDER BY first_name, last_name
    ');
    $rows = [];
    while ($r = $res->fetch_assoc()) $rows[] = $r;
    ok($rows);
}

/**
 * POST ?action=stock_item_create
 * Body: item_code, item_name, category_id, unit_of_measure,
 *       reorder_level, quantity_in_stock, unit_cost
 */
function handleStockItemCreate(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        fail('This action requires POST.', 405);
    }

    $code       = clean((string) input('item_code', ''));
    $name       = clean((string) input('item_name', ''));
    $categoryId = (int)    input('category_id', 0);
    $uom        = clean((string) input('unit_of_measure', ''));
    $reorder    = (int)    input('reorder_level', 0);
    $qty        = (int)    input('quantity_in_stock', 0);
    $unitCost   = input('unit_cost', null);

    if ($code === '')      fail('item_code is required.', 422);
    if ($name === '')      fail('item_name is required.', 422);
    if ($categoryId <= 0)  fail('category_id is required.', 422);
    if ($uom === '')       fail('unit_of_measure is required.', 422);

    $conn = db();

    // Check duplicate code
    $chk = $conn->prepare('SELECT item_id FROM stock_items WHERE item_code = ?');
    $chk->bind_param('s', $code);
    $chk->execute();
    if ($chk->get_result()->fetch_assoc()) {
        $chk->close();
        fail("Item code '{$code}' already exists.", 409);
    }
    $chk->close();

    $costVal = ($unitCost === null || $unitCost === '') ? null : (float)$unitCost;

    $stmt = $conn->prepare('
        INSERT INTO stock_items
            (item_code, item_name, category_id, unit_of_measure,
             reorder_level, quantity_in_stock, unit_cost)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ');
    $stmt->bind_param('ssisidd',
        $code, $name, $categoryId, $uom,
        $reorder, $qty, $costVal
    );
    $stmt->execute();
    $newId = $stmt->insert_id;
    $stmt->close();

    logAction('INSERT', 'stock_items', $newId, "Created stock item {$code}");

    ok(['item_id' => $newId], 'Stock item created.');
}

/**
 * POST ?action=stock_receipt_create
 * Body: item_id, quantity, unit_cost, supplier, delivery_note_no, receipt_date
 * Auto-increments stock_items.quantity_in_stock.
 */
function handleStockReceiptCreate(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        fail('This action requires POST.', 405);
    }

    $itemId   = (int)    input('item_id', 0);
    $quantity = (int)    input('quantity', 0);
    $unitCost = input('unit_cost', null);
    $supplier = clean((string) input('supplier', ''));
    $delivery = clean((string) input('delivery_note_no', ''));
    $rcvDate  = (string) input('receipt_date', date('Y-m-d'));

    if ($itemId <= 0)   fail('item_id is required.', 422);
    if ($quantity <= 0) fail('quantity must be a positive number.', 422);

    $conn = db();

    // Confirm item exists
    $chk = $conn->prepare('SELECT item_code, item_name FROM stock_items WHERE item_id = ?');
    $chk->bind_param('i', $itemId);
    $chk->execute();
    $item = $chk->get_result()->fetch_assoc();
    $chk->close();
    if (!$item) fail('Stock item not found.', 404);

    $costVal     = ($unitCost === null || $unitCost === '') ? null : (float)$unitCost;
    $supplierVal = $supplier === '' ? null : $supplier;
    $deliveryVal = $delivery === '' ? null : $delivery;
    $receivedBy  = currentUser()['user_id'] ?? null;

    $conn->begin_transaction();
    try {
        // Insert receipt
        $stmt = $conn->prepare('
            INSERT INTO stock_receipts
                (item_id, quantity, unit_cost, supplier, delivery_note_no,
                 receipt_date, received_by)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ');
        $stmt->bind_param('iidsssi',
            $itemId, $quantity, $costVal, $supplierVal, $deliveryVal,
            $rcvDate, $receivedBy
        );
        $stmt->execute();
        $receiptId = $stmt->insert_id;
        $stmt->close();

        // Increment stock
        $stmt = $conn->prepare('
            UPDATE stock_items
            SET quantity_in_stock = quantity_in_stock + ?,
                updated_at = NOW()
            WHERE item_id = ?
        ');
        $stmt->bind_param('ii', $quantity, $itemId);
        $stmt->execute();
        $stmt->close();

        $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
        error_log('Stock receipt failed: ' . $e->getMessage());
        fail('Receipt failed. Please try again or contact an administrator.', 500);
    }

    logAction('INSERT', 'stock_receipts', $receiptId,
        "Received {$quantity} x {$item['item_code']}");

    ok(['receipt_id' => $receiptId], "Received {$quantity} units.");
}

/**
 * POST ?action=stock_issue_create
 * Body: item_id, quantity, department_id, issued_to, purpose, issue_date
 * Auto-decrements stock_items.quantity_in_stock, refusing if not enough.
 */
function handleStockIssueCreate(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        fail('This action requires POST.', 405);
    }

    $itemId   = (int)    input('item_id', 0);
    $quantity = (int)    input('quantity', 0);
    $deptId   = (int)    input('department_id', 0);
    $issuedTo = (int)    input('issued_to', 0);
    $purpose  = clean((string) input('purpose', ''));
    $issueDt  = (string) input('issue_date', date('Y-m-d'));

    if ($itemId <= 0)   fail('item_id is required.', 422);
    if ($quantity <= 0) fail('quantity must be positive.', 422);

    $conn = db();

    // Fetch current stock
    $chk = $conn->prepare('SELECT item_code, quantity_in_stock FROM stock_items WHERE item_id = ?');
    $chk->bind_param('i', $itemId);
    $chk->execute();
    $item = $chk->get_result()->fetch_assoc();
    $chk->close();
    if (!$item) fail('Stock item not found.', 404);

    if ($quantity > (int)$item['quantity_in_stock']) {
        fail("Cannot issue {$quantity}. Only {$item['quantity_in_stock']} in stock.", 422);
    }

    $deptVal   = $deptId > 0   ? $deptId   : null;
    $issuedVal = $issuedTo > 0 ? $issuedTo : null;
    $purposeV  = $purpose === '' ? null : $purpose;
    $issuedBy  = currentUser()['user_id'] ?? null;

    $conn->begin_transaction();
    try {
        $stmt = $conn->prepare('
            INSERT INTO stock_issues
                (item_id, quantity, department_id, issued_to, purpose,
                 issue_date, issued_by)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ');
        $stmt->bind_param('iiiissi',
            $itemId, $quantity, $deptVal, $issuedVal, $purposeV,
            $issueDt, $issuedBy
        );
        $stmt->execute();
        $issueId = $stmt->insert_id;
        $stmt->close();

        $stmt = $conn->prepare('
            UPDATE stock_items
            SET quantity_in_stock = quantity_in_stock - ?,
                updated_at = NOW()
            WHERE item_id = ?
        ');
        $stmt->bind_param('ii', $quantity, $itemId);
        $stmt->execute();
        $stmt->close();

        $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
        error_log('Stock issue failed: ' . $e->getMessage());
        fail('Issue failed. Please try again or contact an administrator.', 500);
    }

    logAction('INSERT', 'stock_issues', $issueId,
        "Issued {$quantity} x {$item['item_code']}");

    ok(['issue_id' => $issueId], "Issued {$quantity} units.");
}

/**
 * GET ?action=stock_history&item_id=N
 * Returns receipts and issues for one item (latest first).
 */
function handleStockHistory(): void
{
    $itemId = (int) ($_GET['item_id'] ?? 0);
    if ($itemId <= 0) fail('item_id is required.', 422);

    $conn = db();

    // Receipts
    $stmt = $conn->prepare('
        SELECT "receipt" AS kind, receipt_id AS ref_id, quantity,
               unit_cost, supplier AS party, delivery_note_no AS reference,
               receipt_date AS txn_date, created_at
        FROM stock_receipts
        WHERE item_id = ?
        ORDER BY receipt_date DESC, receipt_id DESC
    ');
    $stmt->bind_param('i', $itemId);
    $stmt->execute();
    $receipts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    // Issues
    $stmt = $conn->prepare('
        SELECT "issue" AS kind, i.issue_id AS ref_id, i.quantity,
               NULL AS unit_cost,
               d.department_name AS party,
               i.purpose AS reference,
               i.issue_date AS txn_date, i.created_at
        FROM stock_issues i
        LEFT JOIN departments d ON i.department_id = d.department_id
        WHERE i.item_id = ?
        ORDER BY i.issue_date DESC, i.issue_id DESC
    ');
    $stmt->bind_param('i', $itemId);
    $stmt->execute();
    $issues = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    // Merge and sort by date desc
    $all = array_merge($receipts, $issues);
    usort($all, fn($a, $b) => strcmp($b['txn_date'], $a['txn_date']));

    ok($all);
}

/**
 * GET ?action=departments
 * Lookup for the issue-stock dropdown.
 */
function handleDepartments(): void
{
    $conn = db();
    $res  = $conn->query('SELECT department_id, department_name FROM departments ORDER BY department_name');
    $rows = [];
    while ($r = $res->fetch_assoc()) $rows[] = $r;
    ok($rows);
}

/**
 * GET ?action=report_assets_by_category
 * Count + total value of assets per category.
 */
function handleReportAssetsByCategory(): void
{
    $conn = db();
    $res = $conn->query('
        SELECT
            c.category_id,
            c.category_name,
            COUNT(a.asset_id)                     AS asset_count,
            COALESCE(SUM(a.purchase_cost), 0)     AS total_value
        FROM asset_categories c
        LEFT JOIN assets a ON a.category_id = c.category_id
                          AND a.condition_status <> "Disposed"
        GROUP BY c.category_id, c.category_name
        ORDER BY asset_count DESC, c.category_name
    ');
    $rows = [];
    while ($r = $res->fetch_assoc()) {
        $r['asset_count'] = (int) $r['asset_count'];
        $r['total_value'] = (float) $r['total_value'];
        $rows[] = $r;
    }
    ok($rows);
}

/**
 * GET ?action=report_assets_by_location
 * Count + value of assets per location.
 */
function handleReportAssetsByLocation(): void
{
    $conn = db();
    $res = $conn->query('
        SELECT
            l.location_id,
            l.location_name,
            l.location_type,
            COUNT(a.asset_id)                     AS asset_count,
            COALESCE(SUM(a.purchase_cost), 0)     AS total_value
        FROM locations l
        LEFT JOIN assets a ON a.location_id = l.location_id
                          AND a.condition_status <> "Disposed"
        GROUP BY l.location_id, l.location_name, l.location_type
        ORDER BY asset_count DESC, l.location_name
    ');
    $rows = [];
    while ($r = $res->fetch_assoc()) {
        $r['asset_count'] = (int) $r['asset_count'];
        $r['total_value'] = (float) $r['total_value'];
        $rows[] = $r;
    }
    ok($rows);
}

/**
 * GET ?action=report_stock_levels
 * All stock items + a healthy/low/out flag.
 */
function handleReportStockLevels(): void
{
    $conn = db();
    $res = $conn->query('
        SELECT
            s.item_id,
            s.item_code,
            s.item_name,
            s.unit_of_measure,
            s.quantity_in_stock,
            s.reorder_level,
            s.unit_cost,
            c.category_name,
            CASE
                WHEN s.quantity_in_stock = 0 THEN "out"
                WHEN s.quantity_in_stock <= s.reorder_level THEN "low"
                ELSE "ok"
            END AS stock_state
        FROM stock_items s
        LEFT JOIN asset_categories c ON s.category_id = c.category_id
        ORDER BY
            CASE
                WHEN s.quantity_in_stock = 0 THEN 0
                WHEN s.quantity_in_stock <= s.reorder_level THEN 1
                ELSE 2
            END,
            s.item_name
    ');
    $rows = [];
    while ($r = $res->fetch_assoc()) {
        $r['quantity_in_stock'] = (int) $r['quantity_in_stock'];
        $r['reorder_level']     = (int) $r['reorder_level'];
        $r['unit_cost']         = $r['unit_cost'] === null ? null : (float)$r['unit_cost'];
        $rows[] = $r;
    }
    ok($rows);
}

/**
 * GET ?action=report_maintenance
 * Maintenance records with asset info + cost.
 */
function handleReportMaintenance(): void
{
    $conn = db();
    $res = $conn->query('
        SELECT
            m.maintenance_id,
            m.maintenance_type,
            m.status,
            m.start_date,
            m.completion_date,
            m.cost,
            m.service_provider,
            a.asset_tag,
            a.asset_name
        FROM maintenance_records m
        LEFT JOIN assets a ON m.asset_id = a.asset_id
        ORDER BY m.start_date DESC
    ');
    $rows = [];
    while ($r = $res->fetch_assoc()) {
        $r['cost'] = $r['cost'] === null ? null : (float)$r['cost'];
        $rows[] = $r;
    }
    ok($rows);
}