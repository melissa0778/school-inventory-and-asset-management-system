<?php
/**
 * Administrator user directory: create, update and deactivate accounts.
 */

require_once __DIR__ . '/../back_end/functions.php';
startSession();

$currentUser = currentUser();
if ($currentUser === null) {
    header('Location: login.php');
    exit;
}
if (($currentUser['role'] ?? '') !== 'Administrator') {
    http_response_code(403);
    exit('Forbidden. Administrator access is required.');
}

$conn = db();
$roles = ['Administrator', 'Bursar', 'Storekeeper', 'Head Teacher', 'Auditor'];
$errors = [];
$notice = '';
$csrf = csrfToken();
$form = [
    'username' => '',
    'full_name' => '',
    'email' => '',
    'phone' => '',
    'role' => 'Bursar',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $operation = (string) ($_POST['operation'] ?? '');
    if (!validCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Your session expired. Refresh the page and try again.';
    } elseif ($operation === 'create' || $operation === 'update') {
        $userId = (int) ($_POST['user_id'] ?? 0);
        $form = [
            'username' => strtolower(trim((string) ($_POST['username'] ?? ''))),
            'full_name' => trim((string) ($_POST['full_name'] ?? '')),
            'email' => strtolower(trim((string) ($_POST['email'] ?? ''))),
            'phone' => trim((string) ($_POST['phone'] ?? '')),
            'role' => (string) ($_POST['role'] ?? ''),
        ];
        $password = (string) ($_POST['password'] ?? '');
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if (!validUsername($form['username'])) {
            $errors[] = 'Username must be 3–50 characters using letters, numbers, dot, underscore or dash.';
        }
        if (!validFullName($form['full_name'])) {
            $errors[] = 'Enter a valid full name (up to 100 characters).';
        }
        if ($form['email'] !== '' && !validEmailAddress($form['email'])) {
            $errors[] = 'Enter a valid email address.';
        }
        if ($form['phone'] !== '' && !validPhoneNumber($form['phone'])) {
            $errors[] = 'Enter a valid phone number with 7–15 digits.';
        }
        if (!in_array($form['role'], $roles, true)) {
            $errors[] = 'Select a valid role.';
        }
        if ($operation === 'create' && !validNewPassword($password)) {
            $errors[] = 'Password must be 6–12 characters and contain both letters and numbers.';
        }
        if ($operation === 'update' && $password !== '' && !validNewPassword($password)) {
            $errors[] = 'A new password must be 6–12 characters and contain both letters and numbers.';
        }
        if ($operation === 'update' && $userId <= 0) {
            $errors[] = 'Invalid user account.';
        }
        if ($operation === 'update' && $userId === (int) $currentUser['user_id'] && !$isActive) {
            $errors[] = 'You cannot deactivate your own account.';
        }
        if ($operation === 'update' && $userId === (int) $currentUser['user_id']
            && $form['role'] !== 'Administrator') {
            $errors[] = 'You cannot change your own Administrator role.';
        }

        if (!$errors) {
            $check = $conn->prepare(
                'SELECT user_id FROM users
                 WHERE (username = ? OR (email = ? AND ? <> ""))
                   AND (? = 0 OR user_id <> ?) LIMIT 1'
            );
            $excludeCurrentId = $operation === 'update' ? 1 : 0;
            $check->bind_param(
                'sssii', $form['username'], $form['email'], $form['email'], $excludeCurrentId, $userId
            );
            $check->execute();
            $duplicate = $check->get_result()->fetch_assoc();
            $check->close();
            if ($duplicate) {
                $errors[] = 'That username or email address is already in use.';
            }
        }

        if (!$errors && $operation === 'create') {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $email = $form['email'] !== '' ? $form['email'] : null;
            $phone = $form['phone'] !== '' ? $form['phone'] : null;
            $stmt = $conn->prepare(
                'INSERT INTO users (username, email, phone, password_hash, full_name, role, is_active)
                 VALUES (?, ?, ?, ?, ?, ?, 1)'
            );
            $stmt->bind_param(
                'ssssss', $form['username'], $email, $phone, $passwordHash, $form['full_name'], $form['role']
            );
            try {
                $stmt->execute();
                $newId = $stmt->insert_id;
                $stmt->close();
                logAction('INSERT', 'users', $newId, "Created user '{$form['username']}' with role {$form['role']}");
                header('Location: users.php?status=created');
                exit;
            } catch (mysqli_sql_exception $e) {
                $stmt->close();
                error_log('Web user creation failed: ' . $e->getMessage());
                $errors[] = 'Could not create the account. Check that username and email are unique.';
            }
        }

        if (!$errors && $operation === 'update') {
            $stmt = $conn->prepare('SELECT role, is_active FROM users WHERE user_id = ?');
            $stmt->bind_param('i', $userId);
            $stmt->execute();
            $existing = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$existing) {
                $errors[] = 'User account not found.';
            } elseif ($existing['role'] === 'Administrator' && (int) $existing['is_active'] === 1
                && ($form['role'] !== 'Administrator' || !$isActive)) {
                $activeAdmins = (int) $conn->query(
                    "SELECT COUNT(*) FROM users WHERE role = 'Administrator' AND is_active = 1"
                )->fetch_row()[0];
                if ($activeAdmins <= 1) {
                    $errors[] = 'The last active Administrator cannot be demoted or deactivated.';
                }
            }

            if (!$errors) {
                $email = $form['email'] !== '' ? $form['email'] : null;
                $phone = $form['phone'] !== '' ? $form['phone'] : null;
                if ($password !== '') {
                    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare(
                        'UPDATE users SET username = ?, email = ?, phone = ?, full_name = ?, role = ?,
                         is_active = ?, password_hash = ?, updated_at = NOW() WHERE user_id = ?'
                    );
                    $stmt->bind_param(
                        'sssssisi',
                        $form['username'], $email, $phone, $form['full_name'], $form['role'],
                        $isActive, $passwordHash, $userId
                    );
                } else {
                    $stmt = $conn->prepare(
                        'UPDATE users SET username = ?, email = ?, phone = ?, full_name = ?, role = ?,
                         is_active = ?, updated_at = NOW() WHERE user_id = ?'
                    );
                    $stmt->bind_param(
                        'sssssii',
                        $form['username'], $email, $phone, $form['full_name'], $form['role'], $isActive, $userId
                    );
                }
                try {
                    $stmt->execute();
                    $stmt->close();
                    if ($userId === (int) $currentUser['user_id']) {
                        $_SESSION['user']['username'] = $form['username'];
                        $_SESSION['user']['full_name'] = $form['full_name'];
                        $_SESSION['user']['role'] = $form['role'];
                    }
                    logAction('UPDATE', 'users', $userId, "Updated user '{$form['username']}'");
                    header('Location: users.php?status=updated');
                    exit;
                } catch (mysqli_sql_exception $e) {
                    $stmt->close();
                    error_log('Web user update failed: ' . $e->getMessage());
                    $errors[] = 'Could not update the account. Check that username and email are unique.';
                }
            }
        }
    } else {
        $errors[] = 'Unknown account operation.';
    }
}

