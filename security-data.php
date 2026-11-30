<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
if (!user() || user()['role'] !== 'admin') { if (user()) record_security_event('ADMIN_ACCESS_DENIED', user()['username'] ?? null, (int)(user()['id'] ?? 0), 'Non-admin attempted to open security JSON endpoint.'); http_response_code(403); echo json_encode(['error'=>'Access denied']); exit; }
try {
  $pdo=db();
  $summary=[
    'failed_logins'=>(int)$pdo->query("SELECT COUNT(*) FROM security_activity_log WHERE event_type='LOGIN_FAILED' AND created_at >= CURDATE()")->fetchColumn(),
    'successful_logins'=>(int)$pdo->query("SELECT COUNT(*) FROM security_activity_log WHERE event_type='LOGIN_SUCCESS' AND created_at >= CURDATE()")->fetchColumn(),
    'locked_accounts'=>(int)$pdo->query("SELECT COUNT(*) FROM users WHERE lockout_until > NOW()")->fetchColumn(),
    'blocked_ips'=>(int)$pdo->query("SELECT COUNT(*) FROM ip_blocks WHERE blocked_until > NOW()")->fetchColumn(),
    'otp_sent'=>(int)$pdo->query("SELECT COUNT(*) FROM security_activity_log WHERE event_type='OTP_SENT' AND created_at >= CURDATE()")->fetchColumn(),
    'otp_failed'=>(int)$pdo->query("SELECT COUNT(*) FROM security_activity_log WHERE event_type='OTP_FAILED' AND created_at >= CURDATE()")->fetchColumn(),
    'alerts_sent'=>(int)$pdo->query("SELECT COUNT(*) FROM security_activity_log WHERE event_type='ALERT_EMAIL_SENT' AND created_at >= CURDATE()")->fetchColumn(),
    'flags'=>(int)$pdo->query("SELECT COUNT(*) FROM security_flags WHERE flag_day=CURDATE()")->fetchColumn()
  ];
  echo json_encode(['summary'=>$summary,'updated_at'=>date(DATE_ATOM)], JSON_THROW_ON_ERROR);
} catch (Throwable $e) { error_log('FoodGuard security JSON endpoint failed: '.$e->getMessage()); http_response_code(503); echo json_encode(['error'=>'Security data unavailable']); }
