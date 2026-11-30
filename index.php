<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/dataset_library.php';

$pageTitles = [
    'home' => 'Fresh food, safer choices',
    'about' => 'About FoodGuard',
    'privacy' => 'Privacy Policy',
    'login' => 'Welcome back',
    'register' => 'Create account',
    'forgot-password' => 'Password recovery',
    'verify-otp' => 'Email verification',
    'change-password' => 'Change password',
    'dashboard' => 'Dashboard',
    'home' => 'FoodGuard Home',
    'checker' => 'Food freshness checker',
    'library' => 'Food library',
    'safety' => 'Food safety information',
    'community' => 'Community food safety',
    'alerts' => 'Food safety alerts',
    'history' => 'Scan history',
    'profile' => 'My profile',
    'admin' => 'FoodGuard: Machine Learning - Based Food Freshness Classification and Commumity Food Safety Information System',
    'admin-users' => 'User management',
    'admin-library' => 'Food library management',
    'admin-posts' => 'Community moderation',
    'admin-alerts' => 'Alerts management',
    'admin-reports' => 'Reports',
    'admin-security' => 'Security monitoring',
    'admin-settings' => 'Settings',
    'username-availability' => 'Username availability',
];
$routes = array_keys($pageTitles);
$page = current_page();
if ($page === 'logout') {
    $routes[] = 'logout';
}
if (!in_array($page, $routes, true)) {
    http_response_code(404);
    $page = 'home';
}
if ($page === 'username-availability') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        http_response_code(405);
        header('Allow: GET');
        echo json_encode(['available' => false, 'message' => 'Use the username field to check availability.']);
        exit;
    }
    $candidate = trim((string)($_GET['username'] ?? ''));
    if (!preg_match('/^[A-Za-z][A-Za-z0-9]{' . (IT107_USERNAME_MIN - 1) . ',' . (IT107_USERNAME_MAX - 1) . '}$/D', $candidate)) {
        echo json_encode(['available' => false, 'message' => 'Use a username that meets the length and character rules.']);
        exit;
    }
    $available = db()->prepare('SELECT 1 FROM users WHERE username=? LIMIT 1');
    $available->execute([$candidate]);
    $isAvailable = $available->fetchColumn() === false;
    echo json_encode(['available' => $isAvailable, 'message' => $isAvailable ? 'Username is available.' : 'This username is already registered.']);
    exit;
}
if (user() && in_array($page, ['login', 'register', 'forgot-password', 'verify-otp', 'change-password'], true)) {
    redirect('home');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['register'])) {
            if (!empty($_POST['website'] ?? '')) { redirect('home'); } // Honeypot: silently reject bots.
            $captchaAnswer = $_POST['captcha_answer'] ?? null;
            if (!consume_registration_captcha($captchaAnswer)) {
                $typedUsername = $_POST['username'] ?? null;
                record_security_event(
                    'CAPTCHA_FAILED',
                    is_string($typedUsername) ? $typedUsername : null,
                    null,
                    'Registration CAPTCHA rejected.'
                );
                throw new RuntimeException('CAPTCHA is incorrect or expired. Please try the new challenge.');
            }

            $idNumber = trim((string) ($_POST['id_number'] ?? ''));
            $firstName = validate_it107_name((string) ($_POST['first_name'] ?? ''), 'First Name');
            $middleName = validate_it107_name((string) ($_POST['middle_name'] ?? ''), 'Middle Name', false);
            $familyName = validate_it107_name((string) ($_POST['family_name'] ?? ''), 'Family Name');
            $nameExtension = trim((string) ($_POST['name_extension'] ?? ''));
            $nameExtensionOther = trim((string) ($_POST['name_extension_other'] ?? ''));
            $birthdate = trim((string) ($_POST['birthdate'] ?? ''));
            $streetPattern = '/^[\p{L}\p{N} ]+$/uD';
            $placePattern = '/^[\p{L} ]+$/uD';
            $purokStreet = validate_it107_address((string) ($_POST['purok_street'] ?? ''), 'Purok / Street', $streetPattern, 3, 50);
            $barangay = validate_it107_address((string) ($_POST['barangay'] ?? ''), 'Barangay', $placePattern, 2, 50, true);
            $municipalityCity = validate_it107_address((string) ($_POST['municipality_city'] ?? ''), 'Municipality / City', $placePattern, 2, 50, true);
            $province = validate_it107_address((string) ($_POST['province'] ?? ''), 'Province', $placePattern, 2, 50, true);
            $country = validate_it107_address((string) ($_POST['country'] ?? ''), 'Country', $placePattern, 2, 80, true);
            $zipCode = trim((string) ($_POST['zip_code'] ?? ''));
            $username = trim((string) ($_POST['username'] ?? ''));
            $email = strtolower(trim((string) ($_POST['email'] ?? '')));
            $password = (string) ($_POST['password'] ?? '');
            $confirmPassword = (string) ($_POST['confirm_password'] ?? '');
            $userCategory = (string) ($_POST['user_category'] ?? '');
            $mobileNumber = (string) ($_POST['mobile_number'] ?? '');
            $foodEstablishmentName = (string) ($_POST['food_establishment_name'] ?? '');
            $knownFoodAllergies = (string) ($_POST['known_food_allergies'] ?? '');
            $userCategories = ['Consumer', 'Food Vendor', 'Food Handler'];

            if (!preg_match('/^\d{4}-\d{4}$/D', $idNumber)) {
                throw new RuntimeException('ID Number must follow the format xxxx-xxxx.');
            }
            if (!preg_match('/^\d{4}$/D', $zipCode)) {
                throw new RuntimeException('ZIP Code must be exactly 4 digits.');
            }
            if ($nameExtension === 'Other') {
                if (!preg_match('/^(?:I|II|III|IV|IX|X)$/D', $nameExtensionOther)) {
                    throw new RuntimeException('Name Extension Other must be I, II, III, IV, IX, or X.');
                }
                $nameExtension = $nameExtensionOther;
            } elseif (!in_array($nameExtension, ['', 'Jr.', 'Sr.'], true)) {
                throw new RuntimeException('Please select a valid name extension.');
            }
            $birthdateObject = DateTimeImmutable::createFromFormat('!Y-m-d', $birthdate);
            $birthdateErrors = DateTimeImmutable::getLastErrors();
            if (!$birthdateObject || ($birthdateErrors !== false && ($birthdateErrors['warning_count'] || $birthdateErrors['error_count']))) {
                throw new RuntimeException('Please enter a valid birthdate.');
            }
            if ($birthdateObject > new DateTimeImmutable('today')) {
                throw new RuntimeException('Birthdate cannot be in the future.');
            }
            $age = $birthdateObject->diff(new DateTimeImmutable('today'))->y;
            if ($age < 18) {
                throw new RuntimeException('You must be at least 18 years old to register.');
            }
            if (!preg_match('/^[A-Za-z][A-Za-z0-9]{5,19}$/D', $username)) {
                throw new RuntimeException('Username must start with a letter and be 6–20 letters and digits.');
            }
            if (strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL) || preg_match('/\s/', $email)) {
                throw new RuntimeException('Please enter a valid email address with no spaces and at most 100 characters.');
            }
            $passwordLength = mb_strlen($password, 'UTF-8');
            if ($passwordLength < IT107_PASSWORD_MIN || $passwordLength > IT107_PASSWORD_MAX) {
                throw new RuntimeException('Password must be 8–64 characters.');
            }
            if ($password !== $confirmPassword) {
                throw new RuntimeException('Passwords do not match.');
            }
            if (password_strength($password) === 'Weak') {
                throw new RuntimeException('Password is too weak. Use at least two character types, including letters and numbers or symbols.');
            }
            $selectedQuestions = $_POST['security_questions'] ?? null;
            $questionIdErrors = validate_security_question_ids($selectedQuestions);
            if ($questionIdErrors) {
                throw new RuntimeException(implode(' ', $questionIdErrors));
            }
            $securitySelections = [];
            foreach ($selectedQuestions as $qNum) {
                $questionNumber = (int) $qNum;
                $answerField = 'security_answer_' . $questionNumber;
                $answer = $_POST[$answerField] ?? null;
                if (!is_string($answer)) {
                    throw new RuntimeException('Please provide an answer for all selected security questions.');
                }
                $securitySelections[$questionNumber] = trim($answer);
            }
            $securityErrors = validate_security_selections($securitySelections);
            if ($securityErrors) {
                throw new RuntimeException(implode(' ', $securityErrors));
            }
            if (!in_array($userCategory, $userCategories, true)) {
                throw new RuntimeException('Please select a valid user category.');
            }
            if (!preg_match('/^09[0-9]{9}$/D', $mobileNumber)) {
                throw new RuntimeException('Mobile Number must be 11 digits and start with 09.');
            }
            if ($userCategory !== 'Consumer' && trim($foodEstablishmentName) === '') {
                throw new RuntimeException('Please enter your food establishment or organization name.');
            }
            if (mb_strlen($foodEstablishmentName) > 100) {
                throw new RuntimeException('Food Establishment Name must be 100 characters or fewer.');
            }
            if ($foodEstablishmentName !== '' && !preg_match('/^[\p{L}\p{N} .,\'&()\/#-]+$/uD', $foodEstablishmentName)) {
                throw new RuntimeException('Food Establishment Name contains invalid characters.');
            }
            if (mb_strlen($knownFoodAllergies) > 200
                || !preg_match('/^[\p{L} ,\-]*$/uD', $knownFoodAllergies)) {
                throw new RuntimeException('Known Food Allergies may contain only letters, spaces, commas, and hyphens (maximum 200 characters).');
            }
            $foodEstablishmentName = trim($foodEstablishmentName);
            $knownFoodAllergies = trim($knownFoodAllergies);

            if (empty($_POST['privacy'])) {
                throw new RuntimeException('You must agree to the Privacy Notice to register.');
            }
            $existing = db()->prepare('SELECT id,id_number,username,email FROM users WHERE id_number=? OR username=? OR email=? LIMIT 1');
            $existing->execute([$idNumber, $username, $email]);
            $existingRecord = $existing->fetch();
            if ($existingRecord) {
                if (($existingRecord['id_number'] ?? null) === $idNumber) {
                    throw new RuntimeException('This ID Number is already registered.');
                }
                if ($existingRecord['username'] === $username) {
                    throw new RuntimeException('This username is already registered.');
                }
                throw new RuntimeException('This email is already registered.');
            }
            $name = trim(implode(' ', array_filter([$firstName, $middleName, $familyName, $nameExtension])));
            [$allergiesCiphertext, $allergiesIv, $allergiesTag] = encrypt_food_allergies($knownFoodAllergies);
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare('INSERT INTO users(id_number,first_name,middle_name,family_name,name_extension,birthdate,purok_street,barangay,municipality_city,province,country,zip_code,full_name,username,email,password_hash,user_category,mobile_number,food_establishment_name,allergies_ciphertext,allergies_iv,allergies_tag,consent_at,account_status,email_verified_at) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
                $stmt->execute([
                    $idNumber, $firstName, $middleName === '' ? null : $middleName, $familyName,
                    $nameExtension === '' ? null : $nameExtension, $birthdate, $purokStreet, $barangay,
                    $municipalityCity, $province, $country, $zipCode, $name, $username, $email,
                    hash_user_password($password), $userCategory, $mobileNumber,
                    $foodEstablishmentName === '' ? null : $foodEstablishmentName, $allergiesCiphertext,
                    $allergiesIv, $allergiesTag, date('Y-m-d H:i:s'), 'pending', null,
                ]);
                $userId = (int) $pdo->lastInsertId();
                record_security_event('REGISTERED', $username, $userId, 'New account saved; pending email verification.');
                $answerStmt = $pdo->prepare('INSERT INTO user_security_answers(user_id,question_number,answer_hash) VALUES(?,?,?)');
                $securityErrors = validate_security_selections($securitySelections);
                if ($securityErrors) {
                    throw new RuntimeException(implode(' ', $securityErrors));
                }
                foreach ($securitySelections as $qNum => $answer) {
                    $answerStmt->execute([$userId, $qNum, password_hash(normalized_answer($answer), PASSWORD_DEFAULT)]);
                }
                $otpCode = issue_auth_otp($userId, 'register');
                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }
            $_SESSION['pending_otp'] = ['user_id' => $userId, 'purpose' => 'register'];
            try {
                send_auth_otp_email($email, $otpCode, 'register');
                record_otp_sent($userId, 'register');
                flash('Your account was created. Enter the 6-digit code sent to your email to activate it.');
            } catch (Throwable $mailError) {
                error_log('FoodGuard registration OTP email failed: ' . $mailError->getMessage());
                flash('Your account is pending email verification, but the OTP email could not be sent. Check SMTP settings, then use Resend OTP.', 'error');
            }
            redirect('verify-otp');
        }

        if (isset($_POST['login'])) {
            if (!consume_registration_captcha($_POST['captcha_answer'] ?? null)) {
                record_security_event('CAPTCHA_FAILED', is_string($_POST['identity'] ?? null) ? $_POST['identity'] : null, null, 'Login CAPTCHA rejected.');
                throw new RuntimeException('CAPTCHA is incorrect or expired. Please try the new challenge.');
            }
            $identity = trim((string) ($_POST['identity'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');
            $clientIp = client_ip();
            $ipLock = acquire_login_ip_lock($clientIp);
            $pdo = db();
            $authenticatedRecord = null;
            try {
                $pdo->beginTransaction();
                try {
                    $ipBlock = is_ip_blocked($clientIp);
                    if ($ipBlock['blocked']) {
                        record_security_event('LOGIN_BLOCKED_IP', $identity, null, 'IP blocked: ' . $ipBlock['reason']);
                        $pdo->commit();
                        throw new RuntimeException('Too many failed attempts from this IP. Try again later.');
                    }

                    $stmt = $pdo->prepare('
                        SELECT id,full_name,username,email,password_hash,role,account_status,login_failure_count,lockout_until
                        FROM users
                        WHERE username=? OR email=?
                        LIMIT 1
                        FOR UPDATE
                    ');
                    $stmt->execute([$identity, strtolower($identity)]);
                    $record = $stmt->fetch();

                    $lockout = check_login_lockout($record ?? []);
                    if ($lockout['locked']) {
                        $userId = $record ? (int) $record['id'] : null;
                        record_ip_failure($clientIp, $identity, $userId, 'Login attempt while account locked.');
                        record_security_event('LOGIN_LOCKED', $identity, $userId, 'Account lockout active.');
                        if (!empty($record['lockout_until'])) $_SESSION['login_lockout_until'] = strtotime((string)$record['lockout_until']);
                        $pdo->commit();
                        $_SESSION['login_failures'] = (int) ($_SESSION['login_failures'] ?? 0) + 1;
                        throw new RuntimeException($lockout['message']);
                    }

                    $legacyBcryptIsAmbiguous = $record
                        && is_legacy_bcrypt_hash($record['password_hash'])
                        && strlen($password) >= 72;
                    $validPassword = $record
                        && ($record['account_status'] ?? 'active') === 'active'
                        && !$legacyBcryptIsAmbiguous
                        && password_verify($password, $record['password_hash']);

                    if (!$validPassword) {
                        $failureInfo = apply_login_failure($record ?? []);
                        record_ip_failure(
                            $clientIp,
                            $identity,
                            $record ? (int) $record['id'] : null,
                            'Invalid credentials.'
                        );
                        $pdo->commit();
                        $_SESSION['login_failures'] = (int) ($_SESSION['login_failures'] ?? 0) + 1;
                        if (!empty($failureInfo['lockout_until'])) {
                            $_SESSION['login_lockout_until'] = strtotime((string)$failureInfo['lockout_until']);
                            $tierCount = (int)$failureInfo['new_count'];
                            if ($record && $tierCount === IT107_LOGIN_LOCKOUT_THRESHOLD) {
                                try {
                                    send_security_alert_email((string)$record['email'], (string)$record['username'], $tierCount);
                                    record_security_event('ALERT_EMAIL_SENT', (string)$record['username'], (int)$record['id'], 'Account lockout alert sent after 5 consecutive failed attempts.');
                                } catch (Throwable $mailError) {
                                    error_log('FoodGuard security alert email failed: ' . $mailError->getMessage());
                                }
                            }
                        }
                        if ((int)$failureInfo['new_count'] === IT107_LOGIN_LOCKOUT_THRESHOLD) {
                            throw new RuntimeException('Your account has been temporarily locked due to 5 consecutive failed login attempts. Please try again after 60 seconds.');
                        }
                        throw new RuntimeException('Invalid username or password.');
                    }

                    if (defined('PASSWORD_ARGON2ID')
                        && password_needs_rehash($record['password_hash'], constant('PASSWORD_ARGON2ID'))) {
                        $pdo->prepare('UPDATE users SET password_hash=? WHERE id=?')
                            ->execute([hash_user_password($password), (int) $record['id']]);
                    }
                    $otpCode = issue_auth_otp((int)$record['id'], 'login');
                    $pdo->commit();
                    $authenticatedRecord = $record;
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    throw $e;
                }
            } finally {
                release_login_ip_lock($ipLock);
            }

            $_SESSION['pending_otp'] = ['user_id' => (int)$authenticatedRecord['id'], 'purpose' => 'login'];
            try {
                send_auth_otp_email((string)$authenticatedRecord['email'], $otpCode, 'login');
                record_otp_sent((int)$authenticatedRecord['id'], 'login');
                flash('A 6-digit login code was sent to your registered email address.');
            } catch (Throwable $mailError) {
                error_log('FoodGuard login OTP email failed: ' . $mailError->getMessage());
                flash('The login code could not be emailed. Check SMTP settings and use Resend OTP.', 'error');
            }
            redirect('verify-otp');
        }

        if (isset($_POST['forgot_identify'])) {
            if (!consume_registration_captcha($_POST['captcha_answer'] ?? null)) {
                record_security_event('CAPTCHA_FAILED', null, null, 'Forgot-password CAPTCHA rejected.');
                throw new RuntimeException('CAPTCHA is incorrect or expired. Please try the new challenge.');
            }
            $identity = trim((string)($_POST['identity'] ?? ''));
            $stmt = db()->prepare('SELECT id,username FROM users WHERE username=? LIMIT 1');
            $stmt->execute([$identity]);
            $candidate = $stmt->fetch();
            $_SESSION['recovery_user_id'] = $candidate ? (int)$candidate['id'] : 0;
            $_SESSION['recovery_username'] = $candidate ? (string)$candidate['username'] : $identity;
            $_SESSION['recovery_questions'] = $candidate ? [] : array_slice(array_keys(IT107_SECURITY_QUESTIONS), 0, 3);
            if ($candidate) {
                $q = db()->prepare('SELECT question_number FROM user_security_answers WHERE user_id=? ORDER BY question_number');
                $q->execute([(int)$candidate['id']]);
                $_SESSION['recovery_questions'] = array_map('intval', $q->fetchAll(PDO::FETCH_COLUMN));
            }
            record_security_event('RESET_REQUESTED', $identity, $candidate ? (int)$candidate['id'] : null, 'Password recovery flow started or safely simulated.');
            $_SESSION['recovery_stage'] = 'answer';
            redirect('forgot-password');
        }

        if (isset($_POST['forgot_answer'])) {
            $userId = (int)($_SESSION['recovery_user_id'] ?? 0);
            $questions = $_SESSION['recovery_questions'] ?? [];
            $questionNumber = filter_input(INPUT_POST, 'question_number', FILTER_VALIDATE_INT);
            $answer = trim((string)($_POST['answer'] ?? ''));
            $repeat = trim((string)($_POST['answer_confirm'] ?? ''));
            if ($answer === '' || $answer !== $repeat) throw new RuntimeException('Your Answer and Re-enter Answer must match.');
            if (mb_strlen($answer) < 2 || mb_strlen($answer) > 50 || !preg_match('/^[\p{L} ]+$/uD', $answer) || preg_match('/ {2,}/', $answer)) throw new RuntimeException('Security answers must be 2–50 letters and spaces, with no double spaces.');
            if ($userId < 1 || count($questions) !== 3 || !$questionNumber || !in_array($questionNumber, $questions, true)) {
                unset($_SESSION['recovery_user_id'], $_SESSION['recovery_questions'], $_SESSION['recovery_stage']);
                $typedRecoveryName = (string)($_SESSION['recovery_username'] ?? '');
                $pdo = db();
                $pdo->beginTransaction();
                try {
                    record_ip_failure(client_ip(), $typedRecoveryName, null, 'Password recovery answer could not be verified.');
                    record_security_event('RECOVERY_ANSWER_FAILED', $typedRecoveryName, null, 'Password recovery answer could not be verified.');
                    $pdo->commit();
                } catch (Throwable $recoveryError) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    throw $recoveryError;
                }
                throw new RuntimeException('If the account details are eligible, recovery instructions will be sent. Return to login and try again.');
            }
            $lockStmt = db()->prepare('SELECT id,login_failure_count,lockout_until,email FROM users WHERE id=?');
            $lockStmt->execute([$userId]);
            $account = $lockStmt->fetch();
            if (!$account || check_login_lockout($account)['locked']) throw new RuntimeException('The account is temporarily unavailable. Try again later.');
            $answers = db()->prepare('SELECT answer_hash FROM user_security_answers WHERE user_id=? AND question_number=? LIMIT 1');
            $answers->execute([$userId, $questionNumber]);
            $answerHash = $answers->fetchColumn();
            $valid = is_string($answerHash) && password_verify(normalized_answer($answer), $answerHash);
            if (!$valid) {
                $pdo = db();
                $pdo->beginTransaction();
                try {
                    $failure = apply_login_failure($account);
                    record_ip_failure(client_ip(), (string)($_SESSION['recovery_username'] ?? ''), $userId, 'Incorrect password-recovery security answer.');
                    record_security_event('RECOVERY_ANSWER_FAILED', (string)($_SESSION['recovery_username'] ?? ''), $userId, 'Incorrect recovery security answer.');
                    $pdo->commit();
                    if (!empty($failure['lockout_until'])) {
                        $_SESSION['login_lockout_until'] = strtotime((string)$failure['lockout_until']);
                        if (in_array((int)$failure['new_count'], [3,6,9], true)) {
                            try { send_security_alert_email((string)$account['email'], (string)($_SESSION['recovery_username'] ?? ''), (int)$failure['new_count']); record_security_event('ALERT_EMAIL_SENT', (string)($_SESSION['recovery_username'] ?? ''), $userId, 'Recovery-answer lockout alert tier=' . (int)$failure['new_count'] . '.'); }
                            catch (Throwable $mailError) { error_log('FoodGuard recovery security alert email failed: ' . $mailError->getMessage()); }
                        }
                    }
                } catch (Throwable $failureError) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $failureError; }
                throw new RuntimeException('If the account details are eligible, recovery instructions will be sent. Return to login and try again.');
            }
            $code = issue_auth_otp($userId, 'reset');
            $_SESSION['pending_otp'] = ['user_id'=>$userId,'purpose'=>'reset'];
            send_auth_otp_email((string)$account['email'], $code, 'reset');
            record_otp_sent($userId, 'reset');
            $_SESSION['recovery_stage'] = 'otp';
            flash('A password-reset code was sent to the registered email address.');
            redirect('verify-otp');
        }

        if (isset($_POST['change_password'])) {
            $userId = (int)($_SESSION['reset_authorized_user_id'] ?? 0);
            if ($userId < 1 || empty($_SESSION['reset_authorized_at']) || time() - (int)$_SESSION['reset_authorized_at'] > 600) {
                unset($_SESSION['reset_authorized_user_id'], $_SESSION['reset_authorized_at']);
                redirect('forgot-password');
            }
            $password = (string)($_POST['password'] ?? '');
            $confirm = (string)($_POST['confirm_password'] ?? '');
            $length = mb_strlen($password, 'UTF-8');
            if ($length < IT107_PASSWORD_MIN || $length > IT107_PASSWORD_MAX) throw new RuntimeException('Password must be 8–64 characters.');
            if ($password !== $confirm) throw new RuntimeException('Mismatch Password');
            if (password_strength($password) === 'Weak') throw new RuntimeException('Password is too weak. Use at least two character types.');
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare('SELECT password_hash,email,username FROM users WHERE id=? FOR UPDATE');
                $stmt->execute([$userId]);
                $account = $stmt->fetch();
                if (!$account) throw new RuntimeException('The account could not be found.');
                $recentHashes = [(string)$account['password_hash']];
                $history = $pdo->prepare('SELECT password_hash FROM password_history WHERE user_id=? ORDER BY created_at DESC LIMIT 2');
                $history->execute([$userId]);
                $recentHashes = array_merge($recentHashes, $history->fetchAll(PDO::FETCH_COLUMN));
                foreach ($recentHashes as $oldHash) {
                    if (password_verify($password, (string)$oldHash)) throw new RuntimeException('You cannot reuse a recent password.');
                }
                $pdo->prepare('INSERT INTO password_history(user_id,password_hash) VALUES(?,?)')->execute([$userId, $account['password_hash']]);
                $newHash = hash_user_password($password);
                $pdo->prepare('UPDATE users SET password_hash=?,password_changed_at=NOW() WHERE id=?')->execute([$newHash,$userId]);
                $pdo->prepare('DELETE FROM password_history WHERE user_id=? AND id NOT IN (SELECT id FROM (SELECT id FROM password_history WHERE user_id=? ORDER BY created_at DESC LIMIT 2) AS recent)')->execute([$userId,$userId]);
                $pdo->prepare("INSERT INTO security_activity_log(event_type,username_typed,user_id,ip_address,user_agent,details) VALUES('PASSWORD_CHANGED',?,?,?,?,?)")
                    ->execute([$account['username'],$userId,ip_to_binary(client_ip()),($_SERVER['HTTP_USER_AGENT'] ?? ''),'Password changed after verified reset OTP.']);
                $pdo->commit();
            } catch (Throwable $changeError) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                throw $changeError;
            }
            unset($_SESSION['reset_authorized_user_id'], $_SESSION['reset_authorized_at'], $_SESSION['recovery_user_id'], $_SESSION['recovery_questions'], $_SESSION['recovery_stage'], $_SESSION['pending_otp']);
            try { send_password_changed_notice((string)$account['email'], (string)$account['username']); record_security_event('ALERT_EMAIL_SENT', (string)$account['username'], $userId, 'Successful password-change alert sent.'); } catch (Throwable $mailError) { error_log('FoodGuard password-change notice failed: '.$mailError->getMessage()); }
            flash('Successfully Change Password. Please sign in with your new password.');
            redirect('login');
        }

        if (isset($_POST['verify_otp'])) {
            $pending = $_SESSION['pending_otp'] ?? null;
            if (!is_array($pending) || empty($pending['user_id']) || !in_array($pending['purpose'] ?? '', ['register','login','reset'], true)) {
                unset($_SESSION['pending_otp']);
                redirect('login');
            }
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $validOtp = verify_auth_otp((int)$pending['user_id'], (string)$pending['purpose'], trim((string)($_POST['otp'] ?? '')));
                if (!$validOtp) {
                    $otpNameStmt = $pdo->prepare('SELECT username FROM users WHERE id=?'); $otpNameStmt->execute([(int)$pending['user_id']]);
                    record_security_event('OTP_FAILED', (string)($otpNameStmt->fetchColumn() ?: ''), (int)$pending['user_id'], 'Invalid or expired OTP entered.');
                    $pdo->commit();
                    throw new RuntimeException('The code is incorrect, expired, or has already been used. Request a new code.');
                }
                $userStmt = $pdo->prepare('SELECT id,full_name,username,email,role,user_category,mobile_number,food_establishment_name,account_status FROM users WHERE id=? LIMIT 1 FOR UPDATE');
                $userStmt->execute([(int)$pending['user_id']]);
                $verifiedUser = $userStmt->fetch();
                if (!$verifiedUser) throw new RuntimeException('The account could not be verified.');
                if ($pending['purpose'] === 'reset') {
                    $pdo->commit();
                    $_SESSION['reset_authorized_user_id'] = (int)$verifiedUser['id'];
                    $_SESSION['reset_authorized_at'] = time();
                    unset($_SESSION['pending_otp'], $_SESSION['recovery_stage']);
                    redirect('change-password');
                }
                if ($pending['purpose'] === 'register') {
                    $pdo->prepare("UPDATE users SET account_status='active',email_verified_at=NOW() WHERE id=?")->execute([(int)$verifiedUser['id']]);
                    record_security_event('ACCOUNT_VERIFIED', (string)$verifiedUser['username'], (int)$verifiedUser['id'], 'Registration OTP accepted.');
                    $pdo->commit();
                    unset($_SESSION['pending_otp']);
                    flash('Account successfully created. You may now log in.');
                    redirect('login');
                }
                if (($verifiedUser['account_status'] ?? '') !== 'active') throw new RuntimeException('This account is not active. Contact the FoodGuard administrator.');
                reset_login_failure((int)$verifiedUser['id']);
                unset($_SESSION['login_lockout_until']);
                $pdo->prepare('UPDATE users SET last_login_at=NOW() WHERE id=?')->execute([(int)$verifiedUser['id']]);
                $pdo->prepare("INSERT INTO security_activity_log(event_type,username_typed,user_id,ip_address,user_agent,details) VALUES('LOGIN_SUCCESS',?,?,?,?,?)")
                    ->execute([$verifiedUser['username'],(int)$verifiedUser['id'],ip_to_binary(client_ip()),($_SERVER['HTTP_USER_AGENT'] ?? ''),'Password and email OTP verified.']);
                $pdo->commit();
                unset($_SESSION['pending_otp']);
                session_regenerate_id(true);
                $_SESSION['csrf'] = bin2hex(random_bytes(32));
                $_SESSION['login_failures'] = 0;
                $_SESSION['user'] = ['id'=>(int)$verifiedUser['id'],'name'=>$verifiedUser['full_name'],'username'=>$verifiedUser['username'],'email'=>$verifiedUser['email'],'role'=>$verifiedUser['role'],'user_category'=>$verifiedUser['user_category'],'mobile_number'=>$verifiedUser['mobile_number'],'food_establishment_name'=>$verifiedUser['food_establishment_name'],'account_status'=>$verifiedUser['account_status']];
                redirect('home');
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                throw $e;
            }
        }

        if (isset($_POST['resend_otp'])) {
            $pending = $_SESSION['pending_otp'] ?? null;
            if (!is_array($pending) || empty($pending['user_id']) || !in_array($pending['purpose'] ?? '', ['register','login','reset'], true)) redirect('login');
            $stmt = db()->prepare('SELECT email FROM users WHERE id=?');
            $stmt->execute([(int)$pending['user_id']]);
            $recipient = $stmt->fetchColumn();
            if (!$recipient) redirect('login');
            $code = issue_auth_otp((int)$pending['user_id'], (string)$pending['purpose']);
            send_auth_otp_email((string)$recipient, $code, (string)$pending['purpose']);
            record_otp_sent((int)$pending['user_id'], (string)$pending['purpose']);
            flash('A new verification code has been sent.');
            redirect('verify-otp');
        }

        if (isset($_POST['logout'])) {
            if (user()) record_security_event('LOGOUT', user()['username'] ?? null, (int)user()['id'], 'User signed out.');
            $_SESSION = [];
            session_regenerate_id(true);
            flash('You are signed out.');
            redirect('home');
        }

        require_login();

        if (isset($_POST['classify'])) {
            $food = trim((string) ($_POST['food_name'] ?? ''));
            if ($food === '' || mb_strlen($food) > 80) {
                throw new RuntimeException('Enter a food name of 1 to 80 characters.');
            }
            $image = upload_image('food_image', true);
            try {
                $prediction = foodguard_ml_predict((string) $image);
                $freshness = (string) $prediction['class'];
                $confidence = (float) $prediction['confidence'];
                $recommendation = match ($freshness) {
                    'Fresh' => 'The model visually estimates this food as fresh. This is not a food-safety guarantee; follow safe storage and handling guidance.',
                    'Near Expiry' => 'The model visually estimates reduced freshness. Check storage history and product dates; when in doubt, discard.',
                    default => 'The model visually estimates possible spoilage. Do not taste it; discard safely. A photo cannot confirm food safety.',
                };
                $insert = db()->prepare('INSERT INTO classifications(user_id,image_path,food_name,freshness,confidence,recommendation) VALUES(?,?,?,?,?,?)');
                $insert->execute([user()['id'], $image, $food, $freshness, $confidence, $recommendation]);
                $savedScanId = (int) db()->lastInsertId();
            } catch (Throwable $e) {
                delete_uploaded_image($image);
                throw $e;
            }
            flash('AI prediction saved: ' . $freshness . ' (' . number_format($confidence, 2) . '%). This is a visual estimate, not a food-safety guarantee.');
            header('Location: index.php?page=checker&result=' . $savedScanId);
            exit;
        }

        if (isset($_POST['create_comment'])) {
            $postId = filter_input(INPUT_POST, 'post_id', FILTER_VALIDATE_INT);
            $body = trim((string) ($_POST['comment_body'] ?? ''));
            if (!$postId || mb_strlen($body, 'UTF-8') < 2 || mb_strlen($body, 'UTF-8') > 1000) {
                throw new RuntimeException('Comments must contain 2 to 1,000 characters.');
            }
            $postCheck = db()->prepare('SELECT id FROM community_posts WHERE id=?');
            $postCheck->execute([$postId]);
            if (!$postCheck->fetchColumn()) throw new RuntimeException('That community post is no longer available.');
            db()->prepare('INSERT INTO community_comments(post_id,user_id,body) VALUES(?,?,?)')->execute([$postId, user()['id'], $body]);
            flash('Your comment was added.');
            header('Location: index.php?page=community#post-' . $postId);
            exit;
        }

        if (isset($_POST['delete_comment'])) {
            $commentId = filter_input(INPUT_POST, 'comment_id', FILTER_VALIDATE_INT);
            if (!$commentId) throw new RuntimeException('Select a valid comment.');
            $canModerate = user()['role'] === 'admin' ? 1 : 0;
            $delete = db()->prepare('DELETE FROM community_comments WHERE id=? AND (user_id=? OR ?=1)');
            $delete->execute([$commentId, user()['id'], $canModerate]);
            if ($delete->rowCount() !== 1) throw new RuntimeException('You are not allowed to remove that comment.');
            flash('The comment was removed.');
            redirect('community');
        }

        if (isset($_POST['create_post']) || isset($_POST['edit_post'])) {
            $body = trim((string) ($_POST['body'] ?? ''));
            if ($body === '' || mb_strlen($body) > 2000) {
                throw new RuntimeException('Write a post of up to 2,000 characters.');
            }
            $image = upload_image('image');
            if (isset($_POST['create_post'])) {
                try {
                    db()->prepare('INSERT INTO community_posts(user_id,body,image_path) VALUES(?,?,?)')->execute([user()['id'], $body, $image]);
                } catch (Throwable $e) {
                    delete_uploaded_image($image);
                    throw $e;
                }
                flash('Your post has been published.');
            } else {
                $id = filter_input(INPUT_POST, 'post_id', FILTER_VALIDATE_INT);
                if (!$id) {
                    delete_uploaded_image($image);
                    throw new RuntimeException('The selected post is invalid.');
                }
                $stmt = db()->prepare('SELECT image_path FROM community_posts WHERE id=? AND user_id=?');
                $stmt->execute([$id, user()['id']]);
                $existing = $stmt->fetch();
                if (!$existing) {
                    delete_uploaded_image($image);
                    throw new RuntimeException('You can only edit your own posts.');
                }
                try {
                    db()->prepare('UPDATE community_posts SET body=?,image_path=COALESCE(?,image_path) WHERE id=? AND user_id=?')
                        ->execute([$body, $image, $id, user()['id']]);
                } catch (Throwable $e) {
                    delete_uploaded_image($image);
                    throw $e;
                }
                if ($image) {
                    delete_uploaded_image($existing['image_path']);
                }
                flash('Your post has been updated.');
            }
            redirect('community');
        }

        if (isset($_POST['delete_post'])) {
            $id = filter_input(INPUT_POST, 'post_id', FILTER_VALIDATE_INT);
            $select = db()->prepare(user()['role'] === 'admin'
                ? 'SELECT image_path FROM community_posts WHERE id=?'
                : 'SELECT image_path FROM community_posts WHERE id=? AND user_id=?');
            $select->execute(user()['role'] === 'admin' ? [$id] : [$id, user()['id']]);
            $postToDelete = $select->fetch();
            if (!$postToDelete) {
                throw new RuntimeException('The post was not found or you do not have permission to delete it.');
            }
            $stmt = db()->prepare('DELETE FROM community_posts WHERE id=?');
            $stmt->execute([$id]);
            delete_uploaded_image($postToDelete['image_path']);
            flash('The post was removed.');
            redirect(is_admin_page($page) ? 'admin-posts' : 'community');
        }

        if (isset($_POST['update_profile'])) {
            $name = trim((string) ($_POST['full_name'] ?? ''));
            $email = strtolower(trim((string) ($_POST['email'] ?? '')));
            if (mb_strlen($name) < 2 || mb_strlen($name) > 160 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('Enter a valid name and email address.');
            }
            db()->prepare('UPDATE users SET full_name=?,email=? WHERE id=?')->execute([$name, $email, user()['id']]);
            $_SESSION['user']['name'] = $name;
            $_SESSION['user']['email'] = $email;
            flash('Your profile was updated.');
            redirect('profile');
        }

        if (str_starts_with($page, 'admin')) {
            require_admin();
            if (isset($_POST['save_food'])) {
                $id = filter_input(INPUT_POST, 'food_id', FILTER_VALIDATE_INT) ?: 0;
                $fields = array_map(fn($v) => trim((string) $v), [
                    $_POST['name'] ?? '', $_POST['category'] ?? '', $_POST['storage_info'] ?? '',
                    $_POST['shelf_life'] ?? '', $_POST['image_url'] ?? '',
                ]);
                if (in_array('', array_slice($fields, 0, 4), true)) {
                    throw new RuntimeException('Complete the food name, category, storage and shelf-life fields.');
                }
                if ($fields[4] !== '' && (!filter_var($fields[4], FILTER_VALIDATE_URL) || !in_array(parse_url($fields[4], PHP_URL_SCHEME), ['http', 'https'], true))) {
                    throw new RuntimeException('Enter a valid HTTP or HTTPS image URL.');
                }
                if ($id) {
                    db()->prepare('UPDATE food_library SET name=?,category=?,storage_info=?,shelf_life=?,image_url=? WHERE id=?')
                        ->execute([...$fields, $id]);
                    flash('Food information updated.');
                } else {
                    db()->prepare('INSERT INTO food_library(name,category,storage_info,shelf_life,image_url) VALUES(?,?,?,?,?)')
                        ->execute($fields);
                    flash('Food added to the library.');
                }
                redirect('admin-library');
            }
            if (isset($_POST['delete_food'])) {
                db()->prepare('DELETE FROM food_library WHERE id=?')->execute([filter_input(INPUT_POST, 'food_id', FILTER_VALIDATE_INT)]);
                flash('Food entry removed.');
                redirect('admin-library');
            }
            if (isset($_POST['save_alert'])) {
                $title = trim((string) ($_POST['title'] ?? ''));
                $body = trim((string) ($_POST['body'] ?? ''));
                $severity = (string) ($_POST['severity'] ?? '');
                if ($title === '' || mb_strlen($title) > 150 || $body === '' || mb_strlen($body) > 3000 || !in_array($severity, ['information', 'warning', 'critical'], true)) {
                    throw new RuntimeException('Complete the alert details and choose a valid severity.');
                }
                $alertId = filter_input(INPUT_POST, 'alert_id', FILTER_VALIDATE_INT) ?: 0;
                if ($alertId) {
                    db()->prepare('UPDATE food_safety_alerts SET title=?,body=?,severity=? WHERE id=?')->execute([$title, $body, $severity, $alertId]);
                    flash('Safety alert updated.');
                } else {
                    db()->prepare('INSERT INTO food_safety_alerts(title,body,severity) VALUES(?,?,?)')->execute([$title, $body, $severity]);
                    flash('Safety alert published.');
                }
                redirect('admin-alerts');
            }
            if (isset($_POST['delete_alert'])) {
                db()->prepare('DELETE FROM food_safety_alerts WHERE id=?')->execute([filter_input(INPUT_POST, 'alert_id', FILTER_VALIDATE_INT)]);
                flash('Safety alert removed.');
                redirect('admin-alerts');
            }
        }
    } catch (PDOException $e) {
        // Keep SQL errors useful for operators without writing query details or bound data to logs.
        error_log('FoodGuard database operation failed (SQLSTATE ' . (string) $e->getCode() . ').');
        flash('The database operation could not be completed. Check the database setup and try again.', 'error');
    } catch (RuntimeException $e) {
        if (isset($_POST['register'])) {
            $message = $e->getMessage();
            $registrationErrorField = match (true) {
                str_contains($message, 'ID Number') => 'id_number',
                str_contains($message, 'First Name') => 'first_name',
                str_contains($message, 'Middle Name') => 'middle_name',
                str_contains($message, 'Family Name') => 'family_name',
                str_contains($message, 'Name Extension') => 'name_extension',
                str_contains($message, 'Birthdate'), str_contains($message, '18 years') => 'birthdate',
                str_contains($message, 'Purok / Street') => 'purok_street',
                str_contains($message, 'Barangay') => 'barangay',
                str_contains($message, 'Municipality / City') => 'municipality_city',
                str_contains($message, 'Province') => 'province',
                str_contains($message, 'Country') => 'country',
                str_contains($message, 'ZIP Code') => 'zip_code',
                str_contains($message, 'Username'), str_contains($message, 'username') => 'username',
                str_contains($message, 'email') => 'email',
                str_contains($message, 'Passwords do not match') => 'confirm_password',
                str_contains($message, 'Password'), str_contains($message, 'password') => 'password',
                str_contains($message, 'security question'), str_contains($message, 'Security answer') => 'security_questions',
                str_contains($message, 'user category'), str_contains($message, 'User Category') => 'user_category',
                str_contains($message, 'Mobile Number') => 'mobile_number',
                str_contains($message, 'Establishment') => 'food_establishment_name',
                str_contains($message, 'Allergies') => 'known_food_allergies',
                str_contains($message, 'Privacy Notice') => 'privacy',
                str_contains($message, 'CAPTCHA') => 'captcha_answer',
                str_contains($message, 'confirm') => 'confirm_password',
                default => '',
            };
            if ($registrationErrorField !== '') {
                $registrationFieldError = ['field' => $registrationErrorField, 'message' => $message];
            } else {
                flash($message, 'error');
            }
        } else {
            flash($e->getMessage(), 'error');
        }
    } catch (Throwable $e) {
        error_log('FoodGuard request failed (' . get_class($e) . ', code ' . (string) $e->getCode() . ').');
        flash('The request could not be completed. Please try again.', 'error');
    }
}

