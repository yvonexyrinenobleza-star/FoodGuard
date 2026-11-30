<div class="page-heading"><div><p class="eyebrow">ADMINISTRATION</p><h1>FoodGuard: Machine Learning - Based Food Freshness Classification and Commumity Food Safety Information System</h1><p>Manage FoodGuard activity and content.</p></div><span class="admin-profile"><span class="avatar"><?= h(strtoupper(substr(user()['name'], 0, 1))) ?></span><?= h(user()['name']) ?></span></div>
<section class="stat-grid admin-stat-grid">
    <article class="stat-card"><span class="stat-icon">♙</span><div><strong><?= $stats['users'] ?></strong><span>Total Users</span></div></article>
    <article class="stat-card stat-green"><span class="stat-icon">◉</span><div><strong><?= $stats['scans'] ?></strong><span>Total Scans</span></div></article>
    <article class="stat-card"><span class="stat-icon">♧</span><div><strong><?= $stats['posts'] ?></strong><span>Community Posts</span></div></article>
    <article class="stat-card stat-warning"><span class="stat-icon">♢</span><div><strong><?= $stats['alerts'] ?></strong><span>Active Alerts</span></div></article>
</section>
<section class="panel table-panel"><div class="section-title"><div><h2>Recent Activities</h2><p>Latest community posts and food observations.</p></div><a href="index.php?page=admin-reports">View reports →</a></div>
    <div class="table-scroll"><table><thead><tr><th>User</th><th>Activity</th><th>Details</th><th>Date</th></tr></thead><tbody>
    <?php foreach ($activity as $item): ?><tr><td>@<?= h($item['actor']) ?></td><td><?= h($item['action']) ?></td><td><?= h($item['subject']) ?> <span class="muted"><?= h($item['detail']) ?></span></td><td><?= h(date('M j, Y · g:i A', strtotime($item['created_at']))) ?></td></tr><?php endforeach; ?>
    <?php if (!$activity): ?><tr><td colspan="4" class="empty-state">No recent activity yet.</td></tr><?php endif; ?>
    </tbody></table></div>
</section>
