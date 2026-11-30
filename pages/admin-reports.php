<div class="page-heading"><div><p class="eyebrow">SYSTEM OVERVIEW</p><h1>Reports</h1><p>Summary of user-submitted freshness observations.</p></div></div>
<section class="stat-grid">
<?php foreach ($reports as $row): ?><article class="stat-card"><span class="stat-icon"><?= $row['freshness'] === 'Spoiled' ? '!' : '✓' ?></span><div><strong><?= (int) $row['total'] ?></strong><span><?= h($row['freshness']) ?> observations</span></div></article><?php endforeach; ?>
</section>
<section class="panel table-panel"><div class="section-title"><div><h2>Recent user observations</h2><p>These are self-reported observations, not AI classifications.</p></div></div><div class="table-scroll"><table><thead><tr><th>Member</th><th>Food</th><th>Observation</th><th>Date</th></tr></thead><tbody>
<?php foreach ($recentScans as $scan): ?><tr><td>@<?= h($scan['username']) ?></td><td><?= h($scan['food_name']) ?></td><td><span class="badge badge-neutral"><?= h($scan['freshness']) ?></span></td><td><?= h(date('M j, Y · g:i A', strtotime($scan['created_at']))) ?></td></tr><?php endforeach; ?>
<?php if (!$recentScans): ?><tr><td colspan="4" class="empty-state">No observations recorded yet.</td></tr><?php endif; ?>
</tbody></table></div></section>