if (in_array($page, ['dashboard', 'checker', 'history', 'profile', 'admin', 'admin-users', 'admin-library', 'admin-posts', 'admin-alerts', 'admin-reports', 'admin-security', 'admin-settings'], true)) {
    require_login();
}
if ($page === 'change-password' && (empty($_SESSION['reset_authorized_user_id']) || empty($_SESSION['reset_authorized_at']) || time() - (int)$_SESSION['reset_authorized_at'] > 600)) {
    unset($_SESSION['reset_authorized_user_id'], $_SESSION['reset_authorized_at']);
    flash('Verify your recovery OTP before changing your password.', 'error');
    redirect('forgot-password');
}
if ($page === 'verify-otp' && empty($_SESSION['pending_otp'])) { redirect('login'); }
if (is_admin_page($page)) {
    require_admin();
}

$search = trim((string) ($_GET['q'] ?? ''));
$category = trim((string) ($_GET['category'] ?? 'All'));
$resultFilter = trim((string) ($_GET['result'] ?? 'All'));
$otpResendWait = 0;
$otpResendsRemaining = 3;

try {
    if ($page === 'verify-otp' && is_array($_SESSION['pending_otp'] ?? null)) {
        $pendingOtp = $_SESSION['pending_otp'];
        $otpUsageStmt = db()->prepare('SELECT COUNT(*) AS sent_count, MAX(created_at) AS last_sent FROM auth_otps WHERE user_id=? AND purpose=? AND created_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)');
        $otpUsageStmt->execute([(int)$pendingOtp['user_id'], (string)$pendingOtp['purpose']]);
        $otpUsage = $otpUsageStmt->fetch() ?: [];
        $sentCount = (int)($otpUsage['sent_count'] ?? 0);
        $otpResendsRemaining = max(0, 4 - $sentCount);
        if (!empty($otpUsage['last_sent'])) $otpResendWait = max(0, 60 - (time() - strtotime((string)$otpUsage['last_sent'])));
    }
    if ($page === 'home' && user()) {
        $stmt = db()->prepare("SELECT COUNT(*) AS total, SUM(created_at >= CURDATE()) AS today, SUM(freshness='Fresh') AS fresh, SUM(freshness='Near Expiry') AS near_expiry, SUM(freshness='Spoiled') AS spoiled FROM classifications WHERE user_id=?");
        $stmt->execute([user()['id']]);
        $homeStats = $stmt->fetch() ?: [];
        $stmt = db()->prepare('SELECT id,food_name,freshness,confidence,created_at FROM classifications WHERE user_id=? ORDER BY created_at DESC LIMIT 4');
        $stmt->execute([user()['id']]);
        $homeRecent = $stmt->fetchAll();
        $homeAlerts = db()->query('SELECT id,title,severity,issued_at FROM food_safety_alerts WHERE expires_at IS NULL OR expires_at>NOW() ORDER BY issued_at DESC LIMIT 3')->fetchAll();
        $homePosts = db()->query('SELECT p.id,p.body,p.created_at,u.full_name,u.username FROM community_posts p JOIN users u ON u.id=p.user_id ORDER BY p.created_at DESC LIMIT 3')->fetchAll();
    } elseif ($page === 'dashboard') {
        $stmt = db()->prepare("SELECT COUNT(*) AS total,
            SUM(created_at >= CURDATE()) AS today,
            SUM(freshness='Fresh') AS fresh,
            SUM(freshness='Near Expiry') AS near_expiry,
            SUM(freshness='Spoiled') AS spoiled
            FROM classifications WHERE user_id=?");
        $stmt->execute([user()['id']]);
        $stats = $stmt->fetch();
    } elseif ($page === 'checker') {
        $resultId = filter_input(INPUT_GET, 'result', FILTER_VALIDATE_INT);
        if ($resultId) {
            $detail = db()->prepare('SELECT id,image_path,food_name,freshness,confidence,recommendation,created_at FROM classifications WHERE id=? AND user_id=?');
            $detail->execute([$resultId, user()['id']]);
            $predictionResult = $detail->fetch() ?: null;
        }
    } elseif ($page === 'library') {
        $catalog = foodguard_dataset_catalog();
        $guidanceRows = db()->query('SELECT name,category,storage_info,shelf_life FROM food_library ORDER BY name')->fetchAll();
        $guidance = [];
        foreach ($guidanceRows as $entry) $guidance[strtolower($entry['name'])] = $entry;
        $foods = array_values(array_filter(array_map(static function (array $food) use ($guidance): array {
            $food['guidance'] = $guidance[strtolower($food['name'])] ?? null;
            return $food;
        }, $catalog), static function (array $food) use ($search, $category): bool {
            $matchesSearch = $search === '' || stripos($food['name'], $search) !== false;
            $matchesClass = $category === '' || $category === 'All' || in_array($category, $food['classes'], true);
            return $matchesSearch && $matchesClass;
        }));
        $categories = ['All', 'Fresh', 'Near Expiry', 'Spoiled'];
    } elseif ($page === 'safety') {
        $categories = ['All', 'Storage', 'Handling', 'Cooking', 'Prevention'];
        $sql = 'SELECT * FROM safety_tips';
        $filters = [];
        $params = [];
        if (in_array($category, array_slice($categories, 1), true)) { $filters[] = 'category=?'; $params[] = $category; }
        if ($search !== '') { $filters[] = '(title LIKE ? OR body LIKE ?)'; $params[] = '%' . $search . '%'; $params[] = '%' . $search . '%'; }
        if ($filters) $sql .= ' WHERE ' . implode(' AND ', $filters);
        $stmt = db()->prepare($sql . ' ORDER BY id');
        $stmt->execute($params);
        $tips = $stmt->fetchAll();
    } elseif ($page === 'community' || $page === 'admin-posts') {
        $sql = 'SELECT p.*,u.full_name,u.username,(SELECT COUNT(*) FROM community_comments cc WHERE cc.post_id=p.id) AS comment_count FROM community_posts p JOIN users u ON u.id=p.user_id WHERE 1=1';
        $params = [];
        if ($search !== '') {
            $sql .= ' AND (p.body LIKE ? OR u.username LIKE ? OR u.full_name LIKE ?)';
            array_push($params, '%' . $search . '%', '%' . $search . '%', '%' . $search . '%');
        }
        $sql .= ' ORDER BY p.created_at DESC LIMIT 100';
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        $posts = $stmt->fetchAll();
        if ($page === 'community' && $posts) {
            $postIds = array_map(static fn(array $post): int => (int) $post['id'], $posts);
            $marks = implode(',', array_fill(0, count($postIds), '?'));
            $commentStmt = db()->prepare("SELECT c.*,u.full_name,u.username FROM community_comments c JOIN users u ON u.id=c.user_id WHERE c.post_id IN ($marks) ORDER BY c.created_at ASC");
            $commentStmt->execute($postIds);
            $commentsByPost = [];
            foreach ($commentStmt->fetchAll() as $comment) $commentsByPost[(int) $comment['post_id']][] = $comment;
        }
    } elseif ($page === 'alerts' || $page === 'admin-alerts') {
        $sql = 'SELECT * FROM food_safety_alerts WHERE (expires_at IS NULL OR expires_at>NOW())';
        $params = [];
        if (in_array($category, ['information', 'warning', 'critical'], true)) {
            $sql .= ' AND severity=?';
            $params[] = $category;
        }
        if ($search !== '') { $sql .= ' AND (title LIKE ? OR body LIKE ?)'; $params[] = '%' . $search . '%'; $params[] = '%' . $search . '%'; }
        $stmt = db()->prepare($sql . ' ORDER BY issued_at DESC LIMIT 100');
        $stmt->execute($params);
        $alerts = $stmt->fetchAll();
    } elseif ($page === 'history') {
        $sql = 'SELECT * FROM classifications WHERE user_id=?';
        $params = [user()['id']];
        if ($search !== '') {
            $sql .= ' AND food_name LIKE ?';
            $params[] = '%' . $search . '%';
        }
        if (in_array($resultFilter, ['Fresh', 'Near Expiry', 'Spoiled'], true)) {
            $sql .= ' AND freshness=?';
            $params[] = $resultFilter;
        }
        $stmt = db()->prepare($sql . ' ORDER BY created_at DESC LIMIT 200');
        $stmt->execute($params);
        $history = $stmt->fetchAll();
    } elseif ($page === 'profile') {
        $stmt = db()->prepare('SELECT full_name,username,email,created_at,user_category,mobile_number,food_establishment_name,account_status,allergies_ciphertext,allergies_iv,allergies_tag FROM users WHERE id=?');
        $stmt->execute([user()['id']]);
        $profile = $stmt->fetch();
        if ($profile) {
            try {
                $profile['known_food_allergies'] = decrypt_food_allergies(
                    $profile['allergies_ciphertext'],
                    $profile['allergies_iv'],
                    $profile['allergies_tag']
                );
            } catch (RuntimeException $e) {
                error_log('FoodGuard could not decrypt the current account allergy data.');
                flash('Your saved allergy information could not be displayed. Contact the site administrator.', 'error');
                $profile['known_food_allergies'] = null;
            }
        }
    } elseif ($page === 'admin') {
        $stats = [
            'users' => (int) db()->query('SELECT COUNT(*) FROM users')->fetchColumn(),
            'scans' => (int) db()->query('SELECT COUNT(*) FROM classifications')->fetchColumn(),
            'posts' => (int) db()->query('SELECT COUNT(*) FROM community_posts')->fetchColumn(),
            'alerts' => (int) db()->query("SELECT COUNT(*) FROM food_safety_alerts WHERE expires_at IS NULL OR expires_at>NOW()")->fetchColumn(),
        ];
        $activity = db()->query("SELECT c.food_name AS subject,c.freshness AS detail,c.created_at,u.username AS actor,'Scan' AS action FROM classifications c JOIN users u ON u.id=c.user_id
            UNION ALL SELECT CONCAT('Community post #',p.id),LEFT(p.body,80),p.created_at,u.username,'New post' FROM community_posts p JOIN users u ON u.id=p.user_id
            ORDER BY created_at DESC LIMIT 12")->fetchAll();
    } elseif ($page === 'admin-users') {
        $stmt = db()->prepare('SELECT id,full_name,username,email,role,created_at FROM users WHERE username LIKE ? OR full_name LIKE ? OR email LIKE ? ORDER BY created_at DESC LIMIT 200');
        $like = '%' . $search . '%';
        $stmt->execute([$like, $like, $like]);
        $users = $stmt->fetchAll();
    } elseif ($page === 'admin-library') {
        $foods = db()->query('SELECT * FROM food_library ORDER BY name')->fetchAll();
    } elseif ($page === 'admin-reports') {
        $reports = db()->query("SELECT freshness,COUNT(*) AS total FROM classifications GROUP BY freshness")->fetchAll();
        $recentScans = db()->query('SELECT c.food_name,c.freshness,c.created_at,u.username FROM classifications c JOIN users u ON u.id=c.user_id ORDER BY c.created_at DESC LIMIT 30')->fetchAll();
    } elseif ($page === 'admin-security') {
        $securityUsers = db()->query('SELECT username,role,created_at FROM users ORDER BY created_at DESC LIMIT 50')->fetchAll();
        $securitySummary = [
            'failed_logins' => (int) db()->query("SELECT COUNT(*) FROM security_activity_log WHERE event_type='LOGIN_FAILED' AND created_at >= CURDATE()")->fetchColumn(),
            'successful_logins' => (int) db()->query("SELECT COUNT(*) FROM security_activity_log WHERE event_type='LOGIN_SUCCESS' AND created_at >= CURDATE()")->fetchColumn(),
            'locked_accounts' => (int) db()->query("SELECT COUNT(*) FROM users WHERE lockout_until > NOW()")->fetchColumn(),
            'blocked_ips' => (int) db()->query("SELECT COUNT(*) FROM ip_blocks WHERE blocked_until > NOW()")->fetchColumn(),
            'flags' => (int) db()->query("SELECT COUNT(*) FROM security_flags WHERE flag_day=CURDATE()")->fetchColumn(),
            'otp_sent' => (int) db()->query("SELECT COUNT(*) FROM security_activity_log WHERE event_type='OTP_SENT' AND created_at >= CURDATE()")->fetchColumn(),
            'otp_failed' => (int) db()->query("SELECT COUNT(*) FROM security_activity_log WHERE event_type='OTP_FAILED' AND created_at >= CURDATE()")->fetchColumn(),
            'alerts_sent' => (int) db()->query("SELECT COUNT(*) FROM security_activity_log WHERE event_type='ALERT_EMAIL_SENT' AND created_at >= CURDATE()")->fetchColumn(),
        ];
        $eventTypeFilter = trim((string)($_GET['event_type'] ?? ''));
        $eventUserFilter = trim((string)($_GET['event_user'] ?? ''));
        $eventIpFilter = trim((string)($_GET['event_ip'] ?? ''));
        $dateFromFilter = trim((string)($_GET['date_from'] ?? ''));
        $dateToFilter = trim((string)($_GET['date_to'] ?? ''));
        $eventSql = 'SELECT event_type,username_typed,ip_address,user_agent,details,created_at FROM security_activity_log WHERE 1=1';
        $eventParams = [];
        if (preg_match('/^[A-Z_0-9]{3,40}$/D', $eventTypeFilter)) { $eventSql .= ' AND event_type=?'; $eventParams[] = $eventTypeFilter; }
        if ($eventUserFilter !== '') { $eventSql .= ' AND username_typed LIKE ?'; $eventParams[] = '%' . mb_substr($eventUserFilter,0,80) . '%'; }
        if ($eventIpFilter !== '' && filter_var($eventIpFilter, FILTER_VALIDATE_IP)) { $eventSql .= ' AND ip_address=?'; $eventParams[] = ip_to_binary($eventIpFilter); }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/D', $dateFromFilter)) { $eventSql .= ' AND created_at >= ?'; $eventParams[] = $dateFromFilter . ' 00:00:00'; }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/D', $dateToFilter)) { $eventSql .= ' AND created_at <= ?'; $eventParams[] = $dateToFilter . ' 23:59:59'; }
        $eventSql .= ' ORDER BY created_at DESC LIMIT 50';
        $eventStmt = db()->prepare($eventSql); $eventStmt->execute($eventParams); $securityEvents = $eventStmt->fetchAll();
        $securityFlags = db()->query('SELECT pattern_key,target_key,severity,summary,detected_at FROM security_flags ORDER BY detected_at DESC LIMIT 50')->fetchAll();
        $failedByHour = db()->query("SELECT DATE_FORMAT(created_at,'%H:00') AS hour_label,COUNT(*) AS total FROM security_activity_log WHERE event_type='LOGIN_FAILED' AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR) GROUP BY HOUR(created_at),DATE_FORMAT(created_at,'%H:00') ORDER BY HOUR(created_at)")->fetchAll();
        $topFailureIps = db()->query("SELECT HEX(l.ip_address) AS ip_hex,COUNT(*) AS total,MAX(i.blocked_until IS NOT NULL AND i.blocked_until>NOW()) AS is_blocked FROM security_activity_log l LEFT JOIN ip_blocks i ON i.ip_address=l.ip_address WHERE l.event_type='LOGIN_FAILED' AND l.created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR) AND l.ip_address IS NOT NULL GROUP BY l.ip_address ORDER BY total DESC LIMIT 5")->fetchAll();
        record_security_event('ADMIN_VIEWED_DASHBOARD', user()['username'], (int) user()['id'], 'Admin opened security monitoring.');
    }
} catch (PDOException $e) {
    error_log('FoodGuard page load failed: ' . $e->getMessage());
    http_response_code(503);
    $page = 'setup';
}

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/flash_messages.php';
if ($page === 'setup') {
    require __DIR__ . '/pages/setup.php';
} else {
    $view = __DIR__ . '/pages/' . $page . '.php';
    if (is_file($view)) {
        require $view;
    } else {
        require __DIR__ . '/pages/home.php';
    }
}
require __DIR__ . '/includes/footer.php';
