<div class="page-heading"><div><p class="eyebrow">YOUR FOOD SAFETY SPACE</p><h1>Welcome, <?= h(user()['name']) ?>! <span class="wave">👋</span></h1><p>Keep track of your observations and explore practical food safety information.</p></div></div>
<section class="stat-grid" aria-label="Your scan summary">
    <article class="stat-card stat-green"><span class="stat-icon">◉</span><div><strong><?= (int) ($stats['today'] ?? 0) ?></strong><span>Scans Today</span></div></article>
    <article class="stat-card"><span class="stat-icon">✓</span><div><strong><?= (int) ($stats['fresh'] ?? 0) ?></strong><span>Fresh observations</span></div></article>
    <article class="stat-card stat-warning"><span class="stat-icon">!</span><div><strong><?= (int) ($stats['near_expiry'] ?? 0) ?></strong><span>Near expiry</span></div></article>
    <article class="stat-card stat-danger"><span class="stat-icon">×</span><div><strong><?= (int) ($stats['spoiled'] ?? 0) ?></strong><span>Spoiled observations</span></div></article>
</section>
<section class="content-section">
    <div class="section-title"><div><h2>Quick Actions</h2><p>Pick up where you left off.</p></div></div>
    <div class="quick-grid">
        <a class="quick-card" href="index.php?page=checker"><span class="quick-icon">◉</span><h3>Check Food</h3><p>Get a model-generated visual estimate from a food image.</p></a>
        <a class="quick-card" href="index.php?page=library"><span class="quick-icon">▤</span><h3>Browse Library</h3><p>Learn food storage and shelf-life basics.</p></a>
        <a class="quick-card" href="index.php?page=community"><span class="quick-icon">♧</span><h3>Join Community</h3><p>Share questions and food safety tips.</p></a>
    </div>
</section>
<div class="notice-panel"><strong>Friendly reminder</strong><p>FoodGuard observations are user-selected and do not replace official guidance or confirm that food is safe to eat.</p></div>
