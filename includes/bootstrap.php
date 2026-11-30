<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Manila');

// Secrets must come from outside Apache's document root. FG_ENV_FILE may be set in Apache.
$externalEnv = getenv('FG_ENV_FILE') ?: dirname(__DIR__, 4) . DIRECTORY_SEPARATOR . 'foodguard_private' . DIRECTORY_SEPARATOR . '.env';
$envFile = realpath($externalEnv);
$documentRoot = realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));
if ($envFile === false || !is_file($envFile) || !is_readable($envFile)) {
    throw new RuntimeException('External environment configuration is unavailable.');
}
if ($documentRoot !== false) {
    $rootPrefix = rtrim(strtolower($documentRoot), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
    if (str_starts_with(strtolower($envFile), $rootPrefix)) {
        throw new RuntimeException('Environment configuration must be outside the web root.');
    }
}
$environment = parse_ini_file($envFile, false, INI_SCANNER_RAW);
if ($environment === false) throw new RuntimeException('Unable to load environment configuration.');
foreach ($environment as $name => $value) {
    if (getenv($name) === false) {
        putenv($name . '=' . $value);
        $_ENV[$name] = $value;
        $_SERVER[$name] = $value;
    }
}

// Load Composer dependencies (PHPMailer).
require_once dirname(__DIR__) . '/vendor/autoload.php';

// Load application configuration.
require_once __DIR__ . '/../config/config.php';


const IT107_USERNAME_MIN = 6;
const IT107_USERNAME_MAX = 20;
const IT107_PASSWORD_MIN = 8;
const IT107_PASSWORD_MAX = 64;
const IT107_NAME_MAX = 50;

const IT107_SECURITY_QUESTIONS = [
    1 => 'What was the name of your first pet?',
    2 => 'Who was your best friend in elementary school?',
    3 => 'Who was your favorite teacher in high school?',
    4 => 'What is your mother\'s maiden first name?',
    5 => 'What street did you live on in Grade 1?',
    6 => 'What was the first song you learned by heart?',
    7 => 'What was the name of your elementary school?',
    8 => 'What dish did you cook for the first time?',
];

const IT107_FAILED_LOGINS_FOR_FORGOT_PASSWORD = 2;
const IT107_LOGIN_LOCKOUT_THRESHOLD = 5;
const IT107_LOGIN_LOCKOUT_SECONDS = 60;
const IT107_OTP_EXPIRY_SECONDS = 300;
const IT107_CAPTCHA_EXPIRY_SECONDS = 300;
const IT107_IDLE_TIMEOUT_SECONDS = 900;
const IT107_IP_BLOCK_THRESHOLD = 10;
const IT107_IP_BLOCK_WINDOW_SECONDS = 600;

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
    ]);
    session_start();
}

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
if (!empty($_SESSION['user'])) { header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0'); header('Pragma: no-cache'); }
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' data: https://fonts.gstatic.com; script-src 'self'; img-src 'self' data: blob: https:; form-action 'self'; frame-ancestors 'none'");

if (isset($_SESSION['user'], $_SESSION['last_activity']) && time() - (int) $_SESSION['last_activity'] > IT107_IDLE_TIMEOUT_SECONDS) {
    $_SESSION = [];
    session_regenerate_id(true);
    flash('Your session expired due to inactivity. Please sign in again.', 'error');
    redirect('login');
}
$_SESSION['last_activity'] = time();

function db(): PDO
{
    static $pdo;
    if (!$pdo instanceof PDO) {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
        $pdo->exec("SET time_zone = '+08:00'");
    }
    return $pdo;
}

function h(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function normalized_answer(string $answer): string
{
    return mb_strtolower(trim($answer), 'UTF-8');
}

function password_strength(string $password): string
{
    $classes = 0;
    $classes += preg_match('/[a-z]/', $password) === 1 ? 1 : 0;
    $classes += preg_match('/[A-Z]/', $password) === 1 ? 1 : 0;
    $classes += preg_match('/[0-9]/', $password) === 1 ? 1 : 0;
    $classes += preg_match('/[^A-Za-z0-9]/', $password) === 1 ? 1 : 0;
    if (mb_strlen($password, 'UTF-8') < IT107_PASSWORD_MIN || $classes < 2) {
        return 'Weak';
    }
    return $classes >= 3 && mb_strlen($password, 'UTF-8') >= 12 ? 'Strong' : 'Medium';
}

function hash_user_password(string $password): string
{
    if (!defined('PASSWORD_ARGON2ID')) {
        throw new RuntimeException('Argon2id password hashing is unavailable. Contact the site administrator.');
    }

    $hash = password_hash($password, constant('PASSWORD_ARGON2ID'));
    if ($hash === false) {
        throw new RuntimeException('The password could not be securely stored. Contact the site administrator.');
    }
    return $hash;
}

function is_legacy_bcrypt_hash(string $hash): bool
{
    $info = password_get_info($hash);
    return ($info['algoName'] ?? '') === 'bcrypt';
}

function validate_it107_name(string $value, string $label, bool $required = true): string
{
    $value = trim($value);
    if ($value === '' && !$required) {
        return '';
    }
    if ($value === '') {
        throw new RuntimeException($label . ' is required.');
    }
    if (mb_strlen($value) > IT107_NAME_MAX) {
        throw new RuntimeException($label . ' must be 50 characters or fewer.');
    }
    if (preg_match('/\d/u', $value)) {
        throw new RuntimeException('Numbers are not allowed in ' . $label . '.');
    }
    if (preg_match('/[^A-Za-zÀ-ÖØ-öø-ÿ ]/u', $value)) {
        throw new RuntimeException('Special characters are not allowed in ' . $label . '.');
    }
    if (preg_match('/ {2,}/', $value)) {
        throw new RuntimeException('Double space is not allowed in ' . $label . '.');
    }
    if (preg_match('/(.)\1\1/iu', $value)) {
        throw new RuntimeException('Three consecutive identical letters are not allowed in ' . $label . '.');
    }
    if ($value === mb_strtoupper($value, 'UTF-8')) {
        throw new RuntimeException('Do not use all capital letters.');
    }
    if (!preg_match('/^[A-ZÀ-ÖØ-Þ][a-zà-öø-ÿ]*(?: [A-ZÀ-ÖØ-Þ][a-zà-öø-ÿ]*)*$/u', $value)) {
        throw new RuntimeException('First letter of each word in ' . $label . ' must be capital.');
    }
    if (mb_strlen($value) < 2) {
        throw new RuntimeException($label . ' must be at least 2 characters.');
    }
    return $value;
}

function validate_it107_address(string $value, string $label, string $pattern, int $minLength, int $maxLength, bool $titleCase = false): string
{
    $value = trim($value);
    if ($value === '') {
        throw new RuntimeException($label . ' is required.');
    }
    $length = mb_strlen($value);
    if ($length < $minLength || $length > $maxLength) {
        throw new RuntimeException($label . ' must be between ' . $minLength . ' and ' . $maxLength . ' characters.');
    }
    if (preg_match('/ {2,}/', $value)) {
        throw new RuntimeException('Double space is not allowed in ' . $label . '.');
    }
    if (!preg_match($pattern, $value)) {
        throw new RuntimeException($label . ' contains invalid characters or formatting.');
    }
    if ($titleCase && !preg_match('/^\p{Lu}\p{Ll}*(?: \p{Lu}\p{Ll}*)*$/uD', $value)) {
        throw new RuntimeException($label . ' must use Title Case.');
    }
    return $value;
}

function food_allergy_encryption_key(): string
{
    $encodedKey = getenv('FG_ALLERGY_ENCRYPTION_KEY');
    $key = is_string($encodedKey) ? base64_decode($encodedKey, true) : false;
    if ($key === false || strlen($key) !== 32) {
        throw new RuntimeException('Food allergy encryption is not configured correctly. Contact the site administrator.');
    }
    return $key;
}

function encrypt_food_allergies(string $plaintext): array
{
    if ($plaintext === '') {
        return [null, null, null];
    }
    if (!function_exists('openssl_encrypt')) {
        throw new RuntimeException('Food allergy encryption is unavailable. Contact the site administrator.');
    }

    $iv = random_bytes(12);
    $tag = '';
    $ciphertext = openssl_encrypt(
        $plaintext,
        'aes-256-gcm',
        food_allergy_encryption_key(),
        OPENSSL_RAW_DATA,
        $iv,
        $tag,
        '',
        16
    );
    if ($ciphertext === false || strlen($tag) !== 16) {
        throw new RuntimeException('Food allergy information could not be encrypted. Contact the site administrator.');
    }
    return [$ciphertext, $iv, $tag];
}

function decrypt_food_allergies(?string $ciphertext, ?string $iv, ?string $tag): string
{
    if ($ciphertext === null && $iv === null && $tag === null) {
        return '';
    }
    if ($ciphertext === null || $iv === null || strlen($iv) !== 12 || $tag === null || strlen($tag) !== 16
        || !function_exists('openssl_decrypt')) {
        throw new RuntimeException('Saved allergy information could not be decrypted. Contact the site administrator.');
    }

    $plaintext = openssl_decrypt(
        $ciphertext,
        'aes-256-gcm',
        food_allergy_encryption_key(),
        OPENSSL_RAW_DATA,
        $iv,
        $tag
    );
    if ($plaintext === false) {
        throw new RuntimeException('Saved allergy information could not be decrypted. Contact the site administrator.');
    }
    return $plaintext;
}

function user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): void
{
    if (!user()) {
        flash('Please sign in to continue.', 'error');
        redirect('login');
    }
}

function require_admin(): void
{
    require_login();
    if (user()['role'] !== 'admin') {
        record_security_event('ADMIN_ACCESS_DENIED', user()['username'] ?? null, (int)(user()['id'] ?? 0), 'Non-admin attempted to open an admin-only route.');
        http_response_code(403);
        exit('Access denied');
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}

function verify_csrf(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
        && !hash_equals((string) ($_SESSION['csrf'] ?? ''), (string) ($_POST['csrf'] ?? ''))) {
        try { record_security_event('CSRF_REJECTED', null, user()['id'] ?? null, 'POST request rejected because the CSRF token was missing or invalid.'); } catch (Throwable $e) { error_log('FoodGuard could not log a CSRF rejection.'); }
        http_response_code(403);
        exit('Your session token expired. Refresh the page and try again.');
    }
}

function issue_registration_captcha(): string
{
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $answer = '';
    $lastIndex = strlen($alphabet) - 1;

    for ($i = 0; $i < 6; $i++) {
        $answer .= $alphabet[random_int(0, $lastIndex)];
    }

    $_SESSION['registration_captcha'] = [
        'answer' => $answer,
        'issued_at' => time(),
    ];

    return $answer;
}

function consume_registration_captcha(mixed $submitted): bool
{
    $challenge = $_SESSION['registration_captcha'] ?? null;
    unset($_SESSION['registration_captcha']);

    if (!is_array($challenge)
        || !isset($challenge['answer'], $challenge['issued_at'])
        || !is_string($challenge['answer'])
        || !is_int($challenge['issued_at'])
        || !is_string($submitted)) {
        return false;
    }

    $age = time() - $challenge['issued_at'];
    if ($age < 0 || $age >= IT107_CAPTCHA_EXPIRY_SECONDS) {
        return false;
    }

    $answer = strtoupper(trim($submitted));
    if (!preg_match('/^[A-HJ-NP-Z2-9]{6}$/D', $answer)) {
        return false;
    }

    return hash_equals($challenge['answer'], $answer);
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'][] = ['message' => $message, 'type' => $type];
}

function redirect(string $page): never
{
    header('Location: index.php?page=' . rawurlencode($page));
    exit;
}

function upload_image(string $field, bool $required = false): ?string
{
    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        if ($required) {
            throw new RuntimeException('Please choose an image to upload.');
        }
        return null;
    }
    $file = $_FILES[$field];
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('The image could not be uploaded. Please try again.');
    }
    if ($file['size'] < 1 || $file['size'] > MAX_UPLOAD_BYTES) {
        throw new RuntimeException('Choose an image smaller than 5 MB.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($extensions[$mime]) || @getimagesize($file['tmp_name']) === false) {
        throw new RuntimeException('Use a valid JPG, PNG, or WEBP image.');
    }
    if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0750, true) && !is_dir(UPLOAD_DIR)) {
        throw new RuntimeException('Image storage is unavailable.');
    }
    $name = bin2hex(random_bytes(20)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $name)) {
        throw new RuntimeException('The image could not be saved.');
    }
    return 'uploads/' . $name;
}

