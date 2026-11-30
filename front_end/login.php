<?php
/**
 * front_end/login.php
 * -----------------------------------------------------------
 * Admin website login page.
 *  - Bcrypt password verification (password_verify)
 *  - Eye toggle to show/hide password
 *  - On success: stores user in session and redirects to dashboard
 * -----------------------------------------------------------
 */

require_once __DIR__ . '/../back_end/functions.php';
startSession();

// Already logged in? → straight to dashboard
if (currentUser() !== null) {
    header('Location: dashboard.php');
    exit;
}

$error    = '';
$username = '';
$csrfToken = csrfToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if (!validCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Your session expired. Refresh the page and try again.';
    } elseif (!validUsername($username) || $password === '' || strlen($password) > 72) {
        $error = 'Enter a valid username and password.';
    } else {
        $conn = db();
        $stmt = $conn->prepare(
            'SELECT user_id, username, password_hash, full_name, role, is_active
             FROM users WHERE username = ? LIMIT 1'
        );
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$user) {
            $error = 'Invalid username or password.';
        } elseif ((int)$user['is_active'] !== 1) {
            $error = 'This account has been disabled.';
        } elseif (!password_verify($password, $user['password_hash'])) {
            $error = 'Invalid username or password.';
        } else {
            // ---------- Success ----------
            session_regenerate_id(true);
            unset($user['password_hash']);
            $_SESSION['user'] = $user;

            $upd = $conn->prepare('UPDATE users SET last_login = NOW() WHERE user_id = ?');
            $upd->bind_param('i', $user['user_id']);
            $upd->execute();
            $upd->close();

            logAction('LOGIN', 'users', $user['user_id'], 'Logged in via web');

            header('Location: dashboard.php');
            exit;
        }
    }
}

// Friendly nudge if no users exist yet
$hasUsers = (int) db()->query('SELECT COUNT(*) FROM users')->fetch_row()[0] > 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login · School IAMS</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" type="image/png" href="image.png">
</head>
<body>
<div class="login-wrapper">
    <div class="login-card">
        <img src="image.png" alt="School Inventory and Asset Management System logo"
             style="display:block; width:210px; max-width:100%; height:auto; margin:0 auto 24px;">

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php" autocomplete="off">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username"
                       value="<?= htmlspecialchars($username) ?>"
                       required autofocus>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <div class="input-with-toggle">
                    <input type="password" id="password" name="password" required>
                    <button type="button" class="toggle-password"
                            onclick="togglePassword('password', this)"
                            aria-label="Show password">👁</button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary">Sign In</button>
        </form>

        <div class="login-footer">
            <?php if (!$hasUsers): ?>
                No accounts exist yet.
                <a href="setup.php"><strong>Run first-time setup →</strong></a>
            <?php else: ?>
                Forgot your password? Contact the system administrator.
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
/**
 * Toggle the visibility of a password input.
 * Changes the field type between password/text and
 * swaps the eye icon accordingly.
 */
function togglePassword(inputId, btn) {
    const input = document.getElementById(inputId);
    if (!input) return;
    const showing = input.type === 'text';
    input.type = showing ? 'password' : 'text';
    btn.textContent = showing ? '👁' : '🙈';
    btn.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
    input.focus();
}
</script>
</body>
</html>