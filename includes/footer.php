<?php if (!isset($isPublic) || !$isPublic): ?>
        </main>
    </div>
<?php else: ?>
    <footer class="public-footer">© <?= date('Y') ?> FoodGuard · Food safety information for informed choices.</footer>
<?php endif; ?>
<script src="assets/js/app.js" defer></script>
</body>
</html>