function delete_uploaded_image(?string $path): void
{
    if (!$path || !preg_match('~^uploads/[a-f0-9]{40}\.(?:jpg|png|webp)$~D', $path)) {
        return;
    }
    $file = __DIR__ . '/../' . $path;
    if (is_file($file) && !unlink($file)) {
        error_log('FoodGuard could not remove uploaded image: ' . $path);
    }
}




function send_security_alert_email(string $recipient, string $username, int $failureCount): void
{
    $tier = $failureCount >= 9 ? 3 : ($failureCount >= 6 ? 2 : 1);
    $host = getenv('FG_SMTP_HOST') ?: '';
    $smtpUser = getenv('FG_SMTP_USER') ?: '';
    $smtpPass = getenv('FG_SMTP_PASS') ?: '';
    $from = getenv('FG_SMTP_FROM') ?: $smtpUser;
    if ($host === '' || $smtpUser === '' || $smtpPass === '' || $from === '') throw new RuntimeException('SMTP is not configured.');
    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
    $mail->isSMTP(); $mail->Host=$host; $mail->SMTPAuth=true; $mail->Username=$smtpUser; $mail->Password=$smtpPass;
    $mail->SMTPSecure=\PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS; $mail->Port=(int)(getenv('FG_SMTP_PORT') ?: 587); $mail->CharSet='UTF-8';
    $mail->setFrom($from, getenv('FG_SMTP_FROM_NAME') ?: APP_NAME); $mail->addAddress($recipient);
    $mail->Subject = APP_NAME . ' — Failed sign-in attempts on your account';
    $time = (new DateTimeImmutable('now', new DateTimeZone('Asia/Manila')))->format('M j, Y g:i:s A') . ' PHT';
    $ip = client_ip(); $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown browser');
    $recoveryUrl = rtrim(getenv('FG_APP_URL') ?: 'http://localhost/FoodGuard_Security', '/') . '/index.php?page=forgot-password';
    $mail->Body = '<p>Several failed sign-in attempts were recorded for account <strong>' . h($username) . '</strong>.</p><ul><li>Failed attempts: ' . $failureCount . '</li><li>Lockout tier: ' . $tier . '</li><li>Time: ' . h($time) . '</li><li>IP address: ' . h($ip) . '</li><li>Browser/device: ' . h($ua) . '</li></ul><p>If this was not you, <a href="' . h($recoveryUrl) . '">reset your password now</a>.</p>';
    $mail->AltBody = "Failed sign-in attempts for {$username}. Attempts: {$failureCount}. Tier: {$tier}. Time: {$time}. IP: {$ip}. Browser: {$ua}. If this was not you, reset your password.";
    $mail->send();
}

