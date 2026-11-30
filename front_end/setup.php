<?php
/**
 * front_end/setup.php
 * -----------------------------------------------------------
 * First-run installer.
 *  - Runs ONLY when the `users` table is empty.
 *  - Creates the first Administrator account.
 *  - After that, redirects to login.php and locks itself.
 * -----------------------------------------------------------
 */

require_once __DIR__ . '/../back_end/functions.php';
startSession();

$conn = db();

// ---------- Is setup already done? ----------
$userCount = (int) $conn->query('SELECT COUNT(*) FROM users')->fetch_row()[0];
if ($userCount > 0) {
    // Setup is locked. Send them to login.
    header('Location: login.php');
    exit;
}

// ---------- Handle form submit ----------
$errors = [];
$username = '';
$fullName = '';
$email = '';
$phone = '';
$csrf = csrfToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string)($_POST['username'] ?? ''));
    $fullName = trim((string)($_POST['full_name'] ?? ''));
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $phone = trim((string)($_POST['phone'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirm  = (string)($_POST['confirm']  ?? '');

    // Validate
    if (!validCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Your session expired. Refresh the page and try again.';
    }
    $username = strtolower($username);
    if (!validUsername($username)) {
        $errors[] = 'Username must be 3–50 characters using letters, numbers, dot, underscore or dash.';
    }
    if (!validFullName($fullName)) {
        $errors[] = 'Enter a valid name using letters, spaces, apostrophes, periods or hyphens.';
    }
    if ($email !== '' && !validEmailAddress($email)) {
        $errors[] = 'Enter a valid email address.';
    }
    if ($phone !== '' && !validPhoneNumber($phone)) {
        $errors[] = 'Enter a valid phone number with 7–15 digits.';
    }

    if (!validNewPassword($password)) {
        $errors[] = 'Password must be 6–12 characters and contain both letters and numbers.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    // Insert if OK
    if (!$errors) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $role = 'Administrator';
        $emailValue = $email !== '' ? $email : null;
        $phoneValue = $phone !== '' ? $phone : null;

        $stmt = $conn->prepare(
            'INSERT INTO users (username, email, phone, password_hash, full_name, role, is_active)
             VALUES (?, ?, ?, ?, ?, ?, 1)'
        );
        $stmt->bind_param('ssssss', $username, $emailValue, $phoneValue, $hash, $fullName, $role);

        try {
            $stmt->execute();
            $newId = $stmt->insert_id;
            $stmt->close();

            logAction('INSERT', 'users', $newId, 'First administrator created via setup');

            // Log them in automatically, then go to dashboard
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'user_id'  => $newId,
                'username' => $username,
                'email'    => $emailValue,
                'phone'    => $phoneValue,
                'full_name'=> $fullName,
                'role'     => $role,
                'is_active'=> 1,
            ];

            header('Location: dashboard.php?welcome=1');
            exit;
        } catch (mysqli_sql_exception $e) {
            error_log('Initial administrator setup failed: ' . $e->getMessage());
            $errors[] = 'Could not create the account. Check the database and migration.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup · School IAMS</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="login-wrapper">
    <div class="login-card">
        <h1>Welcome — First-Time Setup</h1>
        <p class="subtitle">
            No users exist yet. Create the first <strong>Administrator</strong> account.
        </p>

        <?php if ($errors): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $e): ?>
                    <div>• <?= htmlspecialchars($e) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="setup.php" autocomplete="off">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
            <div class="form-group">
                <label for="full_name">Full Name</label>
                <input type="text" id="full_name" name="full_name"
                       value="<?= htmlspecialchars($fullName) ?>"
                       placeholder="e.g. Jane Doe" required autofocus>
            </div>

            <div class="form-group">
                <label for="email">Email (optional)</label>
                <input type="email" id="email" name="email" maxlength="254"
                       value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>">
            </div>

            <div class="form-group">
                <label for="phone">Phone (optional)</label>
                <input type="tel" id="phone" name="phone" maxlength="30"
                       value="<?= htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') ?>">
            </div>

            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username"
                       value="<?= htmlspecialchars($username) ?>"
                       placeholder="e.g. admin" maxlength="50" required>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password"
                       placeholder="6–12 letters and numbers" minlength="6" maxlength="12"
                       pattern="(?=.*[A-Za-z])(?=.*[0-9])[A-Za-z0-9]{6,12}"
                       title="Use 6–12 letters and numbers, including at least one of each." required>
            </div>

            <div class="form-group">
                <label for="confirm">Confirm Password</label>
                <input type="password" id="confirm" name="confirm" required>
            </div>

            <button type="submit" class="btn btn-primary">Create Administrator</button>
        </form>

        <div class="login-footer">
            This page locks itself once the first user exists.
        </div>
    </div>
</div>
</body>
</html>