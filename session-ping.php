<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['ok'=>false]); exit; }
if (!user()) { http_response_code(401); echo json_encode(['ok'=>false]); exit; }
$_SESSION['last_activity'] = time();
echo json_encode(['ok'=>true,'expires_in'=>IT107_IDLE_TIMEOUT_SECONDS]);