function send_password_changed_notice(string $recipient, string $username): void
{
    $host = getenv('FG_SMTP_HOST') ?: ''; $smtpUser = getenv('FG_SMTP_USER') ?: ''; $smtpPass = getenv('FG_SMTP_PASS') ?: ''; $from = getenv('FG_SMTP_FROM') ?: $smtpUser;
    if ($host === '' || $smtpUser === '' || $smtpPass === '' || $from === '') throw new RuntimeException('SMTP is not configured.');
    $mail = new \PHPMailer\PHPMailer\PHPMailer(true); $mail->isSMTP(); $mail->Host=$host; $mail->SMTPAuth=true; $mail->Username=$smtpUser; $mail->Password=$smtpPass;
    $mail->SMTPSecure=\PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS; $mail->Port=(int)(getenv('FG_SMTP_PORT') ?: 587); $mail->CharSet='UTF-8';
    $mail->setFrom($from, getenv('FG_SMTP_FROM_NAME') ?: APP_NAME); $mail->addAddress($recipient); $mail->Subject=APP_NAME . ' — Your password was changed';
    $mail->Body='<p>The password for account <strong>' . h($username) . '</strong> was changed successfully.</p><p>If you did not make this change, contact the FoodGuard administrator immediately.</p>';
    $mail->AltBody='The password for your FoodGuard account was changed successfully. If you did not make this change, contact the administrator.'; $mail->send();
}

