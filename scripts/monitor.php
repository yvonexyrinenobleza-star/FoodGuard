<?php
declare(strict_types=1);

// CLI-only security monitor. Keep this file blocked from HTTP access by scripts/.htaccess.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Page Not Found');
}
require dirname(__DIR__) . '/includes/bootstrap.php';
date_default_timezone_set('Asia/Manila');
$pdo = db();
$pdo->exec("SET time_zone = '+08:00'");
$today = (new DateTimeImmutable('now', new DateTimeZone('Asia/Manila')))->format('Y-m-d');
$insert = $pdo->prepare('INSERT IGNORE INTO security_flags(pattern_key,target_key,severity,summary,evidence_json,flag_day) VALUES(?,?,?,?,?,?)');
$newFlags = 0;
$alreadyFlagged = 0;
$scanned = (int)$pdo->query("SELECT COUNT(*) FROM security_activity_log WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)")->fetchColumn();

// 1) IP reached 10 failures in a rolling 10-minute window.
$ipRows = $pdo->query("SELECT HEX(ip_address) AS ip_hex, COUNT(*) AS failures, MIN(created_at) AS first_seen, MAX(created_at) AS last_seen FROM security_activity_log WHERE event_type='LOGIN_FAILED' AND created_at >= DATE_SUB(NOW(), INTERVAL 10 MINUTE) AND ip_address IS NOT NULL GROUP BY ip_address HAVING COUNT(*) >= 10")->fetchAll();
foreach ($ipRows as $r) {
    $key = strtolower((string)$r['ip_hex']);
    $insert->execute(['IP_FAILURE_THRESHOLD',$key,'high','IP reached at least 10 failed logins in 10 minutes.',json_encode($r, JSON_THROW_ON_ERROR),$today]);
    if ($insert->rowCount()) $newFlags++; else $alreadyFlagged++;
}

// 2) Same account was targeted from at least three distinct IPs in 24 hours.
$targetRows = $pdo->query("SELECT username_typed, COUNT(*) AS failures, COUNT(DISTINCT HEX(ip_address)) AS distinct_ips FROM security_activity_log WHERE event_type='LOGIN_FAILED' AND username_typed IS NOT NULL AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR) GROUP BY username_typed HAVING COUNT(DISTINCT ip_address) >= 3")->fetchAll();
foreach ($targetRows as $r) {
    $key = mb_strtolower((string)$r['username_typed']);
    $insert->execute(['ACCOUNT_MULTI_IP_TARGET',$key,'high','Account received failed login attempts from at least three IP addresses.',json_encode($r, JSON_THROW_ON_ERROR),$today]);
    if ($insert->rowCount()) $newFlags++; else $alreadyFlagged++;
}

// 3) At least five failed OTP attempts against the same account in 10 minutes.
$otpRows = $pdo->query("SELECT username_typed, COUNT(*) AS failures FROM security_activity_log WHERE event_type='OTP_FAILED' AND username_typed IS NOT NULL AND created_at >= DATE_SUB(NOW(), INTERVAL 10 MINUTE) GROUP BY username_typed HAVING COUNT(*) >= 5")->fetchAll();
foreach ($otpRows as $r) {
    $key = mb_strtolower((string)$r['username_typed']);
    $insert->execute(['OTP_GUESSING',$key,'critical','At least five failed OTP entries were recorded for this account in 10 minutes.',json_encode($r, JSON_THROW_ON_ERROR),$today]);
    if ($insert->rowCount()) $newFlags++; else $alreadyFlagged++;
}

// 4) Successful login between 00:00 and 04:59 Philippine time.
$offRows = $pdo->query("SELECT id, username_typed, user_id, created_at, HEX(ip_address) AS ip_hex FROM security_activity_log WHERE event_type='LOGIN_SUCCESS' AND TIME(created_at) >= '00:00:00' AND TIME(created_at) < '05:00:00' AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)")->fetchAll();
foreach ($offRows as $r) {
    $key = (string)($r['user_id'] ?? $r['username_typed'] ?? $r['id']);
    $insert->execute(['OFF_HOURS_LOGIN',$key,'medium','Successful login occurred between midnight and 5:00 AM Philippine time.',json_encode($r, JSON_THROW_ON_ERROR),$today]);
    if ($insert->rowCount()) $newFlags++; else $alreadyFlagged++;
}

record_security_event('MONITOR_SCRIPT_RAN', null, null, 'Security monitor inserted ' . $newFlags . ' new flag(s).');
echo 'FoodGuard Monitoring Report — ' . date('Y-m-d H:i') . ' PHT' . PHP_EOL;
echo 'Scanned: ' . $scanned . ' events (last 24 hours)' . PHP_EOL;
echo 'IP over threshold: ' . count($ipRows) . PHP_EOL;
echo 'Account targeted: ' . count($targetRows) . PHP_EOL;
echo 'OTP guessing: ' . count($otpRows) . PHP_EOL;
echo 'Off-hours log-ins: ' . count($offRows) . PHP_EOL;
echo 'New flags written: ' . $newFlags . ' | Already flagged today: ' . $alreadyFlagged . PHP_EOL;
