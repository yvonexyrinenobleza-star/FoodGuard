<?php
$messages = $_SESSION['flash'] ?? [];
unset($_SESSION['flash']);
foreach ($messages as $message):
?>
    <div class="flash flash-<?= h($message['type']) ?>" role="status"><?= h($message['message']) ?></div>
<?php endforeach; ?>
