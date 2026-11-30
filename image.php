<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/dataset_library.php';

$scanId = filter_input(INPUT_GET, 'scan', FILTER_VALIDATE_INT);
$postId = filter_input(INPUT_GET, 'post', FILTER_VALIDATE_INT);
$datasetSlug = isset($_GET['dataset']) && is_string($_GET['dataset']) ? $_GET['dataset'] : '';
$datasetClass = isset($_GET['class']) && is_string($_GET['class']) ? $_GET['class'] : '';
if ($datasetSlug !== '' || $datasetClass !== '') {
    $file = foodguard_dataset_image($datasetSlug, $datasetClass);
    if ($file === null) { http_response_code(404); exit; }
    $cacheControl = 'public, max-age=86400';
} elseif ($scanId) {
    require_login();
    $stmt = db()->prepare('SELECT image_path FROM classifications WHERE id=? AND user_id=?');
    $stmt->execute([$scanId, user()['id']]);
    $row = $stmt->fetch();
    $cacheControl = 'private, no-store';
} elseif ($postId) {
    $stmt = db()->prepare('SELECT image_path FROM community_posts WHERE id=?');
    $stmt->execute([$postId]);
    $row = $stmt->fetch();
    $cacheControl = 'public, max-age=300';
} else {
    http_response_code(404);
    exit;
}

if (!isset($file)) {
    $path = $row['image_path'] ?? '';
    if (!preg_match('~^uploads/[a-f0-9]{40}\.(?:jpg|png|webp)$~D', $path)) { http_response_code(404); exit; }
    $file = __DIR__ . '/' . $path;
}
if (!is_file($file)) {
    http_response_code(404);
    exit;
}
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($file);
if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
    http_response_code(415);
    exit;
}
header('Content-Type: ' . $mime);
header('Content-Length: ' . (string) filesize($file));
header('Cache-Control: ' . $cacheControl);
readfile($file);
