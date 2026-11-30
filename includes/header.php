<?php
$headerPage = current_page();
$title = $pageTitles[$headerPage] ?? 'FoodGuard';
$isPublic = !user() && in_array($headerPage, ['home', 'about', 'privacy', 'login', 'register', 'forgot-password', 'safety', 'community', 'alerts', 'library', 'setup'], true);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
    <meta name="theme-color" content="#075C2C">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="FoodGuard">
    <meta name="description" content="Machine Learning-Based Food Freshness Classification and Community Food Safety Information System">
    <title><?= h($title) ?> · FoodGuard</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/layout.css">
    <link rel="stylesheet" href="assets/css/components.css">
    <link rel="stylesheet" href="assets/css/responsive.css">
    <link rel="manifest" href="manifest.json">
    <link rel="icon" type="image/png" sizes="192x192" href="https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&w=192&q=85">
    <link rel="apple-touch-icon" href="https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&w=180&q=85">
</head>
<body class="<?= $isPublic ? 'public-page' : 'app-page' ?>">
    <p class="prospect-name">FoodGuard: Machine Learning-Based Food Freshness Classification and Community Food Safety Information System</p>
<?php if ($isPublic): ?>
    <header class="public-header">
        <a class="brand" href="index.php"><span class="brand-mark">F</span>FoodGuard</a>
        <button class="menu-toggle" type="button" aria-label="Toggle navigation" aria-expanded="false">☰</button>
        <nav class="public-nav" aria-label="Main navigation">
            <a href="index.php">Home</a>
            <a href="index.php?page=about">About</a>
            <?php if (user()): ?><a href="index.php?page=checker">Food Checker</a><?php endif; ?>
            <a href="index.php?page=safety">Safety Info</a>
            <a href="index.php?page=community">Community</a>
            <?php if (user()): ?>
                <a class="button button-outline" href="index.php?page=dashboard">Dashboard</a>
            <?php else: ?>
                <a class="button button-outline" href="index.php?page=login">Login</a>
                <a class="button button-primary" href="index.php?page=register">Register</a>
            <?php endif; ?>
        </nav>
    </header>
<?php else: ?>
    <?php if (user()): ?>
        <aside class="notice-panel" data-idle-warning data-csrf="<?= h(csrf_token()) ?>" hidden role="status" aria-live="polite"><strong>Session inactivity warning</strong><p>You will be signed out in one minute due to inactivity.</p><button type="button" class="button button-outline button-small" data-stay-signed-in>Stay signed in</button></aside>
        <form method="post" action="index.php?page=logout" data-idle-logout hidden><?= csrf_field() ?><button type="submit" name="logout" value="1">Sign out</button></form>
    <?php endif; ?>
    <?php if (is_admin_page($headerPage)): ?>
        <?php require __DIR__ . '/admin_sidebar.php'; ?>
    <?php else: ?>
        <?php require __DIR__ . '/sidebar.php'; ?>
    <?php endif; ?>
    <div class="app-main">
        <header class="app-header">
            <button class="menu-toggle sidebar-toggle" type="button" aria-label="Toggle sidebar" aria-expanded="false">☰</button>
            <div class="header-spacer"></div>
            <details class="user-menu">
                <summary><span class="avatar"><?= h(strtoupper(substr(user()['name'] ?? 'U', 0, 1))) ?></span><span><?= h(user()['name'] ?? '') ?></span><span class="muted">⌄</span></summary>
                <div class="user-dropdown">
                    <a href="index.php?page=profile">My profile</a>
                    <form method="post" action="index.php?page=logout"><?= csrf_field() ?><button type="submit" name="logout" value="1" class="link-button">Log out</button></form>
                </div>
            </details>
        </header>
        <main class="app-content">
<?php endif; ?>