function issue_auth_otp(int $userId, string $purpose): string
{
    if (!in_array($purpose, ['register', 'login', 'reset'], true)) {
        throw new InvalidArgumentException('Invalid OTP purpose.');
    }
    $pdo = db();
    $recent = $pdo->prepare('SELECT COUNT(*) AS sent_count, MAX(created_at) AS last_sent FROM auth_otps WHERE user_id=? AND purpose=? AND created_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)');
    $recent->execute([$userId, $purpose]);
    $usage = $recent->fetch();
    if (!empty($usage['last_sent']) && (time() - strtotime((string)$usage['last_sent'])) < 60) {
        throw new RuntimeException('Please wait 60 seconds before requesting another OTP.');
    }
    if ((int)($usage['sent_count'] ?? 0) >= 4) {
        throw new RuntimeException('You have reached the OTP resend limit. Try again after 15 minutes.');
    }
    $pdo->prepare('UPDATE auth_otps SET consumed_at=NOW() WHERE user_id=? AND purpose=? AND consumed_at IS NULL')->execute([$userId, $purpose]);
    $code = (string) random_int(100000, 999999);
    $hash = password_hash($code, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare('INSERT INTO auth_otps(user_id,purpose,otp_hash,expires_at,attempt_count,resend_count,last_sent_at) VALUES(?,?,?,?,0,?,NOW())');
    $stmt->execute([$userId, $purpose, $hash, date('Y-m-d H:i:s', time() + IT107_OTP_EXPIRY_SECONDS), max(0, (int)($usage['sent_count'] ?? 0))]);
    return $code;
}

function send_auth_otp_email(string $recipient, string $code, string $purpose): void
{
    $host = getenv('FG_SMTP_HOST') ?: '';
    $username = getenv('FG_SMTP_USER') ?: '';
    $password = getenv('FG_SMTP_PASS') ?: '';
    $from = getenv('FG_SMTP_FROM') ?: $username;
    $fromName = getenv('FG_SMTP_FROM_NAME') ?: APP_NAME;
    $port = (int)(getenv('FG_SMTP_PORT') ?: 587);
    if ($host === '' || $username === '' || $password === '' || $from === '') {
        throw new RuntimeException('Email delivery is not configured. Set the SMTP settings in your private environment file.');
    }
    $purposeText = match ($purpose) {
        'register' => 'Verify your account',
        'login' => 'Your log-in code',
        'reset' => 'Password reset code',
        default => 'Your verification code',
    };
    $expiry = (new DateTimeImmutable('now', new DateTimeZone('Asia/Manila')))->modify('+' . IT107_OTP_EXPIRY_SECONDS . ' seconds')->format('M j, Y g:i:s A') . ' PHT';
    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = $host;
    $mail->SMTPAuth = true;
    $mail->Username = $username;
    $mail->Password = $password;
    $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = $port;
    $mail->CharSet = 'UTF-8';
    $mail->setFrom($from, $fromName);
    $mail->addAddress($recipient);
    $mail->isHTML(true);
    $mail->Subject = APP_NAME . ' — ' . $purposeText;
    $mail->Body = '<p>Your ' . h(APP_NAME) . ' verification code is:</p><p style="font-size:28px;font-weight:bold;letter-spacing:6px">' . h($code) . '</p><p>This code expires at ' . h($expiry) . '.</p><p>If you did not request this code, ignore this email and consider changing your password.</p>';
    $mail->AltBody = APP_NAME . ' — ' . $purposeText . "\nCode: " . $code . "\nExpires: " . $expiry . "\nIf you did not request this code, ignore this email and consider changing your password.";
    $mail->send();
}

function record_otp_sent(int $userId, string $purpose): void
{
    $stmt = db()->prepare('SELECT username FROM users WHERE id=?');
    $stmt->execute([$userId]);
    record_security_event('OTP_SENT', (string)($stmt->fetchColumn() ?: ''), $userId, 'OTP purpose=' . $purpose . ' emailed.');
}

function verify_auth_otp(int $userId, string $purpose, string $submitted): bool
{
    $pdo = db();
    $stmt = $pdo->prepare('SELECT id,otp_hash,expires_at,attempt_count FROM auth_otps WHERE user_id=? AND purpose=? AND consumed_at IS NULL ORDER BY id DESC LIMIT 1 FOR UPDATE');
    $stmt->execute([$userId, $purpose]);
    $otp = $stmt->fetch();
    if (!$otp || (int)$otp['attempt_count'] >= 3 || strtotime((string)$otp['expires_at']) < time()) {
        if ($otp) $pdo->prepare('UPDATE auth_otps SET consumed_at=NOW() WHERE id=?')->execute([(int)$otp['id']]);
        return false;
    }
    if (!preg_match('/^\d{6}$/D', $submitted) || !password_verify($submitted, $otp['otp_hash'])) {
        $attempts = (int)$otp['attempt_count'] + 1;
        $pdo->prepare('UPDATE auth_otps SET attempt_count=?, consumed_at=IF(? >= 3,NOW(),NULL) WHERE id=?')->execute([$attempts, $attempts, (int)$otp['id']]);
        return false;
    }
    $pdo->prepare('UPDATE auth_otps SET consumed_at=NOW() WHERE id=?')->execute([(int)$otp['id']]);
    return true;
}

function foodguard_ml_predict(string $relativeImagePath): array
{
    $absolutePath = dirname(__DIR__) . '/' . ltrim($relativeImagePath, '/\\');
    if (!is_file($absolutePath) || !function_exists('curl_init')) {
        throw new RuntimeException('The image prediction service is unavailable. Please contact the administrator.');
    }
    $mime = mime_content_type($absolutePath) ?: '';
    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
        throw new RuntimeException('Upload a valid JPG, PNG, or WEBP food image.');
    }
    $ch = curl_init('http://127.0.0.1:8002/predict');
    $file = new CURLFile($absolutePath, $mime, basename($absolutePath));
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => ['file' => $file],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 20,
    ]);
    $response = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    if ($response === false) {
        error_log('FoodGuard ML request failed: ' . $error);
        throw new RuntimeException('The AI service is not running. Start the FoodGuard ML API and try again.');
    }
    $data = json_decode($response, true);
    if ($status !== 200 || !is_array($data) || !isset($data['class'], $data['confidence'])) {
        $detail = is_array($data) ? ($data['detail'] ?? null) : null;
        $message = is_string($detail) && $detail !== '' ? $detail : 'Prediction could not be completed.';
        throw new RuntimeException($message);
    }
    if (!is_numeric($data['confidence']) || (float) $data['confidence'] < 0 || (float) $data['confidence'] > 100) {
        throw new RuntimeException('The AI service returned an invalid confidence score.');
    }
    if (!in_array($data['class'], ['Fresh', 'Near Expiry', 'Spoiled'], true)) {
        throw new RuntimeException('The AI service returned an unsupported classification.');
    }
    return $data;
}

