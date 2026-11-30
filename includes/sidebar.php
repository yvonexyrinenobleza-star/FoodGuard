<?php
$activePage = current_page();
$account = user() ?? [];
$nameParts = preg_split('/\s+/u', trim((string) ($account['name'] ?? 'FoodGuard Member')), -1, PREG_SPLIT_NO_EMPTY) ?: ['F'];
$initials = strtoupper(mb_substr($nameParts[0], 0, 1) . (count($nameParts) > 1 ? mb_substr($nameParts[count($nameParts) - 1], 0, 1) : ''));
?>
<aside class="sidebar" id="app-sidebar">
    <a class="brand sidebar-brand" href="index.php?page=home"><span class="brand-mark">F</span>FoodGuard</a>
    <?php if ($account): ?><section class="sidebar-profile" aria-label="Signed-in account"><span class="sidebar-avatar" aria-hidden="true"><?= h($initials) ?></span><div><strong><?= h($account['name'] ?? '') ?></strong><span>@<?= h($account['username'] ?? '') ?></span><small><?= h($account['user_category'] ?? 'FoodGuard member') ?></small></div></section><?php endif; ?>
    <nav class="sidebar-nav" aria-label="Application navigation">
        <?php if ($activePage === 'home'): ?>
            <a class="active" href="index.php?page=home"><span aria-hidden="true">⌂</span>Home</a>
        <?php else: ?>
            <a class="<?= $activePage === 'dashboard' ? 'active' : '' ?>" href="index.php?page=dashboard"><span>⌂</span>Dashboard</a>
            <a class="<?= $activePage === 'checker' ? 'active' : '' ?>" href="index.php?page=checker"><span>◉</span>Food Checker</a>
            <a class="<?= $activePage === 'library' ? 'active' : '' ?>" href="index.php?page=library"><span>▤</span>Food Library</a>
            <a class="<?= $activePage === 'safety' ? 'active' : '' ?>" href="index.php?page=safety"><span>♡</span>Safety Information</a>
            <a class="<?= $activePage === 'community' ? 'active' : '' ?>" href="index.php?page=community"><span>♧</span>Community</a>
            <a class="<?= $activePage === 'alerts' ? 'active' : '' ?>" href="index.php?page=alerts"><span>♢</span>Alerts</a>
            <a class="<?= $activePage === 'history' ? 'active' : '' ?>" href="index.php?page=history"><span>◷</span>History</a>
            <a class="<?= $activePage === 'profile' ? 'active' : '' ?>" href="index.php?page=profile"><span>♙</span>Profile</a>
            <?php if (($account['role'] ?? '') === 'admin'): ?><a href="index.php?page=admin"><span>▦</span>Admin panel</a><?php endif; ?>
        <?php endif; ?>
    </nav>
    <?php if ($activePage === 'home'): ?><a class="sidebar-account-link" href="index.php?page=profile">Account settings <span aria-hidden="true">›</span></a><?php endif; ?>
    <form class="sidebar-logout-form" method="post" action="index.php?page=logout"><?= csrf_field() ?><button class="sidebar-logout" type="submit" name="logout" value="1"><span aria-hidden="true">↪</span>Sign out</button></form>
</aside>
<div class="sidebar-scrim"></div>
