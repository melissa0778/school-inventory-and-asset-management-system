<?php
/**
 * front_end/register.php
 * -----------------------------------------------------------
 * Administrator-only account creation page.
 * -----------------------------------------------------------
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

$userCount = (int) db()->query('SELECT COUNT(*) FROM users')->fetch_row()[0];
if ($userCount === 0) {
    header('Location: setup.php');
    exit;
}

$errors = [];
$success = '';
$csrf = csrfToken();

$allowedRoles = ['Administrator', 'Bursar', 'Storekeeper', 'Head Teacher', 'Auditor'];

$form = [
    'username'  => '',
    'full_name' => '',
    'email'     => '',
    'phone'     => '',
    'role'      => 'Administrator',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['username']  = strtolower(trim((string)($_POST['username'] ?? '')));
    $form['full_name'] = trim((string)($_POST['full_name'] ?? ''));
    $form['email']     = strtolower(trim((string)($_POST['email'] ?? '')));
    $form['phone']     = trim((string)($_POST['phone'] ?? ''));
    $form['role']      = (string)($_POST['role']           ?? 'Administrator');

    $password = (string)($_POST['password'] ?? '');
    $confirm  = (string)($_POST['confirm']  ?? '');

    // ---------- Validation ----------
    if (!validCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Your session expired. Refresh the page and try again.';
    }
    if (!validUsername($form['username'])) {
        $errors[] = 'Username must be 3–50 characters using letters, numbers, dot, underscore or dash.';
    }
    if (!validFullName($form['full_name'])) {
        $errors[] = 'Enter a valid name using letters, spaces, apostrophes, periods or hyphens (up to 100 characters).';
    }
    if ($form['email'] !== '' && !validEmailAddress($form['email'])) {
        $errors[] = 'Enter a valid email address.';
    }
    if ($form['phone'] !== '' && !validPhoneNumber($form['phone'])) {
        $errors[] = 'Enter a valid phone number with 7–15 digits.';
    }

    if (!in_array($form['role'], $allowedRoles, true)) {
        $errors[] = 'Invalid role.';
    }

    if (!validNewPassword($password)) {
        $errors[] = 'Password must be 6–12 characters and contain both letters and numbers.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    // ---------- Uniqueness check ----------
    if (!$errors) {
        $conn = db();
        $chk = $conn->prepare('SELECT user_id FROM users WHERE username = ?');
        $chk->bind_param('s', $form['username']);
        $chk->execute();
        if ($chk->get_result()->fetch_assoc()) {
            $errors[] = 'That username is already taken.';
        }
        $chk->close();

        if (!$errors && $form['email'] !== '') {
            $chk = $conn->prepare('SELECT user_id FROM users WHERE email = ?');
            $chk->bind_param('s', $form['email']);
            $chk->execute();
            if ($chk->get_result()->fetch_assoc()) {
                $errors[] = 'That email address is already in use.';
            }
            $chk->close();
        }
    }

    // ---------- Insert ----------
    if (!$errors) {
        $conn = db();
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare(
            'INSERT INTO users (username, email, phone, password_hash, full_name, role, is_active)
             VALUES (?, ?, ?, ?, ?, ?, 1)'
        );
        $email = $form['email'] !== '' ? $form['email'] : null;
        $phone = $form['phone'] !== '' ? $form['phone'] : null;
        $stmt->bind_param('ssssss',
            $form['username'], $email, $phone, $hash, $form['full_name'], $form['role']
        );

        try {
            $stmt->execute();
            $newId = $stmt->insert_id;
            $stmt->close();

            logAction('INSERT', 'users', $newId,
                "Created user '{$form['username']}' with role {$form['role']} (public registration)");

            $success = 'Account created successfully.';

            // Reset form
            $form = ['username' => '', 'full_name' => '', 'email' => '', 'phone' => '', 'role' => 'Administrator'];
            unset($_SESSION['csrf_token']);
            $csrf = csrfToken();

        } catch (mysqli_sql_exception $e) {
            error_log('User creation failed: ' . $e->getMessage());
            $errors[] = 'Could not create the account. Check that the database migration has been applied.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register · School IAMS</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="login-wrapper">
    <div class="login-card">
        <h1>Register New Account</h1>
        <p class="subtitle">
            Create an account for an authorized staff member.
        </p>

        <?php if ($success): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if ($errors): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $e): ?>
                    <div>• <?= htmlspecialchars($e) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="register.php" autocomplete="off">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">

            <div class="form-group">
                <label for="full_name">Full Name</label>
                <input type="text" id="full_name" name="full_name"
                       value="<?= htmlspecialchars($form['full_name']) ?>"
                       placeholder="e.g. System Administrator" required autofocus>
            </div>

            <div class="form-group">
                <label for="email">Email (optional)</label>
                <input type="email" id="email" name="email" maxlength="254"
                       value="<?= htmlspecialchars($form['email'], ENT_QUOTES, 'UTF-8') ?>">
            </div>

            <div class="form-group">
                <label for="phone">Phone (optional)</label>
                <input type="tel" id="phone" name="phone" maxlength="30"
                       value="<?= htmlspecialchars($form['phone'], ENT_QUOTES, 'UTF-8') ?>">
            </div>

            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username"
                       value="<?= htmlspecialchars($form['username']) ?>"
                       placeholder="e.g. admin" maxlength="50" required>
            </div>

            <div class="form-group">
                <label for="role">Role</label>
                <select id="role" name="role" required>
                    <?php foreach ($allowedRoles as $r): ?>
                        <option value="<?= htmlspecialchars($r) ?>"
                            <?= $form['role'] === $r ? 'selected' : '' ?>>
                            <?= htmlspecialchars($r) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <div class="input-with-toggle">
                    <input type="password" id="password" name="password"
                           placeholder="6–12 letters and numbers" minlength="6" maxlength="12"
                           pattern="(?=.*[A-Za-z])(?=.*[0-9])[A-Za-z0-9]{6,12}"
                           title="Use 6–12 letters and numbers, including at least one of each." required>
                    <button type="button" class="toggle-password"
                            onclick="togglePassword('password', this)">👁</button>
                </div>
            </div>

            <div class="form-group">
                <label for="confirm">Confirm Password</label>
                <div class="input-with-toggle">
                    <input type="password" id="confirm" name="confirm" required>
                    <button type="button" class="toggle-password"
                            onclick="togglePassword('confirm', this)">👁</button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary">Create Account</button>
            <a href="login.php" class="btn btn-secondary">Back to Login</a>
        </form>

        <div class="login-footer">
            Already have an account? <a href="login.php">Sign in →</a>
        </div>
    </div>
</div>

<script>
function togglePassword(inputId, btn) {
    const input = document.getElementById(inputId);
    if (!input) return;
    const showing = input.type === 'text';
    input.type = showing ? 'password' : 'text';
    btn.textContent = showing ? '👁' : '🙈';
    input.focus();
}
</script>
</body>
</html>