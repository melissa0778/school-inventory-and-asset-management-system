<?php
/**
 * includes/header.php
 * Shared top section for all authenticated pages.
 * Requires: $pageTitle, $activeNav (optional) to be set by the page.
 */

require_once __DIR__ . '/../../back_end/functions.php';
startSession();

$user = currentUser();
if ($user === null) {
    header('Location: login.php');
    exit;
}

$pageTitle = $pageTitle ?? 'Dashboard';
$activeNav = $activeNav ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> · School IAMS</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" type="image/png" href="image.png">
</head>
<body>
<header class="topbar">
    <div class="topbar-inner">
        <div class="brand">
            <img class="brand-logo-image" src="image.png" alt="School IAMS logo">
            <span class="brand-name">School IAMS</span>
        </div>
        <nav class="topnav">
            <a href="dashboard.php" class="<?= $activeNav === 'dashboard' ? 'active' : '' ?>">Dashboard</a>
            <a href="assets.php"    class="<?= $activeNav === 'assets'    ? 'active' : '' ?>">Assets</a>
            <a href="stock.php"     class="<?= $activeNav === 'stock'     ? 'active' : '' ?>">Stock</a>
            <a href="reports.php"   class="<?= $activeNav === 'reports'   ? 'active' : '' ?>">Reports</a>
            <a href="profile.php"   class="<?= $activeNav === 'profile'   ? 'active' : '' ?>">My Profile</a>
            <?php if (($user['role'] ?? '') === 'Administrator'): ?>
                <a href="users.php" class="<?= $activeNav === 'users' ? 'active' : '' ?>">Users</a>
            <?php endif; ?>
        </nav>
        <div class="user-menu">
            <span class="user-name"><?= htmlspecialchars($user['full_name']) ?></span>
            <span class="user-role"><?= htmlspecialchars($user['role']) ?></span>
            <a href="logout.php" class="btn btn-secondary btn-sm">Logout</a>
        </div>
    </div>
</header>
<main class="container">