<?php
/**
 * front_end/index.php
 * -----------------------------------------------------------
 * Public landing page — modern school inventory system.
 *  - Redirects to dashboard.php if already logged in
 *  - Otherwise shows a polished landing page with green accents
 * -----------------------------------------------------------
 */

require_once __DIR__ . '/../back_end/functions.php';
startSession();

if (currentUser() !== null) {
    header('Location: dashboard.php');
    exit;
}

$notice = $_GET['notice'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>School Inventory &amp; Asset Management System</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" type="image/png" href="image.png">
    <style>
        /* --------------------------------------------------
           Landing page styles — reference-inspired
        -------------------------------------------------- */
        * { box-sizing: border-box; margin: 0; padding: 0; }

        html, body {
            font-family: -apple-system, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            color: #1f2937;
            background: #f8fafb;
            min-height: 100vh;
            line-height: 1.55;
        }

        /* Diagonal stripe background */
        body::before {
            content: "";
            position: fixed;
            inset: 0;
            background-image: repeating-linear-gradient(
                -45deg,
                rgba(229, 231, 235, 0.35) 0px,
                rgba(229, 231, 235, 0.35) 12px,
                transparent 12px,
                transparent 34px
            );
            pointer-events: none;
            z-index: 0;
        }

        .page {
            position: relative;
            z-index: 1;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* -------- Top bar -------- */
        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 22px 40px;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 800;
            font-size: 20px;
            color: #1f2937;
            letter-spacing: -0.3px;
        }

        .brand-logo {
            display: block;
            width: 58px;
            height: 56px;
            object-fit: contain;
        }

        .brand-tag {
            display: block;
            font-size: 11px;
            font-weight: 500;
            color: #6b7280;
            letter-spacing: 0.3px;
        }

        .topbar-actions {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .topbar-link {
            color: #4b5563;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
        }
        .topbar-link:hover { color: #5ea817; }

        /* -------- Hero -------- */
        .hero {
            flex: 1;
            display: grid;
            grid-template-columns: 1.05fr 1fr;
            align-items: center;
            gap: 40px;
            padding: 20px 40px 60px;
            max-width: 1300px;
            margin: 0 auto;
            width: 100%;
        }

        .hero-text {
            max-width: 560px;
        }

        .hero-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #ecf7e0;
            color: #3f7a0e;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            padding: 6px 12px;
            border-radius: 999px;
            margin-bottom: 20px;
        }

        .hero-eyebrow-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: #5ea817;
        }

        .hero h1 {
            font-size: 56px;
            line-height: 1.05;
            font-weight: 900;
            color: #1f2937;
            letter-spacing: -1.5px;
            margin-bottom: 22px;
        }

        .hero h1 .accent {
            color: #5ea817;
            display: block;
        }

        .hero h1 .subtitle {
            display: block;
            font-size: 30px;
            font-weight: 700;
            color: #374151;
            letter-spacing: -0.5px;
            margin-top: 8px;
        }

        .hero p.lead {
            font-size: 18px;
            color: #4b5563;
            max-width: 500px;
            margin-bottom: 32px;
            line-height: 1.6;
        }

        .hero-actions {
            display: flex;
            gap: 14px;
            flex-wrap: wrap;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 15px 28px;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 700;
            text-decoration: none;
            border: none;
            cursor: pointer;
            transition: background 0.15s, transform 0.08s, box-shadow 0.15s;
        }

        .btn-primary {
            background: #5ea817;
            color: #fff;
            box-shadow: 0 6px 20px rgba(94, 168, 23, 0.35);
        }
        .btn-primary:hover { background: #4a8b12; }
        .btn-primary:active { transform: translateY(1px); }

        .btn-ghost {
            background: #fff;
            color: #1f2937;
            border: 1.5px solid #e5e7eb;
        }
        .btn-ghost:hover { border-color: #5ea817; color: #5ea817; }

        /* -------- Hero image -------- */
        .hero-image {
            position: relative;
            border-radius: 20px;
            overflow: hidden;
            aspect-ratio: 4 / 3;
            background: linear-gradient(135deg, #ecf7e0 0%, #d4ecca 100%);
            box-shadow: 0 30px 60px rgba(15, 23, 42, 0.12);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* Big decorative glyph — stands in for the photo */
        .hero-glyph {
            font-size: 140px;
            filter: drop-shadow(0 20px 30px rgba(94, 168, 23, 0.25));
        }

        /* Green wave overlay (matches the reference) */
        .hero-image::after {
            content: "";
            position: absolute;
            top: -30%;
            right: -10%;
            width: 90%;
            height: 70%;
            background: radial-gradient(circle at 30% 30%, rgba(94, 168, 23, 0.35), transparent 70%);
            border-radius: 50%;
            pointer-events: none;
        }

        /* -------- Feature row -------- */
        .features {
            max-width: 1300px;
            margin: 0 auto;
            width: 100%;
            padding: 0 40px 50px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 16px;
        }

        .feature {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            padding: 18px;
            display: flex;
            align-items: flex-start;
            gap: 12px;
            transition: border-color 0.15s, transform 0.1s;
        }
        .feature:hover {
            border-color: #5ea817;
            transform: translateY(-2px);
        }

        .feature-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: #ecf7e0;
            color: #5ea817;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            flex-shrink: 0;
        }

        .feature-title {
            font-size: 14px;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 3px;
        }
        .feature-desc {
            font-size: 12.5px;
            color: #6b7280;
            line-height: 1.5;
        }

        /* -------- Notice bar -------- */
        .notice {
            max-width: 1300px;
            margin: 0 auto 24px;
            padding: 12px 20px;
            background: #ecf7e0;
            border: 1px solid #c5e2a8;
            color: #3f7a0e;
            border-radius: 10px;
            font-size: 14px;
            width: calc(100% - 80px);
        }

        /* -------- Footer -------- */
        .footer {
            padding: 22px 40px;
            border-top: 1px solid #e5e7eb;
            background: #fff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 12.5px;
            color: #6b7280;
        }

        .footer a {
            color: #5ea817;
            text-decoration: none;
            font-weight: 600;
        }

        /* -------- Responsive -------- */
        @media (max-width: 900px) {
            .hero {
                grid-template-columns: 1fr;
                padding: 20px 24px 40px;
            }
            .hero h1 { font-size: 40px; }
            .hero h1 .subtitle { font-size: 22px; }
            .hero p.lead { font-size: 16px; }
            .hero-image { aspect-ratio: 16 / 10; }
            .hero-glyph { font-size: 96px; }
            .topbar { padding: 16px 20px; }
            .features { padding: 0 20px 40px; }
            .footer { flex-direction: column; gap: 8px; padding: 18px 20px; text-align: center; }
            .notice { width: calc(100% - 40px); }
        }

        @media (max-width: 520px) {
            .hero h1 { font-size: 32px; letter-spacing: -0.8px; }
            .hero h1 .subtitle { font-size: 18px; }
            .btn { padding: 13px 22px; font-size: 14px; }
        }
    </style>
</head>
<body>
<div class="page">

    <!-- Top bar -->
    <header class="topbar">
        <div class="brand">
            <img class="brand-logo" src="image.png" alt="School IAMS logo">
            <div>
                School IAMS
                <span class="brand-tag">Inventory &amp; Asset Management</span>
            </div>
        </div>
        <div class="topbar-actions">
            <a href="#about" class="topbar-link">About</a>
            <a href="login.php" class="btn btn-primary" style="padding:10px 20px; font-size:14px;">Sign In</a>
        </div>
    </header>

    <!-- Notice -->
    <?php if ($notice === 'logged_out'): ?>
        <div class="notice">✅ You have been signed out successfully.</div>
    <?php elseif ($notice === 'session_expired'): ?>
        <div class="notice">⏱ Your session expired. Please sign in again.</div>
    <?php endif; ?>

    <!-- Hero -->
    <section class="hero">
        <div class="hero-text">
            <div class="hero-eyebrow">
                <span class="hero-eyebrow-dot"></span>
                Trusted School Platform
            </div>

            <h1>
                INVENTORY
                <span class="accent">MANAGEMENT</span>
                <span class="subtitle">System for Schools</span>
            </h1>

            <p class="lead">
                Track every asset, manage consumable stock, schedule maintenance,
                and generate reports — all from one secure, easy-to-use platform
                built for Nursery, Primary, and Secondary schools.
            </p>

            <div class="hero-actions">
                <a href="login.php" class="btn btn-primary">Get Started →</a>
                <a href="#about" class="btn btn-ghost">Learn More</a>
            </div>
        </div>

        <div class="hero-image">
            <div class="hero-glyph">📦</div>
        </div>
    </section>

    <!-- Features -->
    <section class="features">
        <div class="feature">
            <div class="feature-icon">🖥️</div>
            <div>
                <div class="feature-title">Asset Register</div>
                <div class="feature-desc">Every computer, desk and piece of equipment, tracked.</div>
            </div>
        </div>
        <div class="feature">
            <div class="feature-icon">📊</div>
            <div>
                <div class="feature-title">Stock Control</div>
                <div class="feature-desc">Receive, issue and monitor consumables in real time.</div>
            </div>
        </div>
        <div class="feature">
            <div class="feature-icon">🔧</div>
            <div>
                <div class="feature-title">Maintenance</div>
                <div class="feature-desc">Log repairs, services and inspections with full history.</div>
            </div>
        </div>
        <div class="feature">
            <div class="feature-icon">🔒</div>
            <div>
                <div class="feature-title">Secure Access</div>
                <div class="feature-desc">Role-based permissions for every staff member.</div>
            </div>
        </div>
    </section>

    <!-- About anchor -->
    <div id="about" style="max-width:1300px; margin:0 auto; padding: 20px 40px 40px; width:100%;">
        <h2 style="font-size:22px; font-weight:800; color:#1f2937; margin-bottom:10px;">
            About the system
        </h2>
        <p style="color:#4b5563; font-size:15px; max-width:900px; line-height:1.7;">
            The School Inventory and Asset Management System (IAMS) keeps track of
            everything the school owns — computers, furniture, laboratory equipment,
            sports gear, vehicles and buildings — as well as consumable stock such as
            stationery and cleaning materials. It records purchases, tracks movements,
            schedules maintenance, calculates depreciation, and supports periodic
            physical verification and disposal of school property.
        </p>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <div>© <?= date('Y') ?> School Inventory &amp; Asset Management System</div>
        <div>
            Built with <a href="#">PHP</a> · <a href="#">MySQL</a> · <a href="#">React Native</a>
        </div>
    </footer>

</div>
</body>
</html>