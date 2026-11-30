<?php
/**
 * Self-service profile page. Users may update their personal details and
 * password, but their username and role remain managed separately.
 */

require_once __DIR__ . '/../back_end/functions.php';
startSession();

$user = currentUser();
if ($user === null) {
    header('Location: login.php');
    exit;
}

$conn = db();
$errors = [];
$notice = '';
$csrf = csrfToken();
$userId = (int) $user['user_id'];
$stmt = $conn->prepare('SELECT username, full_name, email, phone FROM users WHERE user_id = ?');
$stmt->bind_param('i', $userId);
$stmt->execute();
$profile = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$profile) {
    http_response_code(404);
    exit('User account not found.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Your session expired. Refresh the page and try again.';
    }

    $fullName = trim((string) ($_POST['full_name'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $profile['full_name'] = $fullName;
    $profile['email'] = $email;
    $profile['phone'] = $phone;

    if (!validFullName($fullName)) {
        $errors[] = 'Enter a valid full name (up to 100 characters).';
    }
    if ($email !== '' && !validEmailAddress($email)) {
        $errors[] = 'Enter a valid email address.';
    }
    if ($phone !== '' && !validPhoneNumber($phone)) {
        $errors[] = 'Enter a valid phone number with 7–15 digits.';
    }
    if ($password !== '' && !validNewPassword($password)) {
        $errors[] = 'Password must be 6–12 characters and contain both letters and numbers.';
    }

    if (!$errors && $email !== '') {
        $check = $conn->prepare('SELECT user_id FROM users WHERE email = ? AND user_id <> ? LIMIT 1');
        $check->bind_param('si', $email, $userId);
        $check->execute();
        if ($check->get_result()->fetch_assoc()) {
            $errors[] = 'That email address is already in use.';
        }
        $check->close();
    }

    if (!$errors) {
        $emailValue = $email !== '' ? $email : null;
        $phoneValue = $phone !== '' ? $phone : null;
        if ($password !== '') {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $update = $conn->prepare(
                'UPDATE users SET full_name = ?, email = ?, phone = ?, password_hash = ?, updated_at = NOW()
                 WHERE user_id = ?'
            );
            $update->bind_param('ssssi', $fullName, $emailValue, $phoneValue, $passwordHash, $userId);
        } else {
            $update = $conn->prepare(
                'UPDATE users SET full_name = ?, email = ?, phone = ?, updated_at = NOW() WHERE user_id = ?'
            );
            $update->bind_param('sssi', $fullName, $emailValue, $phoneValue, $userId);
        }
        $update->execute();
        $update->close();

        $_SESSION['user']['full_name'] = $fullName;
        $_SESSION['user']['email'] = $emailValue;
        $_SESSION['user']['phone'] = $phoneValue;
        logAction('UPDATE', 'users', $userId, 'Updated own profile');
        header('Location: profile.php?status=updated');
        exit;
    }
}

if (($_GET['status'] ?? '') === 'updated') {
    $notice = 'Your details were updated successfully.';
}
$pageTitle = 'My Profile';
$activeNav = 'profile';
$escape = static fn($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
require __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">My Profile</h1>
        <p class="page-subtitle">Update your personal details and password. Your username and role cannot be changed here.</p>
    </div>
</div>

<?php if ($notice !== ''): ?><div class="alert alert-success"><?= $escape($notice) ?></div><?php endif; ?>
<?php if ($errors): ?>
    <div class="alert alert-danger"><?php foreach ($errors as $error): ?><div><?= $escape($error) ?></div><?php endforeach; ?></div>
<?php endif; ?>

<section class="panel" style="max-width:620px">
    <form method="post" action="profile.php" autocomplete="off">
        <input type="hidden" name="csrf_token" value="<?= $escape($csrf) ?>">
        <div class="form-group">
            <label for="username">Username (cannot be changed)</label>
            <input id="username" value="<?= $escape($profile['username']) ?>" readonly>
        </div>
        <div class="form-group">
            <label for="full_name">Full Name</label>
            <input id="full_name" name="full_name" maxlength="100" required value="<?= $escape($profile['full_name']) ?>">
        </div>
        <div class="form-group">
            <label for="email">Email (optional)</label>
            <input id="email" type="email" name="email" maxlength="254" value="<?= $escape($profile['email']) ?>">
        </div>
        <div class="form-group">
            <label for="phone">Phone (optional)</label>
            <input id="phone" type="tel" name="phone" maxlength="30" value="<?= $escape($profile['phone']) ?>">
        </div>
        <div class="form-group">
            <label for="password">New Password (6–12 letters and numbers; leave blank to keep current)</label>
            <div class="input-with-toggle">
                <input id="password" type="password" name="password" minlength="6" maxlength="12"
                       pattern="(?=.*[A-Za-z])(?=.*[0-9])[A-Za-z0-9]{6,12}"
                       title="Use 6–12 letters and numbers, including at least one of each.">
                <button type="button" class="toggle-password" data-password-toggle="password"
                        aria-label="Show password" aria-pressed="false">👁</button>
            </div>
        </div>
        <button type="submit" class="btn btn-primary">Save My Details</button>
    </form>
</section>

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
