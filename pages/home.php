<?php if (user()): ?>
<section class="home-welcome panel">
    <div><p class="eyebrow">YOUR FOOD SAFETY SPACE</p><h1>Welcome back, <?= h(strtok((string) user()['name'], ' ')) ?> <span aria-hidden="true">👋</span></h1><p>FoodGuard brings visual freshness estimates together with practical safety information and community knowledge.</p><div class="hero-actions"><a class="button button-primary" href="index.php?page=checker">Check food freshness <span aria-hidden="true">→</span></a><a class="button button-outline" href="index.php?page=history">View my history</a></div></div>
    <div class="home-account-chip"><span class="sidebar-avatar" aria-hidden="true"><?= h(strtoupper(mb_substr((string) user()['name'], 0, 1))) ?></span><div><strong><?= h(user()['name']) ?></strong><span>@<?= h(user()['username']) ?> · <?= h(user()['user_category'] ?? 'FoodGuard member') ?></span><small>Account: <?= h(ucfirst(user()['account_status'] ?? 'active')) ?></small></div></div>
</section>
<section class="stat-grid home-stat-grid" aria-label="Your saved freshness classifications">
    <article class="stat-card stat-green"><span class="stat-icon">◷</span><div><strong><?= (int) ($homeStats['total'] ?? 0) ?></strong><span>Saved checks</span></div></article>
    <article class="stat-card"><span class="stat-icon">✓</span><div><strong><?= (int) ($homeStats['fresh'] ?? 0) ?></strong><span>Fresh estimates</span></div></article>
    <article class="stat-card stat-warning"><span class="stat-icon">!</span><div><strong><?= (int) ($homeStats['near_expiry'] ?? 0) ?></strong><span>Near expiry</span></div></article>
    <article class="stat-card stat-danger"><span class="stat-icon">×</span><div><strong><?= (int) ($homeStats['spoiled'] ?? 0) ?></strong><span>Spoiled estimates</span></div></article>
</section>
<section class="content-section home-modules"><div class="section-title"><div><h2>Explore FoodGuard</h2><p>Choose a tool or community resource.</p></div></div>
    <div class="feature-grid home-feature-grid">
        <a class="feature-card" href="index.php?page=checker"><span class="feature-icon">◉</span><h3>Food Freshness Checker</h3><p>Get a model-generated visual estimate from an image.</p></a>
        <a class="feature-card" href="index.php?page=library"><span class="feature-icon">▤</span><h3>Food Library</h3><p>Explore foods represented in the AgriFreshNET dataset.</p></a>
        <a class="feature-card" href="index.php?page=safety"><span class="feature-icon">♡</span><h3>Safety Information</h3><p>Browse the available storage, handling and cooking guidance.</p></a>
        <a class="feature-card" href="index.php?page=community"><span class="feature-icon">♧</span><h3>Community</h3><p>Share a question or learn from other members.</p></a>
        <a class="feature-card" href="index.php?page=alerts"><span class="feature-icon">♢</span><h3>Food Safety Alerts</h3><p>Read current notices published by administrators.</p></a>
        <a class="feature-card" href="index.php?page=profile"><span class="feature-icon">♙</span><h3>My Profile</h3><p>Review and update your account information.</p></a>
        <?php if (user()['role'] === 'admin'): ?><a class="feature-card" href="index.php?page=admin"><span class="feature-icon">▦</span><h3>Admin dashboard</h3><p>Manage system content and review security activity.</p></a><?php endif; ?>
    </div>