function client_ip(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    if (!filter_var($ip, FILTER_VALIDATE_IP)) {
        $ip = '0.0.0.0';
    }
    return $ip;
}

function ip_to_binary(string $ip): string
{
    return inet_pton($ip) ?: str_repeat("\0", 16);
}

function acquire_login_ip_lock(string $ip): string
{
    $lockName = 'fgip:' . bin2hex(substr(hash('sha256', ip_to_binary($ip), true), 0, 29));
    $stmt = db()->prepare('SELECT GET_LOCK(?, 10)');
    $stmt->execute([$lockName]);
    if ((int) $stmt->fetchColumn() !== 1) {
        throw new RuntimeException('Login is temporarily busy. Please try again.');
    }
    return $lockName;
}

function release_login_ip_lock(string $lockName): void
{
    $stmt = db()->prepare('SELECT RELEASE_LOCK(?)');
    $stmt->execute([$lockName]);
    if ((int) $stmt->fetchColumn() !== 1) {
        error_log('FoodGuard could not release a login IP lock.');
    }
}

function is_ip_blocked(string $ip): array
{
    $ipBin = ip_to_binary($ip);
    $stmt = db()->prepare('
        SELECT id, failure_count, blocked_until, reason
        FROM ip_blocks
        WHERE ip_address = ? AND blocked_until > CURRENT_TIMESTAMP
        ORDER BY blocked_until DESC
        LIMIT 1
    ');
    $stmt->execute([$ipBin]);
    $row = $stmt->fetch();

    if (!$row) {
        return ['blocked' => false, 'blocked_until' => null, 'reason' => '', 'failure_count' => 0];
    }

    return [
        'blocked' => true,
        'blocked_until' => $row['blocked_until'],
        'reason' => $row['reason'],
        'failure_count' => (int) $row['failure_count'],
    ];
}

function record_ip_failure(string $ip, ?string $usernameTyped, ?int $userId, string $details): int
{
    $pdo = db();
    if (!$pdo->inTransaction()) {
        throw new LogicException('IP failures must be recorded in the login transaction.');
    }

    $ipBin = ip_to_binary($ip);
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';

    $logStmt = $pdo->prepare('
        INSERT INTO security_activity_log(event_type, username_typed, user_id, ip_address, user_agent, details)
        VALUES(?, ?, ?, ?, ?, ?)
    ');
    $logStmt->execute(['LOGIN_FAILED', $usernameTyped, $userId, $ipBin, $userAgent, $details]);

    $countStmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM security_activity_log
        WHERE ip_address = ? AND event_type = 'LOGIN_FAILED'
          AND created_at >= DATE_SUB(CURRENT_TIMESTAMP, INTERVAL " . IT107_IP_BLOCK_WINDOW_SECONDS . " SECOND)
    ");
    $countStmt->execute([$ipBin]);
    $failureCount = (int) $countStmt->fetchColumn();

    $blocked = $failureCount >= IT107_IP_BLOCK_THRESHOLD;
    $reason = $blocked
        ? 'IP blocked: ' . IT107_IP_BLOCK_THRESHOLD . ' failures within ' . (IT107_IP_BLOCK_WINDOW_SECONDS / 60) . ' minutes'
        : 'Failed login attempts within the rolling window.';
    $windowSeconds = IT107_IP_BLOCK_WINDOW_SECONDS;

    $rowStmt = $pdo->prepare('
        SELECT id
        FROM ip_blocks
        WHERE ip_address = ?
        ORDER BY id DESC
        LIMIT 1
        FOR UPDATE
    ');
    $rowStmt->execute([$ipBin]);
    $row = $rowStmt->fetch();

    if ($row) {
        $updateStmt = $pdo->prepare("
            UPDATE ip_blocks
            SET failure_count = ?,
                window_started_at = DATE_SUB(CURRENT_TIMESTAMP, INTERVAL {$windowSeconds} SECOND),
                blocked_until = IF(?, DATE_ADD(CURRENT_TIMESTAMP, INTERVAL {$windowSeconds} SECOND), NULL),
                reason = ?,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = ?
        ");
        $updateStmt->execute([$failureCount, $blocked ? 1 : 0, $reason, (int) $row['id']]);
    } else {
        $insertStmt = $pdo->prepare("
            INSERT INTO ip_blocks(ip_address, window_started_at, failure_count, blocked_until, reason)
            VALUES(
                ?,
                DATE_SUB(CURRENT_TIMESTAMP, INTERVAL {$windowSeconds} SECOND),
                ?,
                IF(?, DATE_ADD(CURRENT_TIMESTAMP, INTERVAL {$windowSeconds} SECOND), NULL),
                ?
            )
        ");
        $insertStmt->execute([$ipBin, $failureCount, $blocked ? 1 : 0, $reason]);
    }

    if ($blocked && $failureCount === IT107_IP_BLOCK_THRESHOLD) {
        $event = $pdo->prepare('INSERT INTO security_activity_log(event_type,username_typed,user_id,ip_address,user_agent,details) VALUES(?,?,?,?,?,?)');
        $event->execute(['IP_BLOCKED', $usernameTyped, $userId, $ipBin, $userAgent, 'IP reached the failed-login threshold.']);
    }
    return $failureCount;
}

function record_security_event(string $eventType, ?string $usernameTyped, ?int $userId, string $details = ''): void
{
    $ipBin = ip_to_binary(client_ip());
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';

    $stmt = db()->prepare('
        INSERT INTO security_activity_log(event_type, username_typed, user_id, ip_address, user_agent, details)
        VALUES(?, ?, ?, ?, ?, ?)
    ');
    $stmt->execute([$eventType, $usernameTyped, $userId, $ipBin, $userAgent, $details]);
}

function check_login_lockout(array $user): array
{
    $now = new DateTimeImmutable();

    if (!empty($user['lockout_until']) && new DateTimeImmutable($user['lockout_until']) > $now) {
        $lockoutUntil = new DateTimeImmutable($user['lockout_until']);
        $remaining = max(1, $lockoutUntil->getTimestamp() - $now->getTimestamp());
        return [
            'locked' => true,
            'remaining_seconds' => $remaining,
            'message' => 'Your account is temporarily locked. Please try again in ' . $remaining . ' seconds.',
        ];
    }

    return ['locked' => false, 'remaining_seconds' => 0, 'message' => ''];
}

function apply_login_failure(array $user): array
{
    if (empty($user['id'])) {
        return ['new_count' => 0, 'lockout_until' => null, 'reason' => ''];
    }

    $pdo = db();
    $ownsTransaction = !$pdo->inTransaction();
    if ($ownsTransaction) {
        $pdo->beginTransaction();
    }

    try {
        $select = $pdo->prepare('SELECT login_failure_count, lockout_until FROM users WHERE id = ? FOR UPDATE');
        $select->execute([(int) $user['id']]);
        $current = $select->fetch();
        if (!$current) {
            if ($ownsTransaction) {
                $pdo->commit();
            }
            return ['new_count' => 0, 'lockout_until' => null, 'reason' => ''];
        }

        $now = new DateTimeImmutable();
        if (!empty($current['lockout_until']) && new DateTimeImmutable($current['lockout_until']) > $now) {
            if ($ownsTransaction) {
                $pdo->commit();
            }
            return [
                'new_count' => (int) $current['login_failure_count'],
                'lockout_until' => $current['lockout_until'],
                'reason' => 'Account remains locked.',
            ];
        }

        // A completed lockout starts a fresh consecutive-failure sequence.
        $previousCount = !empty($current['lockout_until']) ? 0 : (int) $current['login_failure_count'];
        $newCount = $previousCount + 1;
        $lockoutUntil = null;
        $reason = '';
        if ($newCount === IT107_LOGIN_LOCKOUT_THRESHOLD) {
            $lockoutUntil = $now->modify('+' . IT107_LOGIN_LOCKOUT_SECONDS . ' seconds')->format('Y-m-d H:i:s');
            $reason = 'Account locked: ' . IT107_LOGIN_LOCKOUT_THRESHOLD . ' consecutive failed login attempts.';
        }

        $update = $pdo->prepare('
            UPDATE users
            SET login_failure_count = ?, last_login_failure_at = CURRENT_TIMESTAMP, lockout_until = ?
            WHERE id = ?
        ');
        $update->execute([$newCount, $lockoutUntil, (int) $user['id']]);
        if ($newCount === IT107_LOGIN_LOCKOUT_THRESHOLD) {
            record_security_event('ACCOUNT_LOCKED', null, (int)$user['id'], 'Account locked after 5 consecutive failed login attempts for 60 seconds.');
        }
        if ($ownsTransaction) {
            $pdo->commit();
        }
        return ['new_count' => $newCount, 'lockout_until' => $lockoutUntil, 'reason' => $reason];
    } catch (Throwable $e) {
        if ($ownsTransaction && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function reset_login_failure(int $userId): void
{
    $stmt = db()->prepare('
        UPDATE users
        SET login_failure_count = 0, last_login_failure_at = NULL, lockout_until = NULL
        WHERE id = ?
    ');
    $stmt->execute([$userId]);
}

function is_valid_security_question(int $questionNumber): bool
{
    return isset(IT107_SECURITY_QUESTIONS[$questionNumber]);
}

function validate_security_question_ids(mixed $questionIds): array
{
    if (!is_array($questionIds) || array_keys($questionIds) !== [0, 1, 2]) {
        return ['Please select exactly 3 security questions.'];
    }

    $seen = [];
    foreach ($questionIds as $questionId) {
        if (!is_string($questionId) || !array_key_exists($questionId, IT107_SECURITY_QUESTIONS)) {
            return ['Invalid security question selected.'];
        }

        $questionNumber = (int) $questionId;
        if (isset($seen[$questionNumber])) {
            return ['Each security question may only be selected once.'];
        }
        $seen[$questionNumber] = true;
    }

    return [];
}

function validate_security_selections(array $selections): array
{
    $errors = [];

    if (!is_array($selections) || count($selections) !== 3) {
        $errors[] = 'Please select exactly 3 security questions.';
        return $errors;
    }

    $questionNumbers = [];
    foreach ($selections as $qNum => $answer) {
        $qNum = (int) $qNum;
        if (!is_valid_security_question($qNum)) {
            $errors[] = 'Invalid security question selected.';
            continue;
        }
        if (in_array($qNum, $questionNumbers, true)) {
            $errors[] = 'Each security question may only be selected once.';
            continue;
        }
        $questionNumbers[] = $qNum;

        $answer = trim((string)$answer);
        if ($answer === '') {
            $errors[] = 'Please provide an answer for all selected security questions.';
        } elseif (mb_strlen($answer, 'UTF-8') < 2 || mb_strlen($answer, 'UTF-8') > 50) {
            $errors[] = 'Security answers must be 2–50 characters.';
        } elseif (!preg_match('/^[\p{L} ]+$/uD', $answer)) {
            $errors[] = 'Security answers may contain only letters and spaces.';
        } elseif (preg_match('/ {2,}/', $answer)) {
            $errors[] = 'Double space is not allowed in security answers.';
        }
    }

    return $errors;
}

function current_page(): string
{
    return (string) ($_GET['page'] ?? 'home');
}

function is_admin_page(string $page): bool
{
    return str_starts_with($page, 'admin');
}

verify_csrf();
