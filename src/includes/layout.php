<?php

function render_header(string $title): void
{
    $user = current_user();
    ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title) ?> - NutriClass</title>
    <link rel="icon" href="assets/images/logo.png">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<?php if ($user): ?>
    <header class="topbar">
        <a class="brand" href="dashboard.php">
            <img src="assets/images/logo.png" alt="NutriClass">
            NutriClass
        </a>
        <nav>
            <a href="dashboard.php">Dashboard</a>
            <a href="foods.php">Food Dataset</a>
            <a href="classify.php">Classify</a>
            <a href="history.php">History</a>
            <a href="reports.php">Reports</a>
            <?php if ($user['role'] === 'administrator'): ?>
                <a href="settings.php">Settings</a>
                <a href="users.php">Users</a>
            <?php endif; ?>
        </nav>
        <div class="account">
            <?= htmlspecialchars($user['name']) ?> (<?= htmlspecialchars($user['role']) ?>)
            &middot; <a href="logout.php">Logout</a>
        </div>
    </header>
<?php endif; ?>
    <main class="content">
        <h1><?= htmlspecialchars($title) ?></h1>
<?php
}

function render_footer(): void
{
    ?>
    </main>
</body>
</html>
<?php
}

function flash_message(string $type, string $message): void
{
    echo '<div class="flash flash-' . htmlspecialchars($type) . '">' . htmlspecialchars($message) . '</div>';
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function render_flash(): void
{
    if (!empty($_SESSION['flash'])) {
        flash_message($_SESSION['flash']['type'], $_SESSION['flash']['message']);
        unset($_SESSION['flash']);
    }
}

function category_badge(string $category): string
{
    $class = match ($category) {
        'Healthy' => 'badge-healthy',
        'Fairly Healthy' => 'badge-fairly',
        'Unhealthy' => 'badge-unhealthy',
        default => '',
    };

    return '<span class="badge ' . $class . '">' . htmlspecialchars($category) . '</span>';
}

function role_label(string $role): string
{
    return match ($role) {
        'administrator' => 'Administrator',
        'nutrition_officer' => 'Petugas Gizi',
        default => $role,
    };
}

/**
 * Report letterhead: logo + title + print date. Used both on-screen (print-only, so it
 * stays hidden while browsing and only appears via Ctrl+P) and inside the standalone PDF doc.
 */
function render_report_letterhead(string $subtitle, string $logoSrc, bool $printOnly = true): void
{
    $class = 'report-letterhead' . ($printOnly ? ' print-only' : '');
    ?>
    <div class="<?= $class ?>">
        <img src="<?= htmlspecialchars($logoSrc) ?>" alt="NutriClass" class="report-logo">
        <div class="report-heading">
            <div class="report-org">NutriClass</div>
            <div class="report-doc-title">Laporan Klasifikasi Menu MBG</div>
            <div class="report-subtitle"><?= htmlspecialchars($subtitle) ?></div>
            <div class="report-print-date">Dicetak pada: <?= date('Y-m-d H:i') ?></div>
        </div>
    </div>
    <?php
}

/**
 * Signature block naming whoever generated the report (the logged-in user at export time).
 */
function render_report_signature(array $user, bool $printOnly = true): void
{
    $class = 'report-signature' . ($printOnly ? ' print-only' : '');
    ?>
    <div class="<?= $class ?>">
        <p class="signature-caption">Dibuat oleh,</p>
        <p class="signature-name"><?= htmlspecialchars($user['name']) ?></p>
        <p class="signature-role"><?= htmlspecialchars(role_label($user['role'])) ?></p>
    </div>
    <?php
}