if (($_GET['status'] ?? '') === 'created') {
    $notice = 'User account created successfully.';
} elseif (($_GET['status'] ?? '') === 'updated') {
    $notice = 'User account updated successfully.';
}

$usersResult = $conn->query(
    'SELECT user_id, username, email, phone, full_name, role, is_active, last_login, created_at
     FROM users ORDER BY full_name, username'
);
$users = [];
while ($row = $usersResult->fetch_assoc()) {
    $users[] = $row;
}
$pageTitle = 'Manage Users';
$activeNav = 'users';
$escape = static fn($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
require __DIR__ . '/includes/header.php';
?>

<style>
.user-management-grid { display:grid; grid-template-columns:minmax(280px, 0.8fr) minmax(0, 1.7fr); gap:22px; align-items:start; }
.user-management-grid .panel { margin-bottom:24px; }
.user-management-grid .form-group { margin-bottom:14px; }
.user-management-grid .form-group input, .user-management-grid .form-group select { width:100%; padding:10px 12px; border:1px solid #cbd5e1; border-radius:8px; font:inherit; }
.user-management-grid .input-with-toggle input { padding-right:46px; }
.user-table-wrap { overflow-x:auto; }
.user-table { border-collapse:collapse; width:100%; min-width:760px; }
.user-table th, .user-table td { padding:11px 10px; border-bottom:1px solid #e5e7eb; text-align:left; vertical-align:top; font-size:.9rem; }
.user-table th { color:#475569; font-size:.78rem; text-transform:uppercase; letter-spacing:.04em; }
.user-status { display:inline-block; border-radius:999px; padding:3px 9px; font-size:.78rem; font-weight:700; }
.user-status.active { background:#dcfce7; color:#166534; }
.user-status.inactive { background:#fee2e2; color:#991b1b; }
.user-edit { margin-top:7px; }
.user-edit summary { color:#1e40af; cursor:pointer; font-weight:600; }
.user-edit-form { min-width:300px; margin-top:12px; padding:14px; background:#f8fafc; border-radius:8px; }
.user-edit-form .form-group { margin-bottom:10px; }
.user-edit-form label { display:block; font-size:.82rem; font-weight:600; margin-bottom:4px; }
.user-edit-form .btn { padding:8px 12px; font-size:.9rem; }
.checkbox-row { display:flex; align-items:center; gap:8px; margin:8px 0 12px; font-size:.9rem; }
.checkbox-row input { width:auto !important; }
@media (max-width: 850px) { .user-management-grid { grid-template-columns:1fr; } }
</style>

<div class="page-header">
    <div>
        <h1 class="page-title">Manage Users</h1>
        <p class="page-subtitle">Create accounts, update roles and contact details, or deactivate access.</p>
    </div>
</div>

<?php if ($notice !== ''): ?>
    <div class="alert alert-success"><?= $escape($notice) ?></div>
<?php endif; ?>
<?php if ($errors): ?>
    <div class="alert alert-danger">
        <?php foreach ($errors as $error): ?><div><?= $escape($error) ?></div><?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="user-management-grid">
    <section class="panel">
        <h2>Add User</h2>
        <form method="post" action="users.php" autocomplete="off">
            <input type="hidden" name="csrf_token" value="<?= $escape($csrf) ?>">
            <input type="hidden" name="operation" value="create">
            <div class="form-group">
                <label for="full_name">Full Name</label>
                <input id="full_name" name="full_name" maxlength="100" required value="<?= $escape($form['full_name']) ?>">
            </div>
            <div class="form-group">
                <label for="username">Username</label>
                <input id="username" name="username" maxlength="50" required value="<?= $escape($form['username']) ?>">
            </div>
            <div class="form-group">
                <label for="email">Email (optional)</label>
                <input id="email" type="email" name="email" maxlength="254" value="<?= $escape($form['email']) ?>">
            </div>
            <div class="form-group">
                <label for="phone">Phone (optional)</label>
                <input id="phone" type="tel" name="phone" maxlength="30" value="<?= $escape($form['phone']) ?>">
            </div>
            <div class="form-group">
                <label for="role">Role</label>
                <select id="role" name="role" required>
                    <?php foreach ($roles as $role): ?>
                        <option value="<?= $escape($role) ?>" <?= $form['role'] === $role ? 'selected' : '' ?>><?= $escape($role) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="password">Temporary Password (6–12 letters and numbers)</label>
                <div class="input-with-toggle">
                    <input id="password" type="password" name="password" minlength="6" maxlength="12"
                           pattern="(?=.*[A-Za-z])(?=.*[0-9])[A-Za-z0-9]{6,12}"
                           title="Use 6–12 letters and numbers, including at least one of each." required>
                    <button type="button" class="toggle-password" data-password-toggle="password"
                            aria-label="Show password" aria-pressed="false">👁</button>
                </div>
            </div>
            <button type="submit" class="btn btn-primary">Create User</button>
        </form>
    </section>

    <section class="panel">
        <h2>Accounts (<?= count($users) ?>)</h2>
        <div class="user-table-wrap">
            <table class="user-table">
                <thead>
                    <tr><th>Name / Username</th><th>Role</th><th>Status</th><th>Last Login</th><th>Manage</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $account): ?>
                        <tr>
                            <td>
                                <strong><?= $escape($account['full_name']) ?></strong><br>
                                <span>@<?= $escape($account['username']) ?></span>
                                <?php if ($account['email']): ?><br><span><?= $escape($account['email']) ?></span><?php endif; ?>
                            </td>
                            <td><?= $escape($account['role']) ?></td>
                            <td><span class="user-status <?= (int) $account['is_active'] === 1 ? 'active' : 'inactive' ?>">
                                <?= (int) $account['is_active'] === 1 ? 'Active' : 'Inactive' ?>
                            </span></td>
                            <td><?= $escape($account['last_login'] ?: 'Never') ?></td>
                            <td>
                                <details class="user-edit">
                                    <summary>Edit account</summary>
                                    <form class="user-edit-form" method="post" action="users.php" autocomplete="off">
                                        <input type="hidden" name="csrf_token" value="<?= $escape($csrf) ?>">
                                        <input type="hidden" name="operation" value="update">
                                        <input type="hidden" name="user_id" value="<?= (int) $account['user_id'] ?>">
                                        <div class="form-group">
                                            <label>Full Name</label>
                                            <input name="full_name" maxlength="100" required value="<?= $escape($account['full_name']) ?>">
                                        </div>
                                        <div class="form-group">
                                            <label>Username</label>
                                            <input name="username" maxlength="50" required value="<?= $escape($account['username']) ?>">
                                        </div>
                                        <div class="form-group">
                                            <label>Email (optional)</label>
                                            <input type="email" name="email" maxlength="254" value="<?= $escape($account['email']) ?>">
                                        </div>
                                        <div class="form-group">
                                            <label>Phone (optional)</label>
                                            <input type="tel" name="phone" maxlength="30" value="<?= $escape($account['phone']) ?>">
                                        </div>
                                        <div class="form-group">
                                            <label>Role</label>
                                            <select name="role" required>
                                                <?php foreach ($roles as $role): ?>
                                                    <option value="<?= $escape($role) ?>" <?= $account['role'] === $role ? 'selected' : '' ?>><?= $escape($role) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="form-group">
                                            <label>Set new password (6–12 letters and numbers; leave blank to keep current)</label>
                                            <div class="input-with-toggle">
                                                <?php $passwordId = 'password-' . (int) $account['user_id']; ?>
                                                <input id="<?= $escape($passwordId) ?>" type="password" name="password"
                                                       minlength="6" maxlength="12"
                                                       pattern="(?=.*[A-Za-z])(?=.*[0-9])[A-Za-z0-9]{6,12}"
                                                       title="Use 6–12 letters and numbers, including at least one of each.">
                                                <button type="button" class="toggle-password"
                                                        data-password-toggle="<?= $escape($passwordId) ?>"
                                                        aria-label="Show password" aria-pressed="false">👁</button>
                                            </div>
                                        </div>
                                        <label class="checkbox-row">
                                            <input type="checkbox" name="is_active" value="1" <?= (int) $account['is_active'] === 1 ? 'checked' : '' ?>>
                                            Account is active
                                        </label>
                                        <button type="submit" class="btn btn-primary">Save Changes</button>
                                    </form>
                                </details>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$users): ?><tr><td colspan="5">No user accounts found.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
        <p class="page-subtitle" style="margin:16px 0 0">Accounts are deactivated rather than deleted so inventory and audit history remain intact. The last active Administrator cannot be demoted or disabled.</p>
    </section>
</div>

<script>
document.querySelectorAll('[data-password-toggle]').forEach(button => {
    button.addEventListener('click', () => {
        const input = document.getElementById(button.dataset.passwordToggle);
        if (!input) return;
        const showing = input.type === 'text';
        input.type = showing ? 'password' : 'text';
        button.textContent = showing ? '👁' : '🙈';
        button.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
        button.setAttribute('aria-pressed', String(!showing));
        input.focus();
    });
});
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