</section>
<section class="home-information-grid">
    <article class="panel home-feed"><div class="section-title"><div><h2>Recent observations</h2><p>Your latest saved model estimates.</p></div><a href="index.php?page=history">See all</a></div>
        <?php if (!empty($homeRecent)): ?><div class="home-row-list"><?php foreach ($homeRecent as $item): ?><a class="home-row" href="index.php?page=history"><span class="home-row-mark" aria-hidden="true">◷</span><span><strong><?= h($item['food_name']) ?></strong><small><?= h(date('M j, g:i A', strtotime($item['created_at']))) ?></small></span><span class="badge badge-<?= $item['freshness'] === 'Fresh' ? 'success' : ($item['freshness'] === 'Spoiled' ? 'danger' : 'warning') ?>"><?= h($item['freshness']) ?></span></a><?php endforeach; ?></div><?php else: ?><div class="empty-state">Your saved observations will appear here. <a href="index.php?page=checker">Check a food image</a>.</div><?php endif; ?>
    </article>
    <article class="panel home-feed"><div class="section-title"><div><h2>Latest alerts</h2><p>Current food safety notices.</p></div><a href="index.php?page=alerts">All alerts</a></div>
        <?php if (!empty($homeAlerts)): ?><div class="home-row-list"><?php foreach ($homeAlerts as $alert): ?><a class="home-row" href="index.php?page=alerts"><span class="alert-dot alert-dot-<?= h($alert['severity']) ?>"></span><span><strong><?= h($alert['title']) ?></strong><small><?= h(date('M j, Y', strtotime($alert['issued_at']))) ?></small></span><span class="badge badge-neutral"><?= h(ucfirst($alert['severity'])) ?></span></a><?php endforeach; ?></div><?php else: ?><div class="empty-state">No current alerts are available.</div><?php endif; ?>
    </article>
    <article class="panel home-feed"><div class="section-title"><div><h2>Community updates</h2><p>Recent posts from members.</p></div><a href="index.php?page=community">Visit community</a></div>
        <?php if (!empty($homePosts)): ?><div class="home-row-list"><?php foreach ($homePosts as $post): ?><a class="home-row" href="index.php?page=community#post-<?= (int) $post['id'] ?>"><span class="home-row-mark" aria-hidden="true">♧</span><span><strong><?= h($post['full_name']) ?></strong><small><?= h(mb_strimwidth($post['body'], 0, 72, '…')) ?></small></span><time><?= h(date('M j', strtotime($post['created_at']))) ?></time></a><?php endforeach; ?></div><?php else: ?><div class="empty-state">No community posts are available yet.</div><?php endif; ?>
    </article>
</section>
<p class="small-note">Model outputs are visual estimates, not food-safety probabilities or guarantees. Follow official food-safety advice.</p>
<?php else: ?>
<div class="public-content">
    <section class="hero">
        <div class="hero-copy"><p class="eyebrow">FOOD SAFETY · SMARTER CHOICES</p><h1>FoodGuard</h1><h2>Make fresh choices with confidence.</h2><p>Explore image-based freshness estimates, practical food handling information and a community space for safer food choices.</p><div class="hero-actions"><a class="button button-primary" href="index.php?page=register">Get started <span aria-hidden="true">→</span></a><a class="button button-outline" href="index.php?page=about">Learn more</a></div><p class="small-note">FoodGuard provides educational guidance. A photo cannot establish that food is safe to eat.</p></div>
        <div class="hero-image food-hero-gallery"><figure class="hero-food-vegetables"><img src="https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&w=1000&q=85" alt="Fresh vegetables and leafy greens"><figcaption>Food freshness, at a glance</figcaption></figure><figure><img src="https://images.unsplash.com/photo-1510130387422-82bed34b37e9?auto=format&fit=crop&w=700&q=85" alt="Fresh fish"><figcaption>Learn safe practices</figcaption></figure><figure><img src="https://images.unsplash.com/photo-1607623814075-e51df1bdc82f?auto=format&fit=crop&w=700&q=85" alt="Fresh meat"><figcaption>Share knowledge</figcaption></figure></div>
    </section>
    <section class="feature-section" aria-label="FoodGuard features"><div class="section-heading"><p class="eyebrow">A SAFER WAY TO MAKE FOOD CHOICES</p><h2>Tools and information for your food safety journey</h2></div><div class="feature-grid">
        <a class="feature-card" href="index.php?page=checker"><span class="feature-icon">◉</span><h3>Food Freshness Checker</h3><p>Receive a real model-generated visual estimate from a food image.</p></a>
        <a class="feature-card" href="index.php?page=library"><span class="feature-icon">▤</span><h3>Food Library</h3><p>Explore food types and freshness labels present in the image dataset.</p></a>
        <a class="feature-card" href="index.php?page=safety"><span class="feature-icon">✓</span><h3>Food safety info</h3><p>Browse the safety guidance available in FoodGuard.</p></a>
        <a class="feature-card" href="index.php?page=community"><span class="feature-icon">♧</span><h3>Community support</h3><p>Ask questions and share food safety experiences.</p></a>
    </div></section>
</div>
<?php endif; ?>
